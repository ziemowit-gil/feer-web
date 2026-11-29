<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Modules\ModuleManager;
use App\Support\TechnicalPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Moduł „Strony techniczne” (modules/TechnicalPages): grupa i ochrona tylko przy aktywnym module, zależności modułów. */
class TechnicalPagesModuleTest extends TestCase
{
    use RefreshDatabase;

    private function technicalPage(): Page
    {
        $page = Page::query()->create(['title' => '[Moduł] Strona techniczna', 'slug' => 'modul-strona-techniczna', 'is_published' => false, 'content' => '<p>x</p>']);
        TechnicalPages::flush();
        TechnicalPages::extend(fn () => ['label' => 'Moduł testowy', 'ids' => [$page->id]]);

        return $page;
    }

    private function admin(): \App\Models\User
    {
        return \App\Models\User::factory()->create(['role' => \App\Models\User::ROLE_ADMIN]);
    }

    protected function tearDown(): void
    {
        TechnicalPages::flush();
        parent::tearDown();
    }

    public function test_module_is_built_in_and_active_with_its_own_views(): void
    {
        $modules = app(ModuleManager::class);
        $this->assertNotNull($modules->get('technical_pages'));
        $this->assertTrue($modules->isActive('technical_pages'));
        $this->assertTrue(view()->exists('technical-pages::tree-group'));

        $page = $this->technicalPage();
        $this->assertSame([$page->id], TechnicalPages::ids());
        $this->actingAs($this->admin())->get(route('admin.podstrony.index'))->assertOk()->assertSee('data-tree-technical', false)->assertSee('Moduł testowy');

        // Ochrona działa: publikacja zablokowana, treść można zmienić.
        $this->actingAs($this->admin())->patch(route('admin.podstrony.widocznosc', $page))->assertSessionHas('error');
        $this->assertFalse((bool) $page->fresh()->is_published);
    }

    public function test_inactive_module_does_nothing(): void
    {
        $page = $this->technicalPage();
        app(ModuleManager::class)->deactivate('technical_pages');

        $this->assertSame([], TechnicalPages::ids());
        $this->assertFalse(TechnicalPages::isTechnical($page));
        $this->actingAs($this->admin())->get(route('admin.podstrony.index'))->assertOk()->assertDontSee('data-tree-technical', false);
        $this->actingAs($this->admin())->get(route('admin.podstrony.index', ['widok' => 'lista']))->assertOk()->assertSee('[Moduł] Strona techniczna')->assertDontSee('grupa=techniczne', false);

        // Bez modułu strona jest zwykłą stroną: można ją opublikować.
        $page->update(['is_published' => true]);
        $this->assertTrue((bool) $page->fresh()->is_published);
    }

    public function test_requirements_are_enforced_when_activating_and_deactivating(): void
    {
        $modules = app(ModuleManager::class);
        $this->assertSame(['technical_pages'], $modules->get('donations_module')->requires);

        // Darowizny aktywne → nie da się wyłączyć „Stron technicznych”.
        $modules->activate('donations_module');
        $this->assertArrayHasKey('donations_module', $modules->activeDependents('technical_pages'));
        $this->artisan('module:deactivate', ['identifier' => 'technical_pages'])->assertFailed();
        $this->assertTrue($modules->isActive('technical_pages'));

        // „Strony techniczne” wyłączone → darowizn nie da się włączyć.
        $modules->deactivate('donations_module');
        $modules->deactivate('technical_pages');
        $this->assertArrayHasKey('technical_pages', $modules->missingRequirements('donations_module'));
        $this->artisan('module:activate', ['identifier' => 'donations_module'])->assertFailed();
        $this->assertFalse($modules->isActive('donations_module'));
    }
}
