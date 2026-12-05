<?php

namespace Tests\Feature;

use App\Http\Middleware\RedirectIfInstalled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallEditionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(RedirectIfInstalled::class);
    }

    public function test_welcome_leads_to_edition_choice(): void
    {
        $this->post(route('install.post'), ['_step' => 'welcome'])->assertRedirect(route('install.index'));

        $this->get(route('install.index'))
            ->assertOk()
            ->assertSee('Którą wersję instalujesz?')
            ->assertSee('Bezpłatna')
            ->assertSee('Płatna');
    }

    public function test_edition_choice_is_stored(): void
    {
        $this->withSession(['install_step' => 'edition'])
            ->post(route('install.post'), ['_step' => 'edition', 'edition' => 'free'])
            ->assertRedirect(route('install.index'))
            ->assertSessionHas('install_edition', 'free')
            ->assertSessionHas('install_step', 'requirements');
    }

    public function test_invalid_edition_is_rejected(): void
    {
        $this->withSession(['install_step' => 'edition'])
            ->post(route('install.post'), ['_step' => 'edition', 'edition' => 'gold'])
            ->assertSessionHasErrors('edition');
    }

    public function test_free_configure_hides_license_and_locks_paid_options(): void
    {
        $this->withSession(['install_step' => 'configure', 'install_edition' => 'free'])
            ->get(route('install.index'))
            ->assertOk()
            ->assertSee('Instalujesz wersję', false)
            ->assertDontSee('name="license_key"', false)
            ->assertSee('W wersji płatnej');
    }

    public function test_pro_configure_shows_license_field(): void
    {
        $this->withSession(['install_step' => 'configure', 'install_edition' => 'pro'])
            ->get(route('install.index'))
            ->assertOk()
            ->assertSee('name="license_key"', false);
    }

    public function test_free_install_rejects_paid_template(): void
    {
        $this->withSession(['install_step' => 'configure', 'install_edition' => 'free'])
            ->post(route('install.post'), [
                '_step' => 'configure',
                'db_type' => 'sqlite',
                'site_template' => 'municipality',
            ])
            ->assertSessionHasErrors('site_template')
            ->assertSessionDoesntHaveErrors('license_key');
    }

    public function test_key_from_env_preselects_paid_and_fills_field(): void
    {
        config(['editions.license_key' => 'WCMS-TEST-KEY']);

        $this->withSession(['install_step' => 'edition'])->get(route('install.index'))
            ->assertSee('value="pro" x-model="edition" class="h-4 w-4 accent-brand" checked', false);

        $this->withSession(['install_step' => 'configure', 'install_edition' => 'pro'])->get(route('install.index'))
            ->assertSee('WCMS-TEST-KEY');
    }

    public function test_feer_only_features_hidden_outside_feer(): void
    {
        config(['app.url' => 'https://klient.pl']);

        $this->withSession(['install_step' => 'edition'])->get(route('install.index'))
            ->assertDontSee('Integracja z SZO')->assertDontSee('Podcasty dla subskrybentów')->assertDontSee('Strategia organizacji');

        $this->withSession(['install_step' => 'configure', 'install_edition' => 'pro'])->get(route('install.index'))
            ->assertDontSee('value="strategy"', false);

        \App\Support\Edition::flush();
        $this->assertFalse(\App\Support\Edition::allows('strategy'));
        $this->assertFalse(\App\Support\Edition::allows('szo'));

        config(['app.url' => 'https://feer.org.pl']);
        \App\Support\Edition::flush();
        $this->assertTrue(\App\Support\Edition::allows('strategy'));
    }
}
