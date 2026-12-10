<?php

namespace Tests\Feature;

use App\Models\FormDefinition;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\TileSet;
use App\Models\User;
use App\Support\BlockRenderer;
use App\Support\Blocks\BlockTypeRegistry;
use App\Support\Blocks\Types\FormEmbedBlock;
use App\Support\Blocks\Types\TileSetBlock;
use App\Support\ShortcodeParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Moduły klasycznego edytora przepisane na bloki strukturalne (CTA, akordeon, cennik, kafelki, formularz, listy). */
class BlockModuleTypesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();
        FormEmbedBlock::flushOptions();
        TileSetBlock::flushOptions();
    }

    public function test_wszystkie_moduly_sa_w_rejestrze_w_kategorii_modulow(): void
    {
        foreach (['infobox', 'ctabuttons', 'accordionbox', 'pricelist', 'tilesinline', 'tilesetpick', 'formembed', 'gdprlist', 'recruitmentlist', 'tenderlist'] as $key) {
            $type = BlockTypeRegistry::get($key);
            $this->assertNotNull($type, $key);
            $this->assertSame($key === 'infobox' ? 'design' : 'modules', $type->toEditor()['cat'], $key);
        }
    }

    public function test_przyciski_cta_jak_z_kreatora(): void
    {
        $html = BlockRenderer::render([['type' => 'ctabuttons', 'attrs' => [
            'name' => 'Zapisy', 'align' => 'center',
            'buttons' => [
                ['label' => 'Zapisz się', 'url' => '/zapisy', 'filled' => true, 'new_tab' => false],
                ['label' => 'Regulamin', 'url' => 'https://feer.org.pl/r.pdf', 'filled' => false, 'new_tab' => true],
                ['label' => 'Zły', 'url' => 'javascript:alert(1)'],
            ],
        ]]]);

        $this->assertSame('', $html, 'Blok z błędnym adresem nie trafia na stronę.');

        $html = BlockRenderer::render([['type' => 'ctabuttons', 'attrs' => [
            'name' => 'Zapisy', 'align' => 'center',
            'buttons' => [
                ['label' => 'Zapisz się', 'url' => '/zapisy', 'filled' => true],
                ['label' => 'Regulamin', 'url' => 'https://feer.org.pl/r.pdf', 'filled' => false, 'new_tab' => true],
            ],
        ]]]);

        $this->assertStringContainsString('role="group" aria-label="Zapisy"', $html);
        $this->assertStringContainsString('justify-center', $html);
        $this->assertStringContainsString('href="/zapisy"', $html);
        $this->assertStringContainsString('(otwiera się w nowej karcie)', $html);
    }

    public function test_ramka_informacyjna_jak_z_kreatora(): void
    {
        $html = BlockRenderer::render([['type' => 'infobox', 'attrs' => [
            'title' => 'Ważny termin', 'text' => "Zgłoszenia do 15 stycznia.\nPóźniej <b>nie</b>.",
            'variant' => 'gold', 'icon' => 'warning', 'negative' => true,
        ]]]);

        $this->assertStringContainsString('class="cx-frame cx-gold is-neg not-prose" role="note"', $html);
        $this->assertStringContainsString('fa-triangle-exclamation', $html);
        $this->assertStringContainsString('<p class="cx-title">Ważny termin</p>', $html);
        $this->assertStringContainsString('Później nie.', $html);
        $this->assertStringNotContainsString('<b>', $html);

        $fallback = BlockRenderer::render([['type' => 'infobox', 'attrs' => ['text' => 'Uwaga', 'variant' => 'fiolet', 'icon' => 'zla']]]);
        $this->assertStringContainsString('cx-frame cx-blue', $fallback);
        $this->assertStringContainsString('fa-exclamation', $fallback);
        $this->assertSame('', BlockRenderer::render([['type' => 'infobox', 'attrs' => ['title' => 'Bez treści']]]));
    }

    public function test_akordeon_i_cennik(): void
    {
        $acc = BlockRenderer::render([['type' => 'accordionbox', 'attrs' => [
            'title' => 'Warunki', 'first_open' => true, 'exclusive' => true,
            'items' => [['q' => 'Kto?', 'a' => "Każdy\nchętny"], ['q' => 'Kiedy?', 'a' => 'Jutro']],
        ]]]);
        $this->assertStringContainsString('<h2 class="mb-3 text-2xl font-bold text-ink">Warunki</h2>', $acc);
        $this->assertSame(2, substr_count($acc, '<details'));
        $this->assertMatchesRegularExpression('/<details class="group"\s+name="acc-\d+"\s+open/', $acc);

        $price = BlockRenderer::render([['type' => 'pricelist', 'attrs' => [
            'title' => 'Opłaty',
            'rows' => [
                ['item' => 'Szkolenie', 'note' => '1 dzień', 'price' => '150 zł', 'group' => 'Szkolenia'],
                ['item' => 'Konsultacja', 'price' => '80 zł', 'group' => 'Doradztwo'],
            ],
        ]]]);
        $this->assertStringContainsString('Opłaty</h2>', $price);
        $this->assertStringContainsString('<h3 class="pr-sub">Szkolenia</h3>', $price);
        $this->assertStringContainsString('<td class="pr-amount">80 zł</td>', $price);
    }

    public function test_kafelki_wpisane_w_edytorze(): void
    {
        $html = BlockRenderer::render([['type' => 'tilesinline', 'attrs' => [
            'label' => 'Na skróty',
            'tiles' => [
                ['label' => 'Kalendarz', 'url' => '/kalendarz', 'icon' => 'fa-calendar', 'description' => 'Wydarzenia'],
                ['label' => 'Kontakt', 'url' => '/kontakt', 'icon' => '"><script>'],
            ],
        ]]]);

        $this->assertStringContainsString('href="/kalendarz"', $html);
        $this->assertStringContainsString('fa-solid fa-calendar', $html);
        $this->assertStringContainsString('Kontakt', $html);
        $this->assertStringNotContainsString('<script', $html);
    }

    public function test_listy_z_modulow_zapisuja_shortcode_rozwijany_przy_wyswietlaniu(): void
    {
        $form = FormDefinition::create(['title' => 'Zgłoszenie', 'slug' => 'zgloszenie', 'is_active' => true, 'fields' => [['label' => 'Imię', 'type' => 'text', 'required' => true]]]);
        $set = TileSet::create(['name' => 'Kafle działu', 'tiles' => []]);
        FormEmbedBlock::flushOptions();
        TileSetBlock::flushOptions();

        $html = BlockRenderer::render([
            ['type' => 'formembed', 'attrs' => ['form' => 'zgloszenie', 'title' => 'Zapisz się', 'level' => '2']],
            ['type' => 'tilesetpick', 'attrs' => ['set' => (string) $set->id]],
            ['type' => 'gdprlist', 'attrs' => ['lang' => 'en']],
            ['type' => 'recruitmentlist', 'attrs' => ['title' => 'Aktualne nabory', 'intro' => 'Zapraszamy.']],
            ['type' => 'tenderlist', 'attrs' => []],
            ['type' => 'formembed', 'attrs' => ['form' => 'nie-ma-takiego']],
        ]);

        $this->assertStringContainsString('<h2>Zapisz się</h2><p>[formularz:zgloszenie]</p>', $html);
        $this->assertStringContainsString('<p>[kafelki-zestaw:'.$set->id.']</p>', $html);
        $this->assertStringContainsString('<p>[klauzule-rodo:en]</p>', $html);
        $this->assertStringContainsString('<h2>Aktualne nabory</h2><p>Zapraszamy.</p><p>[nabory]</p>', $html);
        $this->assertStringContainsString('<p>[zapytania-ofertowe]</p>', $html);
        $this->assertSame(1, substr_count($html, '[formularz:'));
        $this->assertTrue(ShortcodeParser::has($html));

        $this->assertSame('Zgłoszenie', BlockTypeRegistry::get('formembed')->summary(['form' => $form->slug]));
    }

    public function test_podglad_w_edytorze_rozwija_shortcode(): void
    {
        $set = TileSet::create(['name' => 'Kafle', 'tiles' => [['label' => 'Pomoc', 'url' => '/pomoc']]]);
        TileSetBlock::flushOptions();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $json = $this->actingAs($admin)->postJson(route('admin.edytor-blokowy.shortcode'), [
            'block' => ['type' => 'tilesetpick', 'attrs' => ['set' => (string) $set->id]],
        ])->assertOk()->json();

        $this->assertSame([], $json['errors']);
        $this->assertStringNotContainsString('[kafelki-zestaw:', $json['html']);
        $this->assertStringContainsString('Pomoc', $json['html']);
    }

    public function test_zapis_strony_odrzuca_niewybrany_formularz(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $page = Page::create(['title' => 'Zapisy', 'slug' => 'zapisy', 'content' => '', 'is_published' => true]);

        $this->actingAs($admin)->putJson(route('admin.podstrony.bloki.update', $page), [
            'title' => 'Zapisy', 'blocks' => [['type' => 'formembed', 'attrs' => []]],
        ])->assertStatus(422)->assertJsonPath('blockErrors.0.path', 'blocks.0');
    }
}
