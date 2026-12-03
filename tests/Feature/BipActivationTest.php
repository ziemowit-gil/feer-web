<?php

namespace Tests\Feature;

use App\Models\BipDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Bip\Support\BipActivation;
use Tests\TestCase;

/** „Uruchom BIP podmiotu” w panelu usługi weCMS: bez zaznaczenia BIP pokazuje „Moduł BIP nieaktywny”. */
class BipActivationTest extends TestCase
{
    use RefreshDatabase;

    private string $statePath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->statePath = sys_get_temp_dir().'/bip-hub-'.uniqid().'.json';
        config(['bip-module.hub_state_path' => $this->statePath]);
        BipActivation::flush();
        BipDocument::create(['title' => 'Statut', 'slug' => 'statut', 'category' => 'subject_status', 'content' => '<p>x</p>', 'is_published' => true]);
    }

    protected function tearDown(): void
    {
        @unlink($this->statePath);
        BipActivation::flush();
        parent::tearDown();
    }

    private function hub(?bool $bip): void
    {
        $snapshot = ['site' => ['domain' => 'example.test']];
        if ($bip !== null) {
            $snapshot['features'] = ['bip' => $bip];
        }
        file_put_contents($this->statePath, json_encode(['token' => 'enc', 'snapshot' => $snapshot]));
        BipActivation::flush();
    }

    public function test_installation_without_hub_keeps_bip(): void
    {
        $this->get('/bip')->assertOk()->assertDontSee('Moduł BIP nieaktywny');
        $this->get('/bip/statut')->assertOk()->assertSee('Statut');
    }

    public function test_connected_site_without_checkbox_shows_inactive(): void
    {
        $this->hub(false);

        $this->get('/bip')->assertStatus(503)->assertSee('Moduł BIP nieaktywny');
        $this->get('/bip/statut')->assertStatus(503)->assertSee('Moduł BIP nieaktywny')->assertDontSee('<p>x</p>', false);
        $this->get('/bip/rejestr-zmian')->assertStatus(503);
    }

    public function test_old_snapshot_without_features_is_inactive(): void
    {
        $this->hub(null);

        $this->get('/bip')->assertStatus(503)->assertSee('Moduł BIP nieaktywny');
    }

    public function test_checked_in_panel_runs_bip(): void
    {
        $this->hub(true);

        $this->get('/bip')->assertOk()->assertDontSee('Moduł BIP nieaktywny');
        $this->get('/bip/statut')->assertOk()->assertSee('Statut');
    }

    public function test_hub_mode_requires_activation_even_without_connection(): void
    {
        config(['bip-module.activation' => 'hub']);
        BipActivation::flush();

        $this->get('/bip')->assertStatus(503)->assertSee('Moduł BIP nieaktywny');
    }

    public function test_admin_bip_shows_inactive_with_instructions(): void
    {
        $this->hub(false);
        $admin = \App\Models\User::factory()->create(['role' => \App\Models\User::ROLE_ADMIN]);

        $this->actingAs($admin)->get(route('admin.bip-dokumenty.index'))
            ->assertStatus(503)->assertSee('Uruchom BIP podmiotu');
    }
}
