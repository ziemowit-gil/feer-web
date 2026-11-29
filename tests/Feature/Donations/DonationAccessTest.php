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
        $this->actingAs($admin)->put(route('admin.donations_module.settings.access'), ['users' => [$coordinator->id, $bip->id]])->assertSessionHas('status');
        ModuleAccess::flush();

        $this->actingAs($coordinator)->get(route('admin.donations_module.dashboard'))->assertOk();
        $this->actingAs($bip)->get(route('admin.donations_module.payments.index'))->assertOk();
        // Osoba z dostępem nie nadaje go dalej i nie widzi listy dostępu.
        $this->actingAs($coordinator)->get(route('admin.donations_module.settings.edit'))->assertOk()->assertDontSee('Dostęp użytkowników');
        $this->actingAs($coordinator)->put(route('admin.donations_module.settings.access'), ['users' => []])->assertForbidden();

        // Odebranie dostępu.
        $this->actingAs($admin)->put(route('admin.donations_module.settings.access'), ['users' => [$bip->id]]);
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
}
