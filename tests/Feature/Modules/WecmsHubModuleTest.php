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

    public function test_demo_bar_from_hub_overrides_env(): void
    {
        $provider = new \Modules\WecmsHub\Providers\WecmsHubServiceProvider($this->app);
        config(['app.preview_bar' => 'Z env']);

        HubState::put(['snapshot' => $this->snapshot()]);
        (fn () => $this->applyDemoBar())->call($provider);
        $this->assertSame('Z env', config('app.preview_bar'));

        HubState::put(['snapshot' => $this->snapshot(['demo' => ['enabled' => false, 'login' => 'x', 'password_hash' => null, 'bar' => 'Wersja demo']])]);
        (fn () => $this->applyDemoBar())->call($provider);
        $this->assertSame('Wersja demo', config('app.preview_bar'));
        $this->get('/')->assertSee('Wersja demo');

        HubState::put(['snapshot' => $this->snapshot(['demo' => ['enabled' => false, 'login' => 'x', 'password_hash' => null, 'bar' => '']])]);
        (fn () => $this->applyDemoBar())->call($provider);
        $this->assertNull(config('app.preview_bar'));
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

    public function test_demo_gate_from_env_asks_for_login_and_lets_in(): void
    {
        config(['wecms-hub.demo' => ['login' => 'pietrus', 'password' => 'haslo-demo-1']]);
        $this->assertContains(\Modules\WecmsHub\Http\Middleware\DemoGateMiddleware::class,
            app(\Illuminate\Contracts\Http\Kernel::class)->getMiddlewareGroups()['web'], 'Bramka musi być w grupie web jądra HTTP.');

        $this->get('/kontakt?x=1')->assertOk()->assertSee('To jest wersja demo')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->call('HEAD', '/')->assertOk();
        $this->post('/kontakt', [])->assertForbidden();
        $this->post('/wersja-demo', ['login' => 'pietrus', 'password' => 'zle', 'next' => '/kontakt?x=1'])
            ->assertRedirect('/kontakt?x=1')->assertSessionHasErrors('login');
        $this->post('/wersja-demo', ['login' => 'pietrus', 'password' => 'haslo-demo-1', 'next' => 'https://zly.example/'])->assertRedirect('/');
        $this->get('/')->assertDontSee('To jest wersja demo');

        // Bez danych strona jest otwarta.
        config(['wecms-hub.demo' => ['login' => '', 'password' => '']]);
        $this->flushSession();
        $this->get('/')->assertDontSee('To jest wersja demo');
    }

    public function test_demo_gate_from_hub_overrides_env_and_change_logs_out(): void
    {
        config(['wecms-hub.demo' => ['login' => 'env', 'password' => 'env-haslo']]);
        HubState::put(['snapshot' => $this->snapshot(['demo' => ['enabled' => true, 'login' => 'pietrus', 'password_hash' => password_hash('z-uslugi-1', PASSWORD_BCRYPT)]])]);

        $this->post('/wersja-demo', ['login' => 'env', 'password' => 'env-haslo'])->assertSessionHasErrors('login');
        $this->post('/wersja-demo', ['login' => 'pietrus', 'password' => 'z-uslugi-1'])->assertRedirect('/');
        $this->get('/')->assertDontSee('To jest wersja demo');

        // Nowe hasło w usłudze — trzeba wpisać je ponownie.
        HubState::put(['snapshot' => $this->snapshot(['demo' => ['enabled' => true, 'login' => 'pietrus', 'password_hash' => password_hash('nowe-haslo-2', PASSWORD_BCRYPT)]])]);
        $this->get('/')->assertSee('To jest wersja demo');

        // Wyłączone w usłudze — strona otwarta mimo danych w .env.
        HubState::put(['snapshot' => $this->snapshot(['demo' => ['enabled' => false, 'login' => 'pietrus', 'password_hash' => null]])]);
        $this->get('/')->assertDontSee('To jest wersja demo');
        $this->assertTrue(HubClient::report()['demo_gate'] === false);
    }

    public function test_demo_after_until_shows_expired_page_but_admin_can_log_in(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-12-11 12:00:00');
        $demo = ['enabled' => true, 'login' => 'pietrus', 'password_hash' => password_hash('z-uslugi-1', PASSWORD_BCRYPT)];

        HubState::put(['snapshot' => $this->snapshot(['demo' => $demo + ['until' => '2026-12-11']])]);
        $this->get('/')->assertSee('To jest wersja demo')->assertDontSee('Demo straciło ważność');

        HubState::put(['snapshot' => $this->snapshot(['demo' => $demo + ['until' => '2026-12-10']])]);
        $this->get('/')->assertForbidden()->assertSee('Demo straciło ważność')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->post('/wersja-demo', ['login' => 'pietrus', 'password' => 'z-uslugi-1'])->assertForbidden();
        $this->get('/login')->assertDontSee('Demo straciło ważność');

        $this->actingAs(User::factory()->create(['email' => 'redaktor-pr@demo.example.org']))->get('/')->assertSee('Demo straciło ważność');
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))->get('/')->assertDontSee('Demo straciło ważność');

        // Wyłączona wersja demo — termin bez znaczenia.
        HubState::put(['snapshot' => $this->snapshot(['demo' => ['enabled' => false] + $demo + ['until' => '2026-12-10']])]);
        \Illuminate\Support\Facades\Auth::logout();
        $this->get('/')->assertDontSee('Demo straciło ważność');
    }

    public function test_sync_now_link_runs_sync_but_cannot_log_in(): void
    {
        config(['wecms-hub.token' => self::TOKEN]);
        Http::fake(['hub.test/api/v1/sites/sync' => Http::response($this->snapshot(['demo' => ['enabled' => true, 'login' => 'pietrus', 'password_hash' => password_hash('x-123456', PASSWORD_BCRYPT)]]))]);
        $payload = ['aud' => 'localhost', 'exp' => time() + 60, 'nonce' => str_repeat('d', 32), 'act' => 'sync'];
        $sync = str_replace('/wecms-hub/sso', '/wecms-hub/sync-now', $this->ssoLink($payload));

        $this->getJson($sync)->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('pietrus', HubState::snapshot()['demo']['login']);
        $this->getJson($sync)->assertForbidden(); // jednorazowy

        // Link synchronizacji nie loguje do panelu, a link logowania nie synchronizuje.
        User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->get($this->ssoLink(['nonce' => str_repeat('e', 32)] + $payload))->assertForbidden();
        $this->getJson(str_replace('/wecms-hub/sso', '/wecms-hub/sync-now', $this->ssoLink(['aud' => 'localhost', 'exp' => time() + 60, 'nonce' => str_repeat('f', 32), 'email' => '', 'by' => 'x'])))->assertForbidden();
        $this->assertGuest();
    }

    public function test_demo_accounts_from_hub_are_created_updated_and_disabled(): void
    {
        $hash = password_hash('konto-demo-1', PASSWORD_BCRYPT, ['cost' => 10]);
        $accounts = [
            ['email' => 'admin@demo.pietrus.test', 'name' => 'Administrator (demo)', 'role' => 'admin', 'password_hash' => $hash],
            ['email' => 'edytor-tresci@demo.pietrus.test', 'name' => 'Edytor treści (demo)', 'role' => 'content_editor', 'password_hash' => $hash],
            ['email' => 'zly@pietrus.test', 'name' => 'Poza demo', 'role' => 'admin', 'password_hash' => $hash],
            ['email' => 'nieznana@demo.pietrus.test', 'name' => 'X', 'role' => 'superuser', 'password_hash' => $hash],
        ];

        $this->assertSame(['created' => 2, 'updated' => 0, 'disabled' => 0], \Modules\WecmsHub\Support\DemoAccounts::apply($accounts));
        $admin = \App\Models\User::where('email', 'admin@demo.pietrus.test')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->isDemoAccount());
        $this->assertTrue((bool) $admin->local_login_allowed);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('konto-demo-1', $admin->password));
        $this->assertNull(\App\Models\User::where('email', 'zly@pietrus.test')->first());
        $this->assertSame(['admin@demo.pietrus.test', 'edytor-tresci@demo.pietrus.test'], HubClient::report()['demo_accounts']);

        // Ta sama lista — bez zmian.
        $this->assertSame(['created' => 0, 'updated' => 0, 'disabled' => 0], \Modules\WecmsHub\Support\DemoAccounts::apply($accounts));

        // Logowanie hasłem (konto demo bez 2FA).
        $this->post('/login', ['email' => 'admin@demo.pietrus.test', 'password' => 'konto-demo-1']);
        $this->assertAuthenticatedAs($admin);
        auth()->logout();

        // Usługa nie podaje już redaktora → konto wyłączone, hasło przestaje działać.
        $this->assertSame(1, \Modules\WecmsHub\Support\DemoAccounts::apply([$accounts[0]])['disabled']);
        $editor = \App\Models\User::where('email', 'edytor-tresci@demo.pietrus.test')->firstOrFail();
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('konto-demo-1', $editor->password));

        // Brak klucza accounts w snapshocie nic nie zmienia; pusta lista wyłącza resztę.
        $this->assertSame(0, \Modules\WecmsHub\Support\DemoAccounts::apply(null)['disabled']);
        $this->assertSame(1, \Modules\WecmsHub\Support\DemoAccounts::apply([])['disabled']);
    }
}
