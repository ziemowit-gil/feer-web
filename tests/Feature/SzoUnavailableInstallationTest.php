<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use App\Services\SzoClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** SZO_AVAILABLE=false: zakładka SZO z komunikatem „Moduł wyłączony na tej instalacji”, integracja nieaktywna. */
class SzoUnavailableInstallationTest extends TestCase
{
    use RefreshDatabase;

    public function test_instalacja_bez_szo(): void
    {
        config(['szo.enabled' => true, 'szo.url' => 'https://szo.example.org', 'szo.token' => 'abc']);
        $this->assertTrue(app(SzoClient::class)->enabled(), 'domyślnie dostępne');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get(route('admin.ustawienia.edit'))->assertOk()->assertDontSee('Moduł wyłączony na tej instalacji');

        config(['szo.available' => false]);
        $this->assertFalse(app(SzoClient::class)->enabled());
        $this->actingAs($admin)->get(route('admin.ustawienia.edit'))->assertOk()
            ->assertSee('Moduł wyłączony na tej instalacji')
            ->assertSee('mailto:cmssupport@feer.org.pl', false)
            ->assertDontSee('Integracja z SZO działa');
    }
}
