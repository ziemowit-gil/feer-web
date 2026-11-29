<?php

namespace Tests\Feature\Donations;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Donations\Services\ModuleAccess;
use Tests\TestCase;

/** Dostęp do modułu nadawany pojedynczym użytkownikom, niezależnie od roli. */
class DonationAccessTest extends TestCase
{
    use RefreshDatabase, InteractsWithDonationsModule;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootDonationsModule('pro');
        ModuleAccess::flush();
    }

    public function test_user_without_access_gets_403_and_admin_grants_access(): void
    {
        $admin = $this->admin();
        $coordinator = User::factory()->create(['role' => User::ROLE_COORDINATOR]);
        $bip = User::factory()->create(['role' => User::ROLE_BIP_EDITOR]);

        $this->actingAs($coordinator)->get(route('admin.donations_module.dashboard'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.donations_module.settings.edit'))->assertOk()->assertSee('Dostęp użytkowników')->assertSee($coordinator->email);
        $this->actingAs($admin)->put(route('admin.donations_module.settings.access'), ['roles' => [$coordinator->id => 'manager', $bip->id => 'manager']])->assertSessionHas('status');
        ModuleAccess::flush();

        $this->actingAs($coordinator)->get(route('admin.donations_module.dashboard'))->assertOk();
        $this->actingAs($bip)->get(route('admin.donations_module.payments.index'))->assertOk();
        // Osoba z dostępem nie nadaje go dalej i nie widzi listy dostępu.
        $this->actingAs($coordinator)->get(route('admin.donations_module.settings.edit'))->assertOk()->assertDontSee('Dostęp użytkowników i role');
        $this->actingAs($coordinator)->put(route('admin.donations_module.settings.access'), ['roles' => []])->assertForbidden();

        // Odebranie dostępu.
        $this->actingAs($admin)->put(route('admin.donations_module.settings.access'), ['roles' => [$bip->id => 'manager']]);
        ModuleAccess::flush();
        $this->actingAs($coordinator)->get(route('admin.donations_module.dashboard'))->assertForbidden();
        $this->actingAs($bip)->get(route('admin.donations_module.dashboard'))->assertOk();
    }

    public function test_menu_shows_module_for_granted_user_and_admin(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_COORDINATOR]);
        $this->assertFalse(ModuleAccess::allows($user));
        ModuleAccess::sync([$user->id], $this->admin());
        $this->assertTrue(ModuleAccess::allows($user));
        $this->assertTrue(ModuleAccess::allows($this->admin()));
    }

    public function test_admin_sets_plan_and_expiry_in_panel_when_allowed(): void
    {
        config(['donations.license.forced_plan' => null, 'donations.license.panel_override' => false, 'app.url' => 'https://inna-fundacja.example.org', 'donations.license.check_url' => 'https://license.test/x']);
        \Illuminate\Support\Facades\Http::fake();
        $admin = $this->admin();
        $license = app(\Modules\Donations\Services\DonationLicenseService::class);

        // Domyślnie wyłączone — bez formularza i z 403.
        $this->actingAs($admin)->get(route('admin.donations_module.settings.edit'))->assertDontSee('Plan licencji ustawiany w panelu');
        $this->actingAs($admin)->put(route('admin.donations_module.settings.plan'), ['manual_plan' => 'pro'])->assertForbidden();

        config(['donations.license.panel_override' => true]);
        $this->actingAs($admin)->get(route('admin.donations_module.settings.edit'))->assertSee('Plan licencji ustawiany w panelu');
        $this->actingAs($admin)->put(route('admin.donations_module.settings.plan'), ['manual_plan' => 'basic', 'manual_expires_at' => now()->addMonth()->toDateString(), 'manual_note' => 'umowa 1/2026'])->assertSessionHas('status');
        $license->forget();
        $this->assertSame('basic', $license->plan());
        $this->assertStringContainsString('umowa 1/2026', $license->state()['message']);

        // Osoba z dostępem do modułu (nie administrator) nie zmieni planu.
        $user = User::factory()->create(['role' => User::ROLE_COORDINATOR]);
        ModuleAccess::sync([$user->id], $admin);
        $this->actingAs($user)->put(route('admin.donations_module.settings.plan'), ['manual_plan' => 'pro'])->assertForbidden();

        // Po dacie ważności — z powrotem według klucza.
        $this->travel(2)->months();
        $license->forget();
        $this->assertSame('missing', $license->state(refresh: true)['status']);
    }

    public function test_roles_limit_what_each_person_can_do(): void
    {
        $admin = $this->admin();
        $c = $this->campaign();
        $p = \Modules\Donations\Models\Payment::query()->create(['campaign_id' => $c->id, 'gateway' => 'p24', 'amount' => 5000, 'status' => 'completed', 'paid_at' => now(), 'donor_snapshot' => ['email' => 'darczynca@example.com']]);
        $acc = User::factory()->create(['role' => User::ROLE_COORDINATOR]);
        $ed = User::factory()->create(['role' => User::ROLE_PR_EDITOR]);
        $view = User::factory()->create(['role' => User::ROLE_BIP_EDITOR]);
        $this->actingAs($admin)->put(route('admin.donations_module.settings.access'), ['roles' => [$acc->id => 'accounting', $ed->id => 'editor', $view->id => 'viewer']])->assertSessionHas('status');
        ModuleAccess::flush();

        // Księgowość: wpłaty, eksport, PDF, status, środki spoza CMS; bez edycji kampanii, bramek i ustawień.
        $this->actingAs($acc)->get(route('admin.donations_module.payments.index'))->assertOk()->assertSee('darczynca@example.com')->assertSee('Eksport CSV');
        $this->actingAs($acc)->get(route('admin.donations_module.payments.export', ['format' => 'csv']))->assertOk();
        $this->actingAs($acc)->get(route('admin.donations_module.payments.pdf', $p))->assertOk();
        $this->actingAs($acc)->get(route('admin.donations_module.payments.show', $p))->assertSee('Zmień status ręcznie');
        $this->actingAs($acc)->post(route('admin.donations_module.external.store', $c), ['source' => 'offline', 'amount' => '10', 'contributed_on' => now()->toDateString()])->assertRedirect();
        $this->actingAs($acc)->get(route('admin.donations_module.campaigns.edit', $c))->assertOk()->assertSee('Dolicz ręcznie')->assertDontSee('Zapisz kampanię');
        $this->actingAs($acc)->put(route('admin.donations_module.campaigns.update', $c), ['title' => ['pl' => 'X']])->assertForbidden();
        $this->actingAs($acc)->get(route('admin.donations_module.gateways.index'))->assertForbidden();
        $this->actingAs($acc)->get(route('admin.donations_module.settings.edit'))->assertForbidden();
        $this->actingAs($acc)->get(route('admin.donations_module.rachunki.index'))->assertOk();

        // Redakcja: kampanie i teksty, bez wpłat.
        $this->actingAs($ed)->get(route('admin.donations_module.campaigns.edit', $c))->assertOk()->assertSee('Zapisz kampanię')->assertDontSee('Dolicz ręcznie');
        $this->actingAs($ed)->get(route('admin.donations_module.texts.edit'))->assertOk();
        $this->actingAs($ed)->get(route('admin.donations_module.payments.index'))->assertForbidden();
        $this->actingAs($ed)->get(route('admin.donations_module.payments.export', ['format' => 'csv']))->assertForbidden();
        $this->actingAs($ed)->get(route('admin.donations_module.dashboard'))->assertOk()->assertDontSee('darczynca@example.com');

        // Podgląd: pulpit i kampanie bez zmian.
        $this->actingAs($view)->get(route('admin.donations_module.dashboard'))->assertOk()->assertDontSee('darczynca@example.com');
        $this->actingAs($view)->get(route('admin.donations_module.campaigns.index'))->assertOk()->assertDontSee('Nowa kampania');
        $this->actingAs($view)->get(route('admin.donations_module.campaigns.create'))->assertForbidden();
        $this->actingAs($view)->get(route('admin.donations_module.texts.edit'))->assertForbidden();
        $this->actingAs($view)->get(route('admin.donations_module.content.edit', ['campaign:' . $c->id, 'pl']))->assertForbidden();

        $this->assertSame('accounting', ModuleAccess::role($acc));
        $this->assertTrue(ModuleAccess::can($admin, 'gateways.manage'));
    }
}
