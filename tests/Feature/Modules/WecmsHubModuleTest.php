<?php

namespace Tests\Feature\Modules;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\WecmsHub\Support\HubClient;
use Modules\WecmsHub\Support\HubState;
use Tests\TestCase;

/** Moduł „Licencje i płatności (weCMS)”: połączenie z usługą, synchronizacja, zamówienie, klucze z usługi. */
class WecmsHubModuleTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'wch_abcdefghijABCDEFGHIJ0123456789abcdefghij';

    protected function setUp(): void
    {
        parent::setUp();
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
        config(['wecms-hub.url' => 'https://hub.test', 'wecms-hub.token' => '']);
        HubState::forget();
    }

    protected function tearDown(): void
    {
        HubState::forget();
        parent::tearDown();
    }

    private function snapshot(array $overrides = []): array
    {
        return array_replace_recursive([
            'site' => ['name' => 'Kreatywni', 'domain' => 'knc.example.org', 'customer' => 'Fundacja', 'hosting' => 'own', 'hosting_label' => 'U nas (serwer FEER)'],
            'subscriptions' => [[
                'id' => 7, 'product' => 'donations-pro', 'name' => 'Darowizny i zbiórki — plan pro', 'type' => 'module', 'type_label' => 'Licencja modułu',
                'feature' => 'donations', 'plan' => 'pro', 'starts_on' => '2026-12-01', 'expires_on' => '2027-12-01',
                'status' => 'active', 'status_label' => 'Aktywna', 'price' => '1 000,00 zł netto / rok', 'renewable' => true,
            ]],
            'orders' => [[
                'number' => 'ZAM/2026/0001', 'total_gross' => '1 230,00 zł', 'due_on' => '2026-12-17', 'overdue' => false,
                'items' => ['Hosting'], 'pay_url' => 'https://hub.test/platnosc/'.str_repeat('a', 40),
            ]],
            'catalog' => [['code' => 'wecms-pro', 'name' => 'weCMS — wersja płatna', 'type_label' => 'Wersja płatna weCMS', 'description' => 'Wszystko', 'price' => '2 000,00 zł netto / rok', 'orderable' => true]],
            'license' => null,
            'module_keys' => ['donations' => 'DONATIONS-KEY123'],
            'contact_email' => null,
            'synced_at' => now()->toIso8601String(),
        ], $overrides);
    }

    public function test_admin_page_connect_sync_and_order(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Http::fake([
            'hub.test/api/v1/sites/sync' => Http::response($this->snapshot()),
            'hub.test/api/v1/orders' => Http::response(['number' => 'ZAM/2026/0002', 'pay_url' => 'https://hub.test/platnosc/'.str_repeat('b', 40)], 201),
        ]);

        $this->actingAs($admin)->get(route('admin.wecms-hub.index'))->assertOk()->assertSee('Połącz z usługą');

        $this->post(route('admin.wecms-hub.connect'), ['token' => 'zly'])->assertSessionHasErrors('token');
        $this->post(route('admin.wecms-hub.connect'), ['token' => self::TOKEN])->assertRedirect(route('admin.wecms-hub.index'));

        Http::assertSent(fn ($r) => $r->url() === 'https://hub.test/api/v1/sites/sync'
            && $r->hasHeader('Authorization', 'Bearer '.self::TOKEN)
            && is_array($r['report']['modules'] ?? null) && filled($r['report']['cms_version'] ?? null));
        $this->assertSame(self::TOKEN, HubClient::token());
        $this->assertStringNotContainsString(self::TOKEN, (string) file_get_contents(HubState::path()));

        $this->get(route('admin.wecms-hub.index'))->assertOk()
            ->assertSee('Darowizny i zbiórki — plan pro')->assertSee('ZAM/2026/0001')->assertSee('weCMS — wersja płatna')
            ->assertDontSee('Połącz z usługą');

        $this->post(route('admin.wecms-hub.order'), ['product' => 'wecms-pro'])->assertRedirect('https://hub.test/platnosc/'.str_repeat('b', 40));

        $this->post(route('admin.wecms-hub.disconnect'))->assertRedirect();
        $this->assertFalse(HubClient::connected());
    }

    public function test_menu_shows_item_for_admin(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $entries = \App\Support\AdminMenu::entries(\App\Support\AdminMenu::for(auth()->user()))['entries'];
        $this->assertContains('Licencje i płatności', array_column($entries, 'label'));
    }

    public function test_non_admin_cannot_open_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_PR_EDITOR]))
            ->get(route('admin.wecms-hub.index'))->assertForbidden();
    }

    public function test_failed_sync_keeps_previous_snapshot(): void
    {
        HubState::storeToken(self::TOKEN);
        HubState::put(['snapshot' => $this->snapshot()]);
        Http::fake(['hub.test/*' => Http::response('', 500)]);

        $this->artisan('wecms-hub:sync')->assertFailed();
        $this->assertSame('Kreatywni', HubState::snapshot()['site']['name']);
        $this->assertStringContainsString('HTTP 500', HubState::get('error'));
    }

    public function test_keys_from_hub_are_applied_when_env_is_empty(): void
    {
        HubState::put(['snapshot' => $this->snapshot(['license' => ['key' => 'WCMS-TEST', 'edition' => 'standard', 'expires_on' => '2027-12-01', 'public_key' => 'PEM']])]);
        config(['editions.license_key' => '', 'license.public_key' => null, 'donations.license.key' => '']);

        $provider = new \Modules\WecmsHub\Providers\WecmsHubServiceProvider($this->app);
        (fn () => $this->applyKeys())->call($provider);

        $this->assertSame('WCMS-TEST', config('editions.license_key'));
        $this->assertSame('PEM', config('license.public_key'));
        $this->assertSame('DONATIONS-KEY123', config('donations.license.key'));

        // .env wygrywa.
        config(['editions.license_key' => 'WCMS-ENV']);
        (fn () => $this->applyKeys())->call($provider);
        $this->assertSame('WCMS-ENV', config('editions.license_key'));
    }

    private function ssoLink(array $payload): string
    {
        $b64 = fn (string $raw) => rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
        $body = $b64(json_encode($payload));

        return '/wecms-hub/sso?t='.$body.'.'.$b64(hash_hmac('sha256', $body, hash('sha256', self::TOKEN), true));
    }

    public function test_hub_sso_logs_in_admin_once(): void
    {
        config(['wecms-hub.token' => self::TOKEN]);
        User::factory()->create(['role' => User::ROLE_EDITOR, 'email' => 'red@example.org']);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'email' => 'admin@example.org']);
        $payload = ['aud' => 'localhost', 'exp' => time() + 60, 'nonce' => str_repeat('a', 32), 'email' => 'inny@example.org', 'by' => 'Test'];
        $link = $this->ssoLink($payload);

        $this->get($link)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);

        auth()->logout();
        $this->get($link)->assertForbidden(); // jednorazowy
        $this->get($this->ssoLink(['nonce' => str_repeat('b', 32), 'exp' => time() - 5] + $payload))->assertForbidden();
        $this->get($this->ssoLink(['nonce' => str_repeat('c', 32), 'aud' => 'inna.example.org'] + $payload))->assertForbidden();
        $this->get('/wecms-hub/sso?t=zly.podpis')->assertForbidden();
        $this->assertGuest();
    }
}
