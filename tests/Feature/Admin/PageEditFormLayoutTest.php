<?php

namespace Tests\Feature\Admin;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageEditFormLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_formularz_edycji_strony_ma_naglowek_ze_statusem_typem_i_przycisk_zapisu(): void
    {
        $page = Page::create(['title' => 'Strona testowa', 'slug' => 'strona-testowa', 'type' => 'links_hub', 'is_published' => true]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.podstrony.edit', $page))
            ->assertOk()
            ->assertSee('Edycja strony')
            ->assertSee('Opublikowana')
            ->assertSee('Strona z kafelkami — metro')
            ->assertSee('form="page-edit-form"', false)
            ->assertSee('id="page-edit-form"', false);
    }

    public function test_typ_szablon_i_styl_nawigacji_wybiera_sie_w_oknie_dialogowym(): void
    {
        $page = Page::create(['title' => 'Strona', 'slug' => 'strona-picker', 'type' => 'standard', 'is_published' => true]);

        $html = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.podstrony.edit', $page))->assertOk()->getContent();

        foreach (['type-picker', 'template-picker', 'nav-style-picker'] as $id) {
            $this->assertStringContainsString($id, $html);
        }
        $this->assertStringContainsString('aria-modal="true"', $html);
        $this->assertStringContainsString('data-page-type-select', $html); // natywny select zostaje nośnikiem wartości
        $this->assertStringContainsString('name="side_nav_style"', $html);
    }

    public function test_zakladka_plikow_ma_strefe_upuszczania(): void
    {
        $page = Page::create(['title' => 'Strona', 'slug' => 'strona-pliki', 'type' => 'standard', 'is_published' => true]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.podstrony.edit', $page))->assertOk()
            ->assertSee('Kliknij, aby wybrać plik, albo przeciągnij go tutaj');
    }

    public function test_edytor_kafelkow_ma_podglad_paleta_i_segmenty(): void
    {
        $page = Page::create(['title' => 'Siatka', 'slug' => 'siatka-test', 'type' => 'tiles_grid', 'is_published' => true,
            'tiles' => [['label' => 'Panel kursanta', 'url' => '/panel', 'icon' => 'bi-person', 'color' => '#1e6dff', 'cols' => 2, 'strip' => false, 'is_negative' => true]]]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.podstrony.edit', $page))->assertOk()
            ->assertSee('Podgląd kafelka')
            ->assertSee('Kolory z brandbooka')
            ->assertSee('tiles[0][label]', false)
            ->assertSee('tiles[__INDEX__][label]', false)
            ->assertSee('Negatyw');
    }

    /**
     * Regresja: nadmiarowy </div> w formularzu zamykał przeglądarce <form> przed sekcjami „Publikacja" i „SEO", więc ich pola
     * nie trafiały do zapisu. Sprawdzamy, że znaczniki wewnątrz formularza zamykają się parami (div z div, form z form)
     * i że zwijane sekcje oraz panel publikacji leżą wewnątrz formularza.
     */
    public function test_znaczniki_wewnatrz_formularza_edycji_zamykaja_sie_parami(): void
    {
        $page = Page::create(['title' => 'Strona', 'slug' => 'strona-dom', 'type' => 'standard', 'is_published' => true]);

        $html = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.podstrony.edit', $page))->assertOk()->getContent();

        $start = strpos($html, 'id="page-edit-form"');
        $this->assertNotFalse($start);
        $html = substr($html, $start);

        $void = ['input', 'img', 'br', 'hr', 'meta', 'link', 'source', 'col', 'area', 'base', 'embed', 'param', 'track', 'wbr', 'path', 'circle', 'rect'];
        $stack = ['form'];
        $attrStack = ['form'];
        $pos = 0;
        $panelsSeen = [];
        while (preg_match('/<!--.*?-->|<(\/?)([a-zA-Z][a-zA-Z0-9-]*)((?:"[^"]*"|\'[^\']*\'|[^\'">])*)>/s', $html, $m, PREG_OFFSET_CAPTURE, $pos)) {
            $pos = $m[0][1] + strlen($m[0][0]);
            if (str_starts_with($m[0][0], '<!--')) {
                continue;
            }
            [$closing, $tag, $attrs] = [$m[1][0] === '/', strtolower($m[2][0]), $m[3][0]];
            if (! $closing && in_array($tag, ['script', 'style'], true)) {
                $pos = strpos($html, '</'.$tag, $pos) + strlen($tag) + 3;
                continue;
            }
            if (! $closing && preg_match('/name="(is_published|meta_description|parent_id)"/', $attrs, $fm)) {
                $panelsSeen[] = 'pole:'.$fm[1];
            }
            if (in_array($tag, $void, true) || str_ends_with(trim($attrs), '/')) {
                continue;
            }
            if (! $closing) {
                $stack[] = $tag;
                $attrStack[] = substr($attrs, 0, 90);
                if (preg_match('/data-pe-section="([a-z]+)"/', $attrs, $pm)) {
                    $panelsSeen[] = $pm[1];
                }

                continue;
            }
            $top = array_pop($stack);
            $topAttrs = array_pop($attrStack);
            if ($top !== $tag) {
                $this->fail("Niezgodne zamknięcie: </{$tag}> zamyka <{$top} {$topAttrs}> (panele przed błędem: ".implode(',', $panelsSeen).')');
            }
            if ($stack === []) {
                break; // zamknięto </form>
            }
        }

        foreach (['typ', 'seo', 'dostep', 'pole:is_published', 'pole:meta_description', 'pole:parent_id'] as $expected) {
            $this->assertContains($expected, $panelsSeen, "„{$expected}” musi być wewnątrz formularza edycji.");
        }
    }

    /** Kolejność formularza: podstawy z typem strony → treść → pola typu → układ i nawigacja → SEO → dostęp. */
    public function test_formularz_ma_logiczna_kolejnosc_sekcji(): void
    {
        $page = Page::create(['title' => 'Spotkanie', 'slug' => 'spotkanie', 'type' => 'event', 'is_published' => true]);

        $html = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.podstrony.edit', [$page, 'klasyczny' => 1]))->assertOk()->getContent();

        $order = array_map(fn (string $needle) => strpos($html, $needle), [
            'tytuł' => 'id="title"',
            'typ strony' => 'data-page-type-select',
            'treść' => 'data-content-field',
            'pola typu' => 'data-pe-type-fields',
            'pola wydarzenia' => 'data-event-fields',
            'układ i nawigacja' => 'data-pe-section="typ"',
            'szablon' => 'id="page_template"',
            'kafelki' => 'data-tiles-fields',
            'seo' => 'data-pe-section="seo"',
            'dostęp' => 'data-pe-section="dostep"',
        ]);
        $this->assertNotContains(false, $order, 'brakuje sekcji formularza');
        $sorted = $order;
        sort($sorted);
        $this->assertSame(array_values($order), $sorted, 'sekcje formularza są w innej kolejności: '.json_encode($order));

        $this->assertStringContainsString('Układ strony i nawigacja', $html);
        $this->assertStringContainsString('Pola typu strony', $html);
    }

    /** Edytor właściwości strony ma zakładki (jak w TYPO3): każdy blok formularza należy do jednej z nich. */
    public function test_edytor_wlasciwosci_ma_zakladki(): void
    {
        $page = Page::create(['title' => 'Strona', 'slug' => 'strona-zakladki', 'type' => 'standard', 'is_published' => true]);

        $html = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.podstrony.edit', [$page, 'klasyczny' => 1]))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('~<nav class="pe-tabs" aria-label="Zakładki właściwości strony" data-pe-tabs hidden>~', $html);
        foreach (['ogolne' => 'Ogólne', 'tresc' => 'Treść i pola typu', 'wyglad' => 'Wygląd', 'seo' => 'SEO', 'dostep' => 'Dostęp', 'publikacja' => 'Publikacja', 'pliki' => 'Pliki i wersje'] as $key => $label) {
            $this->assertMatchesRegularExpression('~<button type="button" class="pe-tab" data-pe-tab-btn="'.$key.'" aria-pressed="false">\s*<i[^>]*></i>\s*'.preg_quote($label, '~').'\s*</button>~', $html);
            $this->assertStringContainsString('data-pe-tab="'.$key.'"', $html, "zakładka {$key} nie ma żadnego bloku");
        }
        // Bloki trafiają do właściwych zakładek.
        $this->assertMatchesRegularExpression('~data-pe-tab="ogolne">\s*<div class="grid gap-5 sm:grid-cols-2">\s*<div data-pe-lock="title">\s*<label for="title"~', $html);
        $this->assertMatchesRegularExpression('~data-pe-tab="tresc" data-pe-autohide data-pe-type-fields~', $html);
        $this->assertMatchesRegularExpression('~data-pe-tab="wyglad" data-pe-section="typ"~', $html);
        $this->assertMatchesRegularExpression('~data-pe-tab="seo" data-pe-lock="seo" data-pe-section="seo"~', $html);
        $this->assertMatchesRegularExpression('~data-pe-tab="dostep" data-pe-section="dostep"~', $html);
        $this->assertMatchesRegularExpression('~data-pe-tab="publikacja" data-pe-toggles~', $html);
        $this->assertMatchesRegularExpression('~data-pe-tab="ogolne" data-pe-lock="placement" data-pe-toggles aria-labelledby="grp-miejsce"~', $html);
        $this->assertMatchesRegularExpression('~data-pe-tab="pliki" data-pe-after-form~', $html);

        // Nowa strona (pełny formularz) nie ma zakładki plików.
        $new = $this->get(route('admin.podstrony.create', ['pelny' => 1, 'klasyczny' => 1]))->assertOk()->getContent();
        $this->assertStringContainsString('data-pe-tab-btn="publikacja"', $new);
        $this->assertStringNotContainsString('data-pe-tab-btn="pliki"', $new);
    }

    public function test_zakladka_seo_ma_podglad_wyszukiwarki_i_ocene_dlugosci(): void
    {
        $page = Page::create(['title' => 'Szkolenia dla NGO', 'slug' => 'szkolenia-ngo', 'type' => 'standard', 'is_published' => true, 'meta_title' => 'Własny tytuł SEO']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.podstrony.edit', $page))->assertOk()
            ->assertSee('Tak może wyglądać w wyszukiwarce')
            ->assertSee('Własny tytuł SEO')
            ->assertSee('Dobra długość')
            ->assertSee('name="meta_description"', false);
    }
}
