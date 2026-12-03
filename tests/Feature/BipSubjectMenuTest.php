<?php

namespace Tests\Feature;

use App\Models\BipDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Bip\Models\BipCategory;
use Modules\Bip\Support\SubjectMenu;
use Tests\TestCase;

/** Wielopoziomowe menu przedmiotowe BIP wg rozporządzenia. */
class BipSubjectMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_tree_follows_regulation_and_assigns_legacy_documents(): void
    {
        $doc = BipDocument::create(['title' => 'Skład zarządu', 'slug' => 'zarzad', 'category' => 'subject_persons', 'content' => '<p>x</p>', 'is_published' => true]);

        SubjectMenu::ensureDefaults();

        foreach (['Status prawny', 'Organizacja', 'Przedmiot działalności i kompetencje', 'Majątek', 'Sposób załatwiania spraw', 'Rejestry i ewidencje', 'Zamówienia publiczne'] as $name) {
            $this->assertTrue(BipCategory::where('name', $name)->whereNull('parent_id')->exists(), $name);
        }
        $persons = BipCategory::where('key', 'subject_persons')->firstOrFail();
        $this->assertSame('Organizacja', $persons->parent->name);
        $this->assertSame($persons->id, $doc->fresh()->bip_category_id);
    }

    public function test_sidebar_shows_nested_menu_and_category_page_lists_subtree(): void
    {
        $doc = BipDocument::create(['title' => 'Skład zarządu', 'slug' => 'zarzad', 'category' => 'subject_persons', 'content' => '<p>x</p>', 'is_published' => true]);
        SubjectMenu::ensureDefaults();

        $this->get('/bip')->assertOk()
            ->assertSee('Menu przedmiotowe')
            ->assertSee('Organy i osoby sprawujące funkcje')
            ->assertSee('class="bm-sub"', false)
            ->assertSee(url('/bip/dzial/organizacja'), false);

        $this->get('/bip/dzial/organizacja')->assertOk()
            ->assertSee('Poddziały')
            ->assertSee('Skład zarządu')
            ->assertSee('aria-current="page"', false);

        $this->get('/bip/dzial/nie-ma-takiego')->assertNotFound();
        // Dokument nadal pod swoim adresem, a w nagłówku nazwa działu.
        $this->get('/bip/zarzad')->assertOk()->assertSee('Organy i osoby sprawujące funkcje');
    }

    public function test_document_form_uses_category_and_sets_legacy_key(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        SubjectMenu::ensureDefaults();
        $procurement = BipCategory::where('key', 'procurement')->firstOrFail();
        $sub = BipCategory::create(['parent_id' => $procurement->id, 'name' => 'Przetargi 2026', 'slug' => 'przetargi-2026']);

        $this->actingAs($admin)->get(route('admin.bip-dokumenty.create'))->assertOk()
            ->assertSee('Dział menu przedmiotowego')->assertSee('— Przetargi 2026');

        $this->post(route('admin.bip-dokumenty.store'), [
            'title' => 'Przetarg na remont', 'bip_category_id' => $sub->id, 'content' => '<p>x</p>', 'is_published' => '1',
        ])->assertRedirect(route('admin.bip-dokumenty.index'));

        $doc = BipDocument::where('title', 'Przetarg na remont')->firstOrFail();
        $this->assertSame($sub->id, $doc->bip_category_id);
        $this->assertSame('procurement', $doc->category);
    }

    public function test_admin_manages_categories_but_cannot_delete_used_one(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get(route('admin.bip-dzialy.index'))->assertOk()->assertSee('Status prawny')->assertSee('Dodaj dział');

        $this->post(route('admin.bip-dzialy.store'), ['name' => 'Ogłoszenia', 'order' => 5])->assertRedirect();
        $cat = BipCategory::where('slug', 'ogloszenia')->firstOrFail();

        BipDocument::create(['title' => 'Ogłoszenie', 'slug' => 'ogl', 'category' => 'other', 'bip_category_id' => $cat->id, 'content' => '<p>x</p>', 'is_published' => true]);
        $this->delete(route('admin.bip-dzialy.destroy', $cat))->assertRedirect();
        $this->assertModelExists($cat);

        $empty = BipCategory::create(['name' => 'Pusty', 'slug' => 'pusty']);
        $this->delete(route('admin.bip-dzialy.destroy', $empty))->assertRedirect(route('admin.bip-dzialy.index'));
        $this->assertModelMissing($empty);
    }

    public function test_bip_editor_cannot_manage_categories(): void
    {
        $editor = User::factory()->create(['role' => User::ROLE_BIP_EDITOR]);
        $this->actingAs($editor)->get(route('admin.bip-dzialy.index'))->assertForbidden();
    }
}
