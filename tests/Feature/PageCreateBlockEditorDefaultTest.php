<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Edytor blokowy domyślny także przy dodawaniu strony: formularz bez pola treści, a po zapisie strona z treścią
 * otwiera się w edytorze blokowym. ?klasyczny=1 i wybór „Klasyczny” w profilu zostawiają dawny formularz.
 */
class PageCreateBlockEditorDefaultTest extends TestCase
{
    use RefreshDatabase;

    public function test_nowa_strona_otwiera_sie_w_edytorze_blokowym(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'default_editor' => null]);

        $this->actingAs($admin)->get(route('admin.podstrony.create', ['pelny' => 1]))->assertOk()
            ->assertSee('data-block-first', false)
            ->assertSee('name="block_first"', false)
            ->assertSee('Treść dodasz w edytorze blokowym.');

        $response = $this->post(route('admin.podstrony.store'), ['title' => 'Nowa strona', 'type' => 'standard', 'parent_id' => '', 'block_first' => '1']);
        $page = Page::query()->where('title', 'Nowa strona')->firstOrFail();
        $response->assertRedirect(route('admin.podstrony.bloki.edit', $page));
    }

    public function test_krotki_kreator_nowej_strony(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'default_editor' => null]);
        $parent = Page::create(['title' => 'Fundacja', 'slug' => 'fundacja', 'type' => 'standard', 'is_published' => true]);
        Page::create(['title' => 'Zespół', 'slug' => 'zespol', 'type' => 'standard', 'is_published' => true, 'parent_id' => $parent->id]);

        $html = $this->actingAs($admin)->get(route('admin.podstrony.create', ['parent_id' => $parent->id]))->assertOk()->getContent();
        // Tylko to, co potrzebne na start: tytuł, adres, typ, strona nadrzędna (ze ścieżką), menu, układ startowy, publikacja.
        $this->assertStringContainsString('data-page-quick-create', $html);
        $this->assertStringContainsString('name="block_first" value="1"', $html);
        $this->assertStringContainsString('data-start-layout', $html);
        $this->assertStringContainsString('Fundacja › Zespół', $html);
        $this->assertMatchesRegularExpression('/<option value="'.$parent->id.'" selected>Fundacja<\/option>/', $html);
        $this->assertStringContainsString('name="publish" value="draft" checked', $html);
        $this->assertStringContainsString('pelny=1', $html);
        $this->assertStringNotContainsString('content_image_file', $html);
        $this->assertStringNotContainsString('value="redirect"', $html, 'typy bez treści tylko w pełnym formularzu');
        // Typ wybiera się w oknie z kartami (grupy, wyszukiwarka), a nie z długiej listy rozwijanej.
        $this->assertStringContainsString('data-quick-type-picker', $html);
        $this->assertStringContainsString('id="type-picker-title"', $html);
        $this->assertMatchesRegularExpression('~<select id="type" name="type" class="sr-only" tabindex="-1" aria-hidden="true">~', $html);
        $this->assertStringContainsString("pick('intro')", $html);

        // Szkic → bez publikacji i od razu edytor blokowy; „Opublikuj od razu” → opublikowana.
        $this->post(route('admin.podstrony.store'), ['title' => 'Szkic z kreatora', 'type' => 'standard', 'parent_id' => $parent->id, 'show_in_menu' => '1', 'block_first' => '1', 'publish' => 'draft'])
            ->assertRedirect(route('admin.podstrony.bloki.edit', Page::where('title', 'Szkic z kreatora')->firstOrFail()));
        $draft = Page::where('title', 'Szkic z kreatora')->first();
        $this->assertFalse((bool) $draft->is_published);
        $this->assertSame($parent->id, $draft->parent_id);
        $this->assertTrue((bool) $draft->show_in_menu);

        $this->post(route('admin.podstrony.store'), ['title' => 'Od razu', 'type' => 'standard', 'parent_id' => '', 'block_first' => '1', 'publish' => 'now']);
        $this->assertTrue((bool) Page::where('title', 'Od razu')->first()->is_published);

        // Typ podany w adresie (np. Kontakt) otwiera pełny formularz.
        $this->get(route('admin.podstrony.create', ['type' => 'contact']))->assertOk()->assertDontSee('data-page-quick-create', false);
    }

    public function test_formularz_klasyczny_na_zyczenie_i_z_profilu(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'default_editor' => null]);

        $this->actingAs($admin)->get(route('admin.podstrony.create', ['klasyczny' => 1]))->assertOk()
            ->assertDontSee('data-block-first', false);

        $classic = User::factory()->create(['role' => User::ROLE_ADMIN, 'default_editor' => User::EDITOR_CLASSIC]);
        $this->actingAs($classic)->get(route('admin.podstrony.create'))->assertOk()->assertDontSee('data-block-first', false);
        $this->post(route('admin.podstrony.store'), ['title' => 'Z formularza', 'type' => 'standard', 'parent_id' => ''])
            ->assertRedirect(route('admin.podstrony.index'));
    }

    public function test_typy_bez_swobodnej_tresci_wracaja_do_listy(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'default_editor' => null]);

        $this->actingAs($admin)->post(route('admin.podstrony.store'), ['title' => 'Kontakt', 'type' => 'contact', 'parent_id' => '', 'block_first' => '1'])
            ->assertRedirect(route('admin.podstrony.index'));
    }
}
