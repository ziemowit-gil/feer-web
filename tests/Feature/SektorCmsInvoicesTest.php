<?php

namespace Tests\Feature;

use App\Multitenancy\Tenant;
use App\SaaS\Billing;
use App\SaaS\DomainVerifier;
use App\SaaS\Ksef\FakturaBuilder;
use App\SaaS\Ksef\InvoiceException;
use App\SaaS\Ksef\Invoicing;
use App\SaaS\Ksef\KsefGateway;
use App\SaaS\Ksef\KsefSender;
use App\SaaS\Models\Customer;
use App\SaaS\Models\Invoice;
use App\SaaS\Models\LandlordUser;
use App\SaaS\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class SektorCmsInvoicesTest extends TestCase
{
    private string $dir;

    private FakeKsefGateway $ksef;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir().'/sektorcms-invoices-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($this->dir);
        touch($this->dir.'/landlord.sqlite');

        config([
            'sektorcms.tenancy' => true,
            'sektorcms.central_domain' => 'app.sektorcms.pl',
            'sektorcms.central_url' => 'https://app.sektorcms.pl',
            'database.connections.landlord' => ['driver' => 'sqlite', 'database' => $this->dir.'/landlord.sqlite', 'prefix' => '', 'foreign_key_constraints' => true],
            'multitenancy.landlord_database_connection_name' => 'landlord',
            'sektorcms.invoices.enabled' => true,
            'sektorcms.invoices.place' => 'Warszawa',
            'sektorcms.invoices.seller' => [
                'nip' => '123-456-32-18', 'name' => 'Fundacja Operator', 'address_line1' => 'ul. Testowa 1', 'address_line2' => '00-001 Warszawa',
                'email' => 'faktury@sektorcms.test', 'phone' => null, 'bank_account' => 'PL 61 1090 1014 0000 0712 1981 2874', 'vat_exemption' => null,
            ],
            'sektorcms.ksef.enabled' => true,
        ]);

        Artisan::call('migrate', ['--database' => 'landlord', '--path' => 'database/migrations/landlord', '--force' => true]);
        DomainVerifier::resolveUsing(fn () => []);
        $this->app->instance(KsefGateway::class, $this->ksef = new FakeKsefGateway());
        Carbon::setTestNow('2027-01-30 10:00:00');
        Sleep::fake();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        DomainVerifier::resolveUsing(null);
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    private function payment(array $customer = [], array $attributes = []): Payment
    {
        $customer = Customer::query()->create($customer + [
            'name' => 'Fundacja Nowa', 'tax_id' => '111-111-11-11', 'email' => 'biuro@fundacja-nowa.test', 'address' => "ul. Klienta 2\n30-001 Kraków",
        ]);
        $tenant = Tenant::query()->create(['name' => 'Fundacja C', 'slug' => 'fundacja-c', 'database' => $this->dir.'/c.sqlite', 'customer_id' => $customer->id]);

        return Payment::query()->create($attributes + [
            'tenant_id' => $tenant->id, 'customer_id' => $customer->id, 'number' => 'SCMS/2027/01/0001',
            'description' => 'SektorCMS, plan Standard: abonament miesięczny', 'period_from' => '2027-01-11', 'period_to' => '2027-02-10',
            'amount_net' => 4900, 'vat_rate' => 23, 'amount_gross' => 6027, 'status' => 'pending', 'due_on' => '2027-02-13',
        ]);
    }

    public function test_paid_payment_gets_valid_fa3_invoice(): void
    {
        $payment = $this->payment();
        $billing = app(Billing::class);

        $billing->markPaid($payment, 'przelew', Carbon::parse('2027-01-30'));

        $invoice = Invoice::query()->sole();
        $this->assertNull($billing->lastInvoiceError);
        $this->assertSame('FV/2027/01/0001', $invoice->number);
        $this->assertSame([4900, 1127, 6027, '23'], [$invoice->amount_net, $invoice->amount_vat, $invoice->amount_gross, $invoice->vat_rate]);
        $this->assertSame('2027-01-30', $invoice->paid_on->toDateString());
        $this->assertSame('pending', $invoice->ksef_status);
        $this->assertSame(['1111111111', 'ul. Klienta 2', '30-001 Kraków'], [$invoice->buyer['nip'], $invoice->buyer['address_line1'], $invoice->buyer['address_line2']]);

        foreach (['<NIP>1234563218</NIP>', '<NIP>1111111111</NIP>', '<P_1M>Warszawa</P_1M>', '<P_2>FV/2027/01/0001</P_2>', '<P_6_Od>2027-01-11</P_6_Od>',
            '<P_6_Do>2027-02-10</P_6_Do>', '<P_13_1>49.00</P_13_1>', '<P_14_1>11.27</P_14_1>', '<P_15>60.27</P_15>', '<P_12>23</P_12>',
            '<Zaplacono>1</Zaplacono>', '<DataZaplaty>2027-01-30</DataZaplaty>', '<FormaPlatnosci>6</FormaPlatnosci>', '<NrKlienta>fundacja-c</NrKlienta>'] as $fragment) {
            $this->assertStringContainsString($fragment, $invoice->xml);
        }
        app(FakturaBuilder::class)->validate($invoice->xml);

        $this->assertSame($invoice->id, app(Invoicing::class)->issueFor($payment->refresh())->id);
        $this->assertSame(1, Invoice::query()->count());
    }

    public function test_invoice_before_payment_has_due_date_account_and_works_without_buyer_nip(): void
    {
        $invoice = app(Invoicing::class)->issueFor($this->payment(['tax_id' => null, 'address' => null]));

        $this->assertNull($invoice->paid_on);
        foreach (['<BrakID>1</BrakID>', '<Termin>2027-02-13</Termin>', '<NrRB>61109010140000071219812874</NrRB>'] as $fragment) {
            $this->assertStringContainsString($fragment, $invoice->xml);
        }
        $this->assertStringNotContainsString('<Zaplacono>', $invoice->xml);
    }

    public function test_vat_exempt_seller_and_wrong_data_are_reported(): void
    {
        config(['sektorcms.invoices.seller.vat_exemption' => 'art. 113 ust. 1 ustawy o VAT']);
        $invoice = app(Invoicing::class)->issueFor($this->payment([], ['vat_rate' => 0, 'amount_gross' => 4900]));
        foreach (['<P_13_7>49.00</P_13_7>', '<P_12>zw</P_12>', '<P_19A>art. 113 ust. 1 ustawy o VAT</P_19A>', '<P_15>49.00</P_15>'] as $fragment) {
            $this->assertStringContainsString($fragment, $invoice->xml);
        }

        $other = Payment::query()->create(['tenant_id' => $invoice->tenant_id, 'customer_id' => $invoice->customer_id, 'number' => 'SCMS/2027/01/0002',
            'description' => 'Abonament', 'amount_net' => 4900, 'vat_rate' => 23, 'amount_gross' => 6027, 'status' => 'pending']);
        $this->assertInvoiceFails(fn () => app(Invoicing::class)->issueFor($other), 'VAT 0%');

        config(['sektorcms.invoices.seller.vat_exemption' => null]);
        Customer::query()->whereKey($invoice->customer_id)->update(['tax_id' => '1234567890']);
        $this->assertInvoiceFails(fn () => app(Invoicing::class)->issueFor($other->refresh()), 'NIP klienta');

        $billing = app(Billing::class);
        $billing->markPaid($other->refresh(), 'online');
        $this->assertSame('paid', $other->refresh()->status);
        $this->assertStringContainsString('NIP klienta', (string) $billing->lastInvoiceError);
        $this->assertNull($other->invoice);

        config(['sektorcms.invoices.seller.name' => '']);
        $this->assertInvoiceFails(fn () => app(Invoicing::class)->issueFor($other), 'Brakuje danych sprzedawcy');
    }

    public function test_ksef_command_sends_invoice_and_records_number_and_upo(): void
    {
        $invoice = app(Invoicing::class)->issueFor($this->payment());

        $this->artisan('sektorcms:ksef')->assertSuccessful();
        $invoice->refresh();
        $this->assertSame('sent', $invoice->ksef_status);
        $this->assertSame(['20270130-SO-0001', '20270130-EE-0001'], [$invoice->ksef_session, $invoice->ksef_reference]);
        $this->assertSame([$invoice->xml], $this->ksef->sent);

        $this->ksef->statuses = [['code' => 200, 'description' => 'Sukces', 'details' => [], 'ksef_number' => '1234563218-20270130-0100A0B0C0D0-AB']];
        $this->artisan('sektorcms:ksef')->assertSuccessful();
        $invoice->refresh();
        $this->assertSame('accepted', $invoice->ksef_status);
        $this->assertSame('1234563218-20270130-0100A0B0C0D0-AB', $invoice->ksef_number);
        $this->assertSame('<UPO/>', $invoice->upo);
        $this->assertCount(1, $this->ksef->sent);

        config(['sektorcms.ksef.enabled' => false]);
        $this->artisan('sektorcms:ksef')->assertFailed();
    }

    public function test_rejected_invoice_is_rebuilt_and_sent_again_with_the_same_number(): void
    {
        $invoice = app(Invoicing::class)->issueFor($this->payment());
        $sender = app(KsefSender::class);

        $sender->send($invoice);
        $this->ksef->statuses = [['code' => 450, 'description' => 'Błąd weryfikacji semantyki dokumentu faktury', 'details' => ['Nieprawidłowy adres nabywcy'], 'ksef_number' => null]];
        $sender->refresh($invoice->refresh());
        $this->assertSame('rejected', $invoice->refresh()->ksef_status);
        $this->assertSame('450 Błąd weryfikacji semantyki dokumentu faktury. Nieprawidłowy adres nabywcy.', $invoice->ksef_error);

        Customer::query()->whereKey($invoice->customer_id)->update(['name' => 'Fundacja Nowa Nazwa']);
        Carbon::setTestNow('2027-01-31 09:00:00');
        $sender->send($invoice->refresh());
        $invoice->refresh();
        $this->assertSame(['sent', 'FV/2027/01/0001', '2027-01-31'], [$invoice->ksef_status, $invoice->number, $invoice->issued_on->toDateString()]);
        $this->assertStringContainsString('<Nazwa>Fundacja Nowa Nazwa</Nazwa>', $this->ksef->sent[1]);
        $this->assertNull($invoice->ksef_error);

        $duplicate = app(Invoicing::class)->issueFor(Payment::query()->create(['tenant_id' => $invoice->tenant_id, 'customer_id' => $invoice->customer_id,
            'number' => 'SCMS/2027/01/0003', 'description' => 'Abonament', 'amount_net' => 4900, 'vat_rate' => 23, 'amount_gross' => 6027, 'status' => 'pending']));
        $sender->send($duplicate);
        $this->ksef->statuses = [['code' => 440, 'description' => 'Duplikat faktury', 'details' => ['Duplikat faktury. Faktura o numerze KSeF: 1234563218-20270130-0100A0B0C0D0-AB została już prawidłowo przesłana do systemu w sesji: 20270130-SO-0001'], 'ksef_number' => null]];
        $sender->refresh($duplicate->refresh());
        $this->assertSame('440 Duplikat faktury. Faktura o numerze KSeF: 1234563218-20270130-0100A0B0C0D0-AB została już prawidłowo przesłana do systemu w sesji: 20270130-SO-0001.', $duplicate->refresh()->ksef_error);

        $failing = app(Invoicing::class)->issueFor(Payment::query()->create(['tenant_id' => $invoice->tenant_id, 'customer_id' => $invoice->customer_id,
            'number' => 'SCMS/2027/01/0002', 'description' => 'Abonament', 'amount_net' => 4900, 'vat_rate' => 23, 'amount_gross' => 6027, 'status' => 'pending']));
        $this->ksef->failure = new \RuntimeException('KSeF niedostępny');
        $sender->send($failing);
        $this->assertSame(['error', 'KSeF niedostępny'], [$failing->refresh()->ksef_status, $failing->ksef_error]);
    }

    public function test_panel_issues_lists_sends_and_downloads_invoices(): void
    {
        $admin = LandlordUser::query()->create(['name' => 'Ola', 'email' => 'ola@sektorcms.test', 'password' => 'haslo-do-panelu-123', 'is_active' => true]);
        $payment = $this->payment();
        $panel = 'https://app.sektorcms.pl/panel';

        $this->actingAs($admin, 'landlord')->get($panel.'/platnosci')->assertOk()->assertSee('Wystaw fakturę');
        $this->actingAs($admin, 'landlord')->post($panel.'/platnosci/'.$payment->id.'/faktura')->assertSessionHas('status');
        $invoice = Invoice::query()->sole();

        $this->actingAs($admin, 'landlord')->get($panel.'/faktury')->assertOk()->assertSee('FV/2027/01/0001')->assertSee('Czeka na wysyłkę do KSeF');
        $this->actingAs($admin, 'landlord')->get($panel.'/faktury?stan=uwaga')->assertOk()->assertSee('Brak faktur.');
        $this->actingAs($admin, 'landlord')->get($panel.'/platnosci')->assertOk()->assertSee('FV/2027/01/0001');

        $this->actingAs($admin, 'landlord')->get($panel.'/faktury/'.$invoice->id.'/xml')
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="FV-2027-01-0001.xml"');
        $this->actingAs($admin, 'landlord')->get($panel.'/faktury/'.$invoice->id.'/upo')->assertNotFound();

        $this->ksef->statuses = [
            ['code' => 150, 'description' => 'Trwa przetwarzanie', 'details' => [], 'ksef_number' => null],
            ['code' => 200, 'description' => 'Sukces', 'details' => [], 'ksef_number' => '1234563218-20270130-0100A0B0C0D0-AB'],
        ];
        $this->actingAs($admin, 'landlord')->post($panel.'/faktury/'.$invoice->id.'/wyslij')->assertSessionHas('status');
        $this->assertSame(['accepted', '<UPO/>'], [$invoice->refresh()->ksef_status, $invoice->upo]);
        $this->actingAs($admin, 'landlord')->get($panel.'/faktury/'.$invoice->id.'/upo')->assertOk();

        $this->actingAs($admin, 'landlord')->post($panel.'/faktury/ksef')->assertSessionHas('status');

        config(['sektorcms.invoices.enabled' => false]);
        $this->actingAs($admin, 'landlord')->post($panel.'/platnosci/'.$payment->id.'/faktura')->assertSessionHas('error');
    }

    public function test_test_certificate_for_ksef_test_environment(): void
    {
        $nip = \App\SaaS\Ksef\TestCertificate::randomNip();
        $this->assertTrue(Invoicing::validNip($nip));

        $this->assertTrue(openssl_pkcs12_read(\App\SaaS\Ksef\TestCertificate::make($nip, 'tajne'), $parts, 'tajne'));
        $subject = openssl_x509_parse($parts['cert'])['subject'];
        $this->assertSame(['VATPL-'.$nip, 'PL'], [$subject['organizationIdentifier'], $subject['C']]);

        $this->artisan('sektorcms:ksef-test-certificate', ['--nip' => '123-456-32-18'])->assertSuccessful();
        $this->assertFileExists(storage_path('app/private/ksef-test/1234563218.p12'));
        $this->assertStringContainsString('SEKTORCMS_SELLER_NIP=1234563218', File::get(storage_path('app/private/ksef-test/1234563218.env')));
        File::delete([storage_path('app/private/ksef-test/1234563218.p12'), storage_path('app/private/ksef-test/1234563218.env')]);

        $this->artisan('sektorcms:ksef-test-certificate', ['--nip' => '1234567890'])->assertFailed();
        config(['sektorcms.ksef.mode' => 'production']);
        $this->artisan('sektorcms:ksef-test-certificate')->assertFailed();
    }

    private function assertInvoiceFails(callable $callback, string $message): void
    {
        try {
            $callback();
            $this->fail('Oczekiwano InvoiceException.');
        } catch (InvoiceException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
    }
}

class FakeKsefGateway implements KsefGateway
{
    /** @var array<int, string> */
    public array $sent = [];

    /** @var array<int, array{code: int, description: string, details: array<int, string>, ksef_number: string|null}> */
    public array $statuses = [];

    public ?\Throwable $failure = null;

    public function send(string $xml): array
    {
        if ($this->failure) {
            throw $this->failure;
        }

        $this->sent[] = $xml;
        $n = str_pad((string) count($this->sent), 4, '0', STR_PAD_LEFT);

        return ['session' => '20270130-SO-'.$n, 'reference' => '20270130-EE-'.$n];
    }

    public function status(string $session, string $reference): array
    {
        return array_shift($this->statuses) ?? ['code' => 150, 'description' => 'Trwa przetwarzanie', 'details' => [], 'ksef_number' => null];
    }

    public function upo(string $session, string $reference): ?string
    {
        return '<UPO/>';
    }
}
