<?php

namespace Tests\Feature;

use App\Multitenancy\Tenant;
use App\SaaS\Billing;
use App\SaaS\DomainVerifier;
use App\SaaS\Mail\TenantWelcomeMail;
use App\SaaS\Models\Announcement;
use App\SaaS\Models\LandlordUser;
use App\SaaS\Models\Payment;
use App\SaaS\Models\Plan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SektorCmsPanelTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir().'/sektorcms-panel-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($this->dir);
        touch($this->dir.'/landlord.sqlite');

        config([
            'sektorcms.tenancy' => true,
            'sektorcms.central_domain' => 'app.sektorcms.pl',
            'sektorcms.central_url' => 'https://app.sektorcms.pl',
            'sektorcms.sqlite_directory' => $this->dir,
            'database.connections.landlord' => ['driver' => 'sqlite', 'database' => $this->dir.'/landlord.sqlite', 'prefix' => '', 'foreign_key_constraints' => true],
            'database.connections.tenant' => ['driver' => 'sqlite', 'database' => null, 'prefix' => '', 'foreign_key_constraints' => true],
            'multitenancy.landlord_database_connection_name' => 'landlord',
            'multitenancy.tenant_database_connection_name' => 'tenant',
        ]);

        Artisan::call('migrate', ['--database' => 'landlord', '--path' => 'database/migrations/landlord', '--force' => true]);
        DomainVerifier::resolveUsing(fn () => []);
    }

    protected function tearDown(): void
    {
        Tenant::forgetCurrent();
        DomainVerifier::resolveUsing(null);

        foreach (Tenant::query()->pluck('slug') as $slug) {
            File::deleteDirectory(storage_path('app/tenants/'.$slug));
            File::deleteDirectory(storage_path('app/public/tenants/'.$slug));
        }

        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    private function admin(): LandlordUser
    {
        return LandlordUser::query()->create(['name' => 'Ola Panel', 'email' => 'ola@sektorcms.test', 'password' => 'haslo-do-panelu-123', 'is_active' => true]);
    }

    private function paidPlan(array $attributes = []): Plan
    {
        return Plan::query()->create($attributes + [
            'key' => 'standard', 'name' => 'Standard', 'edition' => 'pro', 'price_monthly' => 4900, 'price_yearly' => 49000,
            'vat_rate' => 23, 'trial_days' => 14, 'is_active' => true, 'is_public' => true,
        ]);
    }

    private function tenant(array $attributes = []): Tenant
    {
        return Tenant::query()->create($attributes + ['name' => 'Fundacja C', 'slug' => 'fundacja-c', 'database' => $this->dir.'/c.sqlite']);
    }

    public function test_panel_needs_login_and_works_only_in_tenancy_mode(): void
    {
        $this->get('https://app.sektorcms.pl/panel')->assertRedirect('https://app.sektorcms.pl/panel/logowanie');
        $this->get('https://app.sektorcms.pl/panel/logowanie')->assertOk()->assertSee('Panel SektorCMS');

        config(['sektorcms.tenancy' => false]);
        $response = $this->get('https://app.sektorcms.pl/panel/logowanie');
        $this->assertNotSame(200, $response->getStatusCode());
        $response->assertDontSee('Panel SektorCMS');
    }

    public function test_admin_logs_in_and_sees_every_section(): void
    {
        $this->admin();
        $tenant = $this->tenant(['plan_id' => $this->paidPlan()->id]);

        $this->post('https://app.sektorcms.pl/panel/logowanie', ['email' => 'ola@sektorcms.test', 'password' => 'zle-haslo'])
            ->assertSessionHasErrors('email');
        $this->post('https://app.sektorcms.pl/panel/logowanie', ['email' => 'ola@sektorcms.test', 'password' => 'haslo-do-panelu-123'])
            ->assertRedirect('https://app.sektorcms.pl/panel');

        foreach (['', 'instalacje', 'instalacje/nowa', 'instalacje/'.$tenant->id, 'instalacje/'.$tenant->id.'/edytuj', 'klienci', 'klienci/nowy',
            'plany', 'plany/nowy', 'platnosci', 'platnosci/nowa?instalacja='.$tenant->id, 'komunikaty', 'komunikaty/nowy', 'domeny',
            'operacje', 'dziennik', 'administratorzy'] as $path) {
            $this->get('https://app.sektorcms.pl/panel/'.$path)->assertOk();
        }

        $this->get('https://app.sektorcms.pl/panel/nie-ma-takiej')->assertNotFound();
    }

    public function test_panel_creates_tenant_with_own_database_and_logs_into_it(): void
    {
        Mail::fake();
        $admin = $this->admin();
        $plan = $this->paidPlan();

        $this->actingAs($admin, 'landlord')
            ->post('https://app.sektorcms.pl/panel/instalacje', [
                'name' => 'Fundacja Nowa', 'slug' => 'fundacja-nowa', 'plan_id' => $plan->id, 'billing_cycle' => 'monthly',
                'new_customer' => 'Fundacja Nowa', 'admin_name' => 'Jan Nowy', 'admin_email' => 'jan@fundacja-nowa.test', 'send_welcome' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('error');

        $tenant = Tenant::query()->where('slug', 'fundacja-nowa')->firstOrFail();
        $this->assertSame('trial', $tenant->status);
        $this->assertSame(today()->addDays(14)->toDateString(), $tenant->trial_ends_at->toDateString());
        $this->assertSame('Fundacja Nowa', $tenant->customer->name);
        $this->assertFileExists($tenant->database);
        Mail::assertSent(TenantWelcomeMail::class, fn ($mail) => $mail->hasTo('jan@fundacja-nowa.test'));

        $tenant->execute(function () use ($tenant) {
            $this->assertSame($tenant->name, \App\Models\SiteSetting::query()->orderBy('id')->value('site_name'));
            $this->assertTrue(\App\Models\User::query()->where('email', 'jan@fundacja-nowa.test')->exists());
        });

        $inspection = app(\App\SaaS\TenantInspector::class)->inspect($tenant);
        $this->assertTrue($inspection['health']['database']);
        $this->assertSame(0, $inspection['health']['pending_migrations']);

        $sso = $this->actingAs($admin, 'landlord')->post('https://app.sektorcms.pl/panel/instalacje/'.$tenant->id.'/zaloguj');
        $ssoUrl = (string) $sso->headers->get('Location');
        $this->assertStringStartsWith('https://app.sektorcms.pl/fundacja-nowa/sektorcms/sso?t=', $ssoUrl);

        $this->get($ssoUrl)->assertRedirect('https://app.sektorcms.pl/fundacja-nowa/'.config('app.admin_prefix', 'admin'));
        $this->get($ssoUrl)->assertRedirect();
        $this->assertSame(1, \App\SaaS\Models\LoginToken::query()->whereNotNull('used_at')->count());
    }

    public function test_billing_runs_trial_overdue_suspension_and_payment(): void
    {
        $plan = $this->paidPlan();
        $tenant = $this->tenant(['plan_id' => $plan->id, 'status' => 'trial', 'trial_ends_at' => Carbon::parse('2027-01-10')]);
        $billing = app(Billing::class);

        $this->assertSame(['trial_ended' => 0, 'past_due' => 0, 'suspended' => 0], $billing->run(Carbon::parse('2027-01-10')));

        $stats = $billing->run(Carbon::parse('2027-01-11'));
        $tenant->refresh();
        $this->assertSame(1, $stats['trial_ended']);
        $this->assertSame('past_due', $tenant->status);
        $payment = Payment::query()->where('tenant_id', $tenant->id)->firstOrFail();
        $this->assertSame(4900, $payment->amount_net);
        $this->assertSame(6027, $payment->amount_gross);
        $this->assertSame('2027-01-11', $payment->period_from->toDateString());

        $billing->run(Carbon::parse('2027-01-11')->addDays((int) config('sektorcms.billing.grace_days', 14) + 1));
        $this->assertSame('suspended', $tenant->refresh()->status);
        $this->assertSame(Billing::NONPAYMENT, $tenant->suspended_reason);

        $billing->markPaid($payment->refresh(), 'przelew', Carbon::parse('2027-01-30'));
        $tenant->refresh();
        $this->assertSame('active', $tenant->status);
        $this->assertSame('2027-02-10', $tenant->paid_until->toDateString());
        $this->assertSame('paid', $payment->refresh()->status);
    }

    public function test_domain_becomes_main_address_after_https_check_and_is_lost_after_two_failures(): void
    {
        $tenant = $this->tenant(['domain' => 'fundacja-c.pl', 'domain_verification_token' => 'abc123']);
        $verifier = app(DomainVerifier::class);

        $works = true;
        Http::fake(function ($request) use (&$works) {
            return $works && $request->url() === 'https://fundacja-c.pl/.well-known/sektorcms-domain'
                ? Http::response('abc123')
                : Http::response('', 404);
        });

        $this->assertTrue($verifier->verify($tenant));
        $this->assertSame('https://fundacja-c.pl', $tenant->refresh()->url());
        $this->assertSame(['Działa, to główny adres', 'dot-ok'], $tenant->domainState());

        $works = false;
        $this->assertTrue($verifier->verify($tenant->refresh()));
        $this->assertSame('dot-warn', $tenant->domainState()[1]);
        $this->assertFalse($verifier->verify($tenant->refresh()));
        $this->assertSame('https://app.sektorcms.pl/fundacja-c', $tenant->refresh()->url());
    }

    public function test_domain_without_certificate_is_reported_but_not_used(): void
    {
        $tenant = $this->tenant(['domain' => 'fundacja-c.pl', 'domain_verification_token' => 'abc123']);

        Http::fake([
            'https://fundacja-c.pl/*' => fn () => throw new \Illuminate\Http\Client\ConnectionException('SSL certificate problem'),
            'http://fundacja-c.pl/*' => Http::response('abc123'),
        ]);

        $this->assertFalse(app(DomainVerifier::class)->verify($tenant));
        $this->assertSame('Kieruje na SektorCMS, brak ważnego certyfikatu HTTPS', $tenant->refresh()->domainState()[0]);
        $this->assertNull($tenant->domain_verified_at);
    }

    public function test_plan_form_parses_prices_and_announcements_target_plans(): void
    {
        $this->actingAs($this->admin(), 'landlord')
            ->post('https://app.sektorcms.pl/panel/plany', [
                'key' => 'mini', 'name' => 'Mini', 'edition' => 'pro', 'price_monthly' => '29,99', 'price_yearly' => '299',
                'vat_rate' => 23, 'trial_days' => 7, 'is_active' => '1',
            ])
            ->assertRedirect('https://app.sektorcms.pl/panel/plany');

        $plan = Plan::query()->where('key', 'mini')->firstOrFail();
        $this->assertSame(2999, $plan->price_monthly);
        $this->assertSame(29900, $plan->price_yearly);
        $this->assertFalse($plan->is_public);

        $inPlan = $this->tenant(['plan_id' => $plan->id]);
        $other = $this->tenant(['name' => 'Fundacja D', 'slug' => 'fundacja-d', 'database' => $this->dir.'/d.sqlite']);
        Announcement::query()->create(['title' => 'Przerwa', 'body' => 'W nocy przerwa.', 'level' => 'warning', 'audience' => 'plans', 'audience_ids' => [$plan->id], 'is_active' => true]);

        $this->assertCount(1, Announcement::forTenant($inPlan));
        $this->assertCount(0, Announcement::forTenant($other));
    }

    public function test_console_commands_for_admins_list_and_billing(): void
    {
        $this->artisan('sektorcms:admin-create', ['email' => 'ktos@sektorcms.test', 'name' => 'Ktoś', '--password' => 'krotkie'])->assertFailed();
        $this->artisan('sektorcms:admin-create', ['email' => 'ktos@sektorcms.test', 'name' => 'Ktoś', '--password' => 'wystarczajaco-dlugie'])->assertSuccessful();
        $this->assertTrue(LandlordUser::query()->where('email', 'ktos@sektorcms.test')->exists());

        $this->tenant();
        $this->artisan('sektorcms:tenants')->assertSuccessful()->expectsOutputToContain('fundacja-c');
        $this->artisan('sektorcms:billing', ['--date' => '2027-01-01'])->assertSuccessful();
        $this->artisan('sektorcms:tenant-purge', ['slug' => 'fundacja-c', '--force' => true])->assertFailed();

        config(['sektorcms.tenancy' => false]);
        $this->artisan('sektorcms:tenants')->assertFailed();
    }
}
