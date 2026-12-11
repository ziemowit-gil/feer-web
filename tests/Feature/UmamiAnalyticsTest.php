<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UmamiAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private const ID = '9dd7114f-4e3b-4d52-859d-5d6504e9016b';

    protected function setUp(): void
    {
        parent::setUp();
        $this->forgetSettings();
        Page::create(['title' => 'Start', 'slug' => 'start', 'type' => 'standard', 'is_published' => true]);
    }

    private function forgetSettings(): void
    {
        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();
    }

    private function payload(array $extra = []): array
    {
        return $extra + [
            'site_name' => 'FEER', 'brand_color' => '#1E6DFF', 'header_layout' => 'classic', 'site_template' => 'feer',
            'content_editor' => 'tinymce', 'mail_transport' => 'default',
            'contact_address' => 'ul. Testowa 1', 'contact_city' => '00-001 Warszawa', 'contact_email' => 'kontakt@example.pl',
        ];
    }

    public function test_bez_konfiguracji_nie_ma_skryptu(): void
    {
        $this->get('/start')->assertOk()->assertDontSee('data-website-id', false);
    }

    public function test_skrypt_laduje_sie_bez_zgody_na_cookies(): void
    {
        SiteSetting::current()->update(['umami_script_url' => 'https://statystyki.feer.org.pl/fe.js', 'umami_website_id' => strtoupper(self::ID)]);

        $this->get('/start')->assertOk()
            ->assertSee('<script defer src="https://statystyki.feer.org.pl/fe.js" data-website-id="'.self::ID.'" data-do-not-track="true"></script>', false)
            ->assertDontSee('var MATOMO', false);
    }

    public function test_oba_pola_sa_wymagane(): void
    {
        $settings = SiteSetting::current();
        $settings->update(['umami_script_url' => 'https://statystyki.feer.org.pl/fe.js', 'umami_website_id' => null]);

        $this->assertNull($settings->fresh()->umamiConfig());
    }

    public function test_panel_zapisuje_i_waliduje_pola(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->put(route('admin.ustawienia.update'), $this->payload(['umami_script_url' => 'http://x.pl/fe.js', 'umami_website_id' => 'abc']))
            ->assertSessionHasErrors(['umami_script_url', 'umami_website_id']);

        $this->actingAs($admin)->put(route('admin.ustawienia.update'), $this->payload(['umami_script_url' => 'https://statystyki.feer.org.pl/fe.js', 'umami_website_id' => self::ID]))
            ->assertSessionHasNoErrors();

        $this->forgetSettings();
        $this->assertSame(self::ID, SiteSetting::current()->umami_website_id);
        $this->actingAs($admin)->get(route('admin.ustawienia.edit'))->assertOk()->assertSee('umami_script_url', false);
    }

    public function test_zapis_nie_pada_przed_migracja(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        Schema::table('site_settings', fn (Blueprint $table) => $table->dropColumn(['umami_script_url', 'umami_website_id']));
        $this->forgetSettings();

        $this->actingAs($admin)->put(route('admin.ustawienia.update'), $this->payload(['umami_script_url' => 'https://statystyki.feer.org.pl/fe.js', 'umami_website_id' => self::ID]))
            ->assertSessionHasNoErrors();
    }
}
