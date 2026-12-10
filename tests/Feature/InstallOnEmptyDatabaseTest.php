<?php

namespace Tests\Feature;

use App\Http\Middleware\RedirectIfInstalled;
use Tests\TestCase;

/** Kreator musi działać przed migracjami — baza testowa jest tu pusta (bez RefreshDatabase). */
class InstallOnEmptyDatabaseTest extends TestCase
{
    public function test_wizard_steps_work_without_tables(): void
    {
        $this->withoutMiddleware(RedirectIfInstalled::class);

        $this->get(route('install.index'))->assertOk()->assertSee('Witamy w SektorCMS');
        $this->post(route('install.post'), ['_step' => 'welcome'])->assertRedirect(route('install.index'));
        $this->get(route('install.index'))->assertOk()->assertSee('Którą wersję instalujesz?');
        $this->post(route('install.post'), ['_step' => 'edition', 'edition' => 'free'])->assertRedirect(route('install.index'));
        $this->get(route('install.index'))->assertOk()->assertSee('Wymagania', false);
    }

    public function test_configure_step_renders_without_tables(): void
    {
        $this->withoutMiddleware(RedirectIfInstalled::class);

        $this->withSession(['install_step' => 'configure', 'install_edition' => 'free'])
            ->get(route('install.index'))->assertOk()->assertSee('W wersji płatnej');
    }

    public function test_home_redirects_to_installer_before_install(): void
    {
        $lock = storage_path('app/installed.lock');
        $backup = file_exists($lock) ? file_get_contents($lock) : null;
        @unlink($lock);

        try {
            $this->get('/')->assertRedirect('/install');
        } finally {
            if ($backup !== null) {
                file_put_contents($lock, $backup);
            }
        }
    }
}
