<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\BlockPatterns;
use App\Support\BlockRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Wzorce edytora blokowego (App\Support\BlockPatterns): gotowe układy bloków w grupach w zakładce „Wzorce”.
 * Każdy wzorzec przechodzi normalizację bez strat i renderuje się z poprawną strukturą nagłówków.
 */
class BlockPatternsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();
    }

    public function test_wzorce_maja_unikalne_klucze_i_znane_kategorie(): void
    {
        $patterns = BlockPatterns::all();
        $keys = array_column($patterns, 'key');

        $this->assertGreaterThanOrEqual(25, count($patterns));
        $this->assertSame($keys, array_unique($keys));
        foreach ($patterns as $p) {
            $this->assertArrayHasKey($p['cat'], BlockPatterns::CATEGORIES, $p['key']);
            $this->assertNotSame('', trim($p['title']), $p['key']);
            $this->assertNotSame('', trim($p['desc']), $p['key']);
        }
        foreach (['kafelki-uslug', 'zespol', 'kontakt-biuro', 'pytania-i-kontakt', 'wydarzenie', 'material-w-wersjach', 'sekcja-z-przyciskami', 'zmiana-w-szkoleniach', 'liczby-i-efekty', 'nabor-do-projektu', 'program-wydarzenia', 'wydarzenie-online', 'oferta-pracy', 'wolontariat'] as $key) {
            $this->assertContains($key, $keys);
        }
    }

    public function test_bloki_wzorcow_przechodza_normalizacje_bez_strat(): void
    {
        foreach (BlockPatterns::all() as $p) {
            $normalized = BlockRenderer::normalize($p['blocks']);
            $this->assertSame($this->types($p['blocks']), $this->types($normalized), $p['key']);

            // Elementy list (karty, osoby, pytania, piktogramy) nie znikają przy zapisie.
            foreach ($p['blocks'] as $i => $b) {
                if (isset($b['attrs']['items'])) {
                    $this->assertCount(count($b['attrs']['items']), $normalized[$i]['attrs']['items'], $p['key'].': '.$b['type']);
                }
            }
        }
    }

    public function test_wzorce_renderuja_sie_z_poprawna_struktura_naglowkow(): void
    {
        foreach (BlockPatterns::all() as $p) {
            $html = BlockRenderer::render($p['blocks']);
            $this->assertNotSame('', trim($html), $p['key']);
            $this->assertStringNotContainsString('<h1', $html, $p['key']);

            preg_match_all('/<h([1-6])\b/', $html, $m);
            $levels = array_map('intval', $m[1]);
            if (! $levels) {
                continue; // wzorzec bez nagłówków (np. sama ramka partnera)
            }
            $this->assertSame(2, $levels[0], $p['key'].': pierwszy nagłówek to H2');
            foreach (array_slice($levels, 1) as $n => $level) {
                $this->assertLessThanOrEqual($levels[$n] + 1, $level, $p['key'].': przeskok poziomu nagłówka');
            }
        }
    }

    public function test_strona_kontaktowa_z_zespolem_ma_dane_formularz_i_osoby(): void
    {
        // Bez formularza „kontakt” w kreatorze: przycisk z adresem e-mail zamiast pustego bloku formularza.
        \App\Support\Blocks\Types\FormEmbedBlock::flushOptions();
        $blocks = BlockPatterns::find('kontakt-z-zespolem')['blocks'];
        $this->assertNotContains('formembed', array_column($blocks, 'type'));
        $this->assertSame([], \App\Support\Blocks\BlockTypeRegistry::validate(BlockRenderer::normalize($blocks)));

        $html = BlockRenderer::render($blocks);
        $this->assertStringContainsString('Dane kontaktowe', $html);
        $this->assertStringContainsString('href="tel:+48000000000"', $html);
        $this->assertStringContainsString('Szczegółowy kontakt', $html);
        $this->assertSame(6, substr_count($html, 'class="content-person"'));
        $this->assertStringContainsString('<a href="tel:+48000000001">+48 000 000 001</a>', $html);
        $this->assertStringContainsString('href="mailto:imie.nazwisko@feer.org.pl"', $html);

        // Z formularzem kontaktowym w kreatorze wzorzec osadza go blokiem „Formularz”.
        \App\Models\FormDefinition::create(\App\Support\ContactForm::defaults());
        \App\Support\Blocks\Types\FormEmbedBlock::flushOptions();
        $blocks = BlockPatterns::find('kontakt-z-zespolem')['blocks'];
        $form = collect($blocks)->firstWhere('type', 'formembed');
        $this->assertSame('kontakt', $form['attrs']['form'] ?? null);
        $this->assertSame([], \App\Support\Blocks\BlockTypeRegistry::validate(BlockRenderer::normalize($blocks)));
        \App\Support\Blocks\Types\FormEmbedBlock::flushOptions();
    }

    public function test_ramka_partnera_centrum_obywatelskie_ma_wpisany_kontakt(): void
    {
        $html = BlockRenderer::render(BlockPatterns::find('partner-centrum-obywatelskie')['blocks']);

        $this->assertStringContainsString('partner-event-box', $html);
        $this->assertStringContainsString('Centrum Obywatelskim – Reymonta 20', $html);
        $this->assertStringContainsString('href="mailto:centrum@krafos.pl"', $html);
        $this->assertStringContainsString('href="tel:+48669528381"', $html);
        $this->assertStringContainsString('Nie jesteśmy organizatorem tego wydarzenia.', $html);
    }

    public function test_edytor_dostaje_wzorce_i_wstawia_je_w_grupach(): void
    {
        $page = Page::create(['title' => 'Strona', 'slug' => 'strona', 'content' => '<p>Treść</p>', 'is_published' => true]);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->get(route('admin.podstrony.bloki.edit', $page))
            ->assertOk()
            ->assertSee('"patterns":{"categories":', false)
            ->assertSee('"key":"kafelki-uslug"', false)
            ->assertSee('"kontakt":"Kontakt i zesp', false);

        $js = file_get_contents(resource_path('js/block-editor.js'));
        $this->assertStringContainsString('(config.patterns || {}).items', $js);
        $this->assertStringContainsString('const patternBlock = (spec) => block(spec.type', $js);
        // Zakładka „Wzorce” pokazuje grupy z nagłówkami, jak lista bloków.
        $this->assertStringContainsString("const catOf = (p) => (PATTERN_CATS[p.cat] ? p.cat : 'wstawki');", $js);
        $this->assertStringContainsString('Brak wzorców pasujących do wyszukiwania.', $js);
    }

    /** @return list<string> typy bloków w kolejności, z zagnieżdżeniem */
    private function types(array $blocks): array
    {
        $out = [];
        foreach ($blocks as $b) {
            $out[] = $b['type'];
            foreach ($this->types($b['inner'] ?? []) as $t) {
                $out[] = '  '.$t;
            }
        }

        return $out;
    }
}
