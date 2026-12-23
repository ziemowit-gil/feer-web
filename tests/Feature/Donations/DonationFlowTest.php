<?php

namespace Tests\Feature\Donations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Modules\Donations\Gateways\Data\InitResult;
use Modules\Donations\Gateways\GatewayFactory;
use Modules\Donations\Gateways\Przelewy24Gateway;
use Modules\Donations\Mail\DonationMail;
use Modules\Donations\Models\BankAccount;
use Modules\Donations\Models\Donor;
use Modules\Donations\Models\Payment;
use Modules\Donations\Models\Subscription;
use Modules\Donations\Services\Exporter;
use Modules\Donations\Services\SubscriptionService;
use Modules\Donations\Services\Texts;
use Modules\Donations\Services\ZbpQr;
use Tests\TestCase;

/** Formularz darczyńcy, panel, eksporty, subskrypcje i samoobsługa. */
class DonationFlowTest extends TestCase
{
    use RefreshDatabase, InteractsWithDonationsModule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootDonationsModule('pro');
        Mail::fake();
        $this->gateway('p24', ['merchant_id' => '1111', 'pos_id' => '1111', 'crc' => 'crc', 'api_key' => 'k']);
    }

    public function test_campaign_page_is_accessible_and_translated(): void
    {
        $c = $this->campaign();
        $c->impactTiers()->create(['amount' => 5000, 'description' => ['pl' => 'Godzina terapii', 'en' => 'One therapy hour'], 'is_default' => true]);

        $this->get(route('donations.show', $c))->assertOk()
            ->assertSee('Pomoc dla Ani')->assertSee('Godzina terapii')
            ->assertSee('<progress', false)->assertSee('aria-live="polite"', false)
            ->assertSee('<legend>' . Texts::get('form.amount_legend', [], 'pl') . '</legend>', false);

        $this->get(route('donations.show', $c) . '?lang=en')->assertOk()->assertSee('Help for Ania')->assertSee('One therapy hour')->assertSee('Choose an amount');
        $this->get(route('donations.show', $c) . '?lang=uk')->assertOk()->assertSee('Оберіть суму');
    }

    public function test_single_gateway_is_not_a_question(): void
    {
        $c = $this->campaign();

        $this->get(route('donations.show', $c))->assertOk()
            ->assertSee('<input type="hidden" name="gateway" value="p24">', false)
            ->assertSee(Texts::get('form.gateway_p24', [], 'pl'))
            ->assertDontSee('type="radio" name="gateway"', false)
            ->assertDontSee(Texts::get('form.method_legend', [], 'pl'));

        $this->gateway('payu', ['pos_id' => '1', 'second_key' => 'k', 'client_id' => 'x', 'client_secret' => 'y']);
        $this->get(route('donations.show', $c))->assertOk()
            ->assertSee(Texts::get('form.method_legend', [], 'pl'))
            ->assertSee('type="radio" name="gateway" value="p24"', false)
            ->assertSee('type="radio" name="gateway" value="payu"', false)
            ->assertDontSee('type="hidden" name="gateway"', false);
    }

    public function test_draft_is_hidden_from_public(): void
    {
        $this->get(route('donations.show', $this->campaign(['status' => 'draft'])))->assertNotFound();
    }

    public function test_text_override_from_panel_is_used(): void
    {
        Texts::save(['form__heading' => ['pl' => 'Pomóż Ani już dziś', 'en' => '']]);
        $this->get(route('donations.show', $this->campaign()))->assertSee('Pomóż Ani już dziś');
    }

    public function test_donation_registers_p24_transaction_and_redirects(): void
    {
        $c = $this->campaign();
        Http::fake(['sandbox.przelewy24.pl/api/v1/transaction/register' => Http::response(['data' => ['token' => 'TOKEN-1']])]);

        $this->post(route('donations.store', $c), [
            'amount' => 5000, 'frequency' => 'one_time', 'gateway' => 'p24', 'email' => 'Jan@Example.com', 'first_name' => 'Jan', 'consent_terms' => 1,
        ])->assertRedirect('https://sandbox.przelewy24.pl/trnRequest/TOKEN-1');

        $p = Payment::query()->firstOrFail();
        $this->assertSame('pending', $p->status);
        $this->assertSame(5000, $p->amount);
        $this->assertSame('jan@example.com', $p->donor->email);
        Http::assertSent(fn ($r) => $r['sign'] === Przelewy24Gateway::sign(['sessionId' => $p->session_id, 'merchantId' => 1111, 'amount' => 5000, 'currency' => 'PLN', 'crc' => 'crc'])
            && $r['urlStatus'] === route('donations.webhook', 'p24'));
    }

    public function test_validation_messages_come_from_texts(): void
    {
        $c = $this->campaign();
        $this->from(route('donations.show', $c))->post(route('donations.store', $c), ['amount' => 100, 'gateway' => 'p24', 'email' => 'zly'])
            ->assertSessionHasErrors(['amount' => Texts::get('validation.amount_min', ['min' => \Modules\Donations\Services\Money::format(500)], 'pl'), 'email', 'consent_terms']);
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_recurring_needs_pro_and_recurring_gateway(): void
    {
        $this->bootDonationsModule('basic');
        $c = $this->campaign();
        $this->post(route('donations.store', $c), ['amount' => 5000, 'frequency' => 'monthly', 'gateway' => 'p24', 'email' => 'a@b.pl', 'consent_terms' => 1])
            ->assertSessionHasErrors('frequency');
    }

    public function test_blik_level0_returns_json_for_polling(): void
    {
        $this->gateway('tpay', ['merchant_id' => '01', 'client_id' => 'c', 'client_secret' => 's']);
        Http::fake([
            'openapi.sandbox.tpay.com/oauth/auth' => Http::response(['access_token' => 'T']),
            'openapi.sandbox.tpay.com/transactions' => Http::response(['result' => 'success', 'transactionId' => 'TX1', 'status' => 'pending', 'payments' => ['status' => 'pending']]),
        ]);
        $c = $this->campaign();

        $res = $this->postJson(route('donations.store', $c), ['amount' => 3000, 'frequency' => 'one_time', 'gateway' => 'tpay', 'use_blik' => 1, 'blik_code' => '777 123', 'email' => 'a@b.pl', 'consent_terms' => 1]);

        $res->assertOk()->assertJson(['status' => 'pending', 'redirect' => null]);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/transactions') && data_get($r->data(), 'pay.blikPaymentData.blikToken') === '777123' && data_get($r->data(), 'pay.groupId') === 150);
        $this->assertSame('TX1', Payment::query()->first()->external_id);
    }

    public function test_recurring_charge_failure_schedules_retry_then_pauses(): void
    {
        $c = $this->campaign();
        $donor = Donor::query()->create(['email' => 'stala@example.com', 'first_name' => 'Ola']);
        $sub = Subscription::query()->create(['donor_id' => $donor->id, 'campaign_id' => $c->id, 'gateway' => 'p24', 'amount' => 2000, 'status' => 'active',
            'card_token' => 'REF-1', 'next_charge_at' => now()->subHour()]);
        $fake = \Mockery::mock(\Modules\Donations\Gateways\Contracts\PaymentGatewayInterface::class);
        $fake->shouldReceive('chargeRecurring')->andReturn(InitResult::failed('Brak środków'));
        app(GatewayFactory::class)->fake('p24', $fake);
        $service = app(SubscriptionService::class);

        $service->chargeDue();
        $sub->refresh();
        $this->assertSame('past_due', $sub->status);
        $this->assertSame(1, $sub->failed_attempts);
        $this->assertTrue($sub->next_charge_at->between(now()->addHours(23), now()->addHours(25)));
        Mail::assertSent(DonationMail::class, fn ($m) => $m->subjectLine === Texts::get('email.charge_failed_subject', [], 'pl'));

        foreach ([2, 3, 4] as $attempt) {
            $sub->refresh()->update(['next_charge_at' => now()->subMinutes($attempt)]);
            Payment::query()->update(['created_at' => now()->subDays(2)]);
            $service->chargeDue();
        }
        $sub->refresh();
        $this->assertSame(4, $sub->failed_attempts);
        $this->assertNull($sub->next_charge_at);
        Mail::assertSent(DonationMail::class, fn ($m) => $m->subjectLine === Texts::get('email.charge_stopped_subject', [], 'pl'));
    }

    public function test_self_service_link_cancel_and_change_amount(): void
    {
        $c = $this->campaign();
        $donor = Donor::query()->create(['email' => 'stala@example.com']);
        $sub = Subscription::query()->create(['donor_id' => $donor->id, 'campaign_id' => $c->id, 'gateway' => 'p24', 'amount' => 2000, 'status' => 'active', 'card_token' => 'R']);

        $this->post(route('donations.manage.send'), ['email' => 'stala@example.com'])->assertSessionHas('dn_status');
        Mail::assertSent(DonationMail::class, fn ($m) => str_contains($m->bodyText, '/wesprzyj/moje-wplaty/' . $donor->id) && str_contains($m->bodyText, 'signature='));
        // Nieznany adres — ta sama odpowiedź, brak maila.
        $this->post(route('donations.manage.send'), ['email' => 'nikt@example.com'])->assertSessionHas('dn_status', Texts::get('manage.sent', [], 'pl'));

        // Bez podpisanego linku nie ma dostępu.
        $this->get(route('donations.manage', $donor))->assertForbidden();
        $this->post(route('donations.manage.cancel', $sub))->assertForbidden();

        $this->get(URL::temporarySignedRoute('donations.manage', now()->addHour(), ['donor' => $donor->id]))->assertOk()->assertSee('Pomoc dla Ani');
        $this->post(route('donations.manage.amount', $sub), ['amount' => '35'])->assertRedirect();
        $this->assertSame(3500, $sub->fresh()->amount);
        $this->post(route('donations.manage.cancel', $sub))->assertRedirect();
        $this->assertSame('cancelled', $sub->fresh()->status);
        $this->assertNull($sub->fresh()->card_token);
    }

    public function test_admin_pages_render(): void
    {
        $admin = $this->admin();
        $c = $this->campaign();
        $p = Payment::query()->create(['campaign_id' => $c->id, 'gateway' => 'p24', 'amount' => 5000, 'status' => 'completed', 'paid_at' => now(), 'donor_snapshot' => ['email' => 'x@y.pl']]);
        BankAccount::query()->create(['label' => ['pl' => 'Darowizny PLN'], 'iban' => 'PL61109010140000071219812874', 'recipient' => 'Fundacja']);

        foreach (['dashboard', 'campaigns.index', 'campaigns.create', 'payments.index', 'subscriptions.index', 'gateways.index', 'rachunki.index', 'rachunki.create', 'texts.edit', 'settings.edit'] as $name) {
            $this->actingAs($admin)->get(route('admin.donations_module.' . $name))->assertOk();
        }
        $this->actingAs($admin)->get(route('admin.donations_module.campaigns.edit', $c))->assertOk()->assertSee('Środki zebrane poza CMS');
        $this->actingAs($admin)->get(route('admin.donations_module.payments.show', $p))->assertOk()->assertSee('Historia statusów');
        $this->actingAs($admin)->get(route('admin.donations_module.payments.pdf', $p))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_admin_creates_campaign_with_tiers_and_translations(): void
    {
        $this->actingAs($this->admin())->post(route('admin.donations_module.campaigns.store'), [
            'title' => ['pl' => 'Kalendarz 2027', 'en' => 'Calendar 2027'], 'status' => 'active', 'type' => 'goal', 'layout' => 'wizard', 'payment_mode' => 'online',
            'currency' => 'PLN', 'goal_amount' => '20 000', 'min_amount' => '10', 'max_amount' => '5000', 'default_frequency' => 'one_time',
            'allow_one_time' => 1, 'allow_recurring' => 1, 'allow_custom_amount' => 1, 'rewards_enabled' => 1, 'reward_min_amount' => '60',
            'tiers' => [['amount' => '60', 'frequency' => 'any', 'description' => ['pl' => 'Kalendarz z podziękowaniem']], ['amount' => '120', 'frequency' => 'any']],
            'default_tier' => 0,
        ])->assertRedirect();

        $c = \Modules\Donations\Models\Campaign::query()->where('slug', 'kalendarz-2027')->firstOrFail();
        $this->assertSame(2000000, $c->goal_amount);
        $this->assertSame('wizard', $c->layout);
        $this->assertSame('Calendar 2027', $c->tr('title', 'en'));
        $this->assertSame(6000, $c->default_amount);
        $this->assertCount(2, $c->impactTiers);
    }

    public function test_basic_plan_limits_to_one_gateway(): void
    {
        $this->bootDonationsModule('basic');
        $this->actingAs($this->admin())->put(route('admin.donations_module.gateways.update', 'payu'), ['mode' => 'sandbox', 'is_enabled' => 1])
            ->assertSessionHas('error');
        $this->assertFalse(\Modules\Donations\Models\GatewayConfig::for('payu')->is_enabled);
    }

    public function test_external_contributions_and_csv_import_count_to_progress(): void
    {
        $c = $this->campaign();
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.donations_module.external.store', $c), ['source' => 'wplacam', 'amount' => '150,50', 'contributed_on' => '2026-11-20', 'donors_count' => 3])->assertRedirect();
        $csv = \Illuminate\Http\UploadedFile::fake()->createWithContent('wplacam.csv', "data;kwota;wplat;id\n2026-11-21;100;2;W-1\n2026-11-22;50,00;1;W-2\n");
        $this->actingAs($admin)->post(route('admin.donations_module.external.import', $c), ['source' => 'wplacam', 'file' => $csv])->assertRedirect();
        $csv2 = \Illuminate\Http\UploadedFile::fake()->createWithContent('wplacam.csv', "2026-11-21;100;2;W-1\n");
        $this->actingAs($admin)->post(route('admin.donations_module.external.import', $c), ['source' => 'wplacam', 'file' => $csv2]);

        $c->refresh();
        $this->assertSame(30050, $c->raised_amount);
        $this->assertSame(6, $c->donors_count);
    }

    public function test_csv_export_has_bom_and_xlsx_is_a_valid_zip(): void
    {
        $c = $this->campaign();
        Payment::query()->create(['campaign_id' => $c->id, 'gateway' => 'p24', 'amount' => 5000, 'status' => 'completed', 'donor_snapshot' => ['email' => 'x@y.pl', 'first_name' => '=HYPERLINK("x")']]);
        $admin = $this->admin();

        $csv = $this->actingAs($admin)->get(route('admin.donations_module.payments.export', ['format' => 'csv', 'status' => 'completed']))->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('x@y.pl', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);

        $path = tempnam(sys_get_temp_dir(), 'x');
        Exporter::writeXlsx($path, [Exporter::HEADERS, ['a', 'ż']]);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($path) === true);
        $this->assertStringContainsString('ż', $zip->getFromName('xl/worksheets/sheet1.xml'));
        $this->actingAs($admin)->get(route('admin.donations_module.payments.export', ['format' => 'xlsx']))->assertOk();
    }

    public function test_offline_block_shows_iban_and_zbp_qr(): void
    {
        $acc = BankAccount::query()->create(['label' => ['pl' => 'Darowizny PLN'], 'iban' => 'PL61109010140000071219812874', 'recipient' => 'Fundacja FEER', 'recipient_nip' => '1234567890']);
        $c = $this->campaign(['offline_enabled' => true, 'blik_phone' => '500 600 700']);

        $this->get(route('donations.show', $c))->assertSee('PL61 1090 1014 0000 0712 1981 2874')->assertSee('<svg', false)->assertSee('500 600 700');
        $this->assertSame('1234567890|PL|61109010140000071219812874|000000|Fundacja FEER|Darowizna|||', ZbpQr::payload($acc->compactIban(), 'Fundacja FEER', 'Darowizna', 0, '1234567890'));
        $this->assertTrue(\Modules\Donations\Http\Controllers\Admin\BankAccountController::validIban('PL61109010140000071219812874'));
        $this->assertFalse(\Modules\Donations\Http\Controllers\Admin\BankAccountController::validIban('PL61109010140000071219812875'));
    }
}
