<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Modules\WecmsHub\Support\HubClient;
use Modules\WecmsHub\Support\HubState;
use Tests\TestCase;

class WecmsHubSelfAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        HubState::forget();
        config(['wecms-hub.url' => 'https://hub.test', 'wecms-hub.token' => 'wch_test']);
    }

    protected function tearDown(): void
    {
        HubState::forget();
        parent::tearDown();
    }

    private function fakeHub(array $snapshot): void
    {
        Http::fake(['hub.test/*' => Http::response($snapshot + ['site' => ['name' => 'X', 'domain' => 'x.pl', 'customer' => 'K', 'hosting' => 'own', 'hosting_label' => 'U nas']])]);
    }

    public function test_sso_is_refused_in_self_administration(): void
    {
        HubState::setSelfAdmin(true);

        $this->get('/wecms-hub/sso?t=cokolwiek')->assertForbidden();
    }

    public function test_hub_can_turn_self_admin_on_but_not_off(): void
    {
        $this->fakeHub(['self_admin' => true]);
        HubClient::sync();
        $this->assertTrue(HubState::selfAdmin());

        $this->fakeHub(['self_admin' => false]);
        HubClient::sync();
        $this->assertTrue(HubState::selfAdmin());
    }

    public function test_demo_accounts_are_not_applied_and_report_says_self_admin(): void
    {
        HubState::setSelfAdmin(true);
        $this->fakeHub(['demo' => ['accounts' => [['role' => 'admin', 'email' => 'admin@demo.x.pl', 'password' => 'Haslo-123456']]]]);

        HubClient::sync();

        $this->assertDatabaseMissing('users', ['email' => 'admin@demo.x.pl']);
        $this->assertTrue(HubClient::report()['self_admin']);
        Http::assertSent(fn ($request) => ($request['report']['self_admin'] ?? null) === true);
    }
}
