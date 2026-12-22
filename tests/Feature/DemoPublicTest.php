<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoPublicTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['email' => 'redaktor@demo.feer.org.pl', 'role' => $role]);
    }

    public function test_poza_demem_wejscia_nie_ma_a_zapis_dziala(): void
    {
        $this->user(User::ROLE_CONTENT_EDITOR);

        $this->get('/demo-panel')->assertNotFound();
        $this->assertGuest();
        $this->post('/login', [])->assertSessionHasErrors('email');
    }

    public function test_demo_wpuszcza_redaktora_i_odrzuca_kazdy_zapis(): void
    {
        config(['demo.enabled' => true, 'app.preview_bar' => 'Demo SektorCMS']);
        $this->get('/')->assertOk()->assertSee('Demo SektorCMS')->assertDontSee('strona w przygotowaniu');
        $user = $this->user(User::ROLE_CONTENT_EDITOR);

        $this->get('/demo-panel')->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->get('/admin/newsy')->assertOk();
        $this->get('/admin/ustawienia')->assertForbidden();

        $this->post('/admin/newsy', ['title' => 'Test'])->assertForbidden()->assertSee('W demo nic się nie zapisuje');
        $this->postJson('/admin/newsy', ['title' => 'Test'])->assertForbidden()->assertJsonPath('ok', false);
        $this->post('/login', [])->assertForbidden();
        $this->postJson('/mcp/feer', [])->assertForbidden();
        $this->assertSame(0, News::withoutGlobalScopes()->count());
    }

    public function test_demo_nigdy_nie_wpuszcza_administratora(): void
    {
        config(['demo.enabled' => true]);
        $this->user(User::ROLE_ADMIN);

        $this->get('/demo-panel')->assertNotFound();
        $this->assertGuest();
    }
}
