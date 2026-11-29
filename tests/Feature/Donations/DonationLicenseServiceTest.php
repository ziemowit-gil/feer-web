<?php

namespace Tests\Feature\Donations;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Modules\Donations\Services\DonationLicenseService;
use Modules\Donations\Services\Settings;
use Tests\TestCase;

/** License Gate: weryfikacja online, cache, okres karencji i zasada „nigdy nie blokuj wpłat”. */
class DonationLicenseServiceTest extends TestCase
{
    use RefreshDatabase, InteractsWithDonationsModule;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://fundacja.example.org']);
        $this->bootDonationsModule(null);
        config(['donations.license.check_url' => 'https://license.test/check', 'donations.license.forced_plan' => null]);
        Settings::set('license_key', 'DON-TEST-KEY');
    }

    private function license(): DonationLicenseService
    {
        $l = app(DonationLicenseService::class);
        $l->forget();

        return $l;
    }

    public function test_valid_key_gives_plan_and_is_bound_to_domain(): void
    {
        Http::fake(['license.test/*' => Http::response(['valid' => true, 'plan' => 'pro', 'expires_at' => now()->addYear()->toDateString()])]);

        $state = $this->license()->state(refresh: true);

        $this->assertSame('valid', $state['status']);
        $this->assertSame('pro', $state['plan']);
        $this->assertTrue($this->license()->allows('recurring'));
        Http::assertSent(fn ($r) => $r['host'] === 'fundacja.example.org' && $r['key'] === 'DON-TEST-KEY');
        $this->assertNotNull(Settings::get('license_last_verified_at'));
    }

    public function test_result_is_cached_between_requests(): void
    {
        Http::fake(['license.test/*' => Http::response(['valid' => true, 'plan' => 'basic'])]);
        $license = $this->license();
        $license->state(refresh: true);
        app(DonationLicenseService::class)->state(); // ten sam singleton
        (new DonationLicenseService())->state();      // nowa instancja — wynik z cache

        Http::assertSentCount(1);
        $this->assertFalse($license->allows('recurring'));
        $this->assertTrue($license->allows('csv_export'));
    }

    public function test_network_error_within_grace_period_keeps_last_plan(): void
    {
        Settings::setMany(['license_last_verified_at' => now()->subDays(5)->toIso8601String(), 'license_last_plan' => 'pro']);
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $state = $this->license()->state(refresh: true);

        $this->assertSame('grace', $state['status']);
        $this->assertSame('pro', $state['plan']);
        $this->assertTrue($this->license()->canManage());
        $this->assertTrue($this->license()->allows('multistep'));
    }

    public function test_server_error_counts_as_offline_not_invalid(): void
    {
        Settings::setMany(['license_last_verified_at' => now()->subDay()->toIso8601String(), 'license_last_plan' => 'basic']);
        Http::fake(['license.test/*' => Http::response('Bad gateway', 502)]);

        $this->assertSame('grace', $this->license()->state(refresh: true)['status']);
    }

    public function test_after_grace_period_admin_is_locked_but_donations_continue(): void
    {
        Settings::setMany(['license_last_verified_at' => now()->subDays(20)->toIso8601String(), 'license_last_plan' => 'pro']);
        Http::fake(fn () => throw new ConnectionException('down'));

        $license = $this->license();
        $this->assertSame('grace_over', $license->state(refresh: true)['status']);
        $this->assertFalse($license->canManage());
        $this->assertFalse($license->allows('recurring'));
        // Darczyńcy: formularz działa dalej w zakresie ostatnio potwierdzonego planu.
        $this->assertTrue($license->acceptsDonations());
        $this->assertTrue($license->allowsForDonors('recurring'));
    }

    public function test_invalid_key_is_rejected(): void
    {
        Http::fake(['license.test/*' => Http::response(['valid' => false, 'message' => 'Klucz dla innej domeny.'])]);

        $state = $this->license()->state(refresh: true);

        $this->assertSame('invalid', $state['status']);
        $this->assertNull($this->license()->plan());
        $this->assertTrue($this->license()->acceptsDonations());
    }

    public function test_missing_key(): void
    {
        Settings::set('license_key', '');
        Http::fake();

        $this->assertSame('missing', $this->license()->state(refresh: true)['status']);
        Http::assertNothingSent();
    }

    public function test_feer_hosts_are_always_pro(): void
    {
        config(['app.url' => 'https://feer.org.pl']);
        Http::fake();

        $st = $this->license()->state(refresh: true); 
        $this->assertSame('pro', $st['plan']);
        Http::assertNothingSent();
    }

    public function test_knc_has_domain_license_until_end_of_june_2027(): void
    {
        config(['app.url' => 'https://knc.org.pl']);
        Settings::set('license_key', '');
        Http::fake();
        $this->travelTo(\Carbon\Carbon::parse('2027-06-30 22:00'));

        $state = $this->license()->state(refresh: true);
        $this->assertSame('valid', $state['status']);
        $this->assertSame('pro', $state['plan']);
        $this->assertSame('2027-06-30', $state['expires_at']);
        Http::assertNothingSent();

        $this->travelTo(\Carbon\Carbon::parse('2027-07-01 08:00'));
        $this->assertSame('missing', $this->license()->state(refresh: true)['status']);
        // Po wygaśnięciu formularz działa dalej w zakresie ostatniego planu.
        $this->assertTrue($this->license()->allowsForDonors('recurring'));
    }
}
