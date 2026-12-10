<?php

namespace Tests\Feature;

use App\Support\BlockRenderer;
use Tests\TestCase;

/**
 * Moduły z kreatora (zestaw kafelków, przyciski CTA, akordeon, ramka informacyjna, cennik) są zwykłymi blokami
 * edytora blokowego — „Ramka informacyjna” zastępuje starą „Ramkę”; wstawienie otwiera kreator. Od 11.12.2026 kafelki,
 * CTA, akordeon i cennik mają bloki strukturalne, a te z kreatora są ukryte w wyborze.
 */
class BlockEditorBuilderBlocksTest extends TestCase
{
    public function test_moduly_z_kreatora_sa_zwyklymi_blokami(): void
    {
        $js = file_get_contents(resource_path('js/block-editor.js'));

        $this->assertMatchesRegularExpression("/as: 'shortcode', title: 'Ramka informacyjna'[^\\n]*cat: 'design'[^\\n]*builder: 'callout'/u", $js);
        // Kafelki, CTA, akordeon i cennik z kreatora zastąpiły bloki strukturalne (BlockModuleTypesTest); stare zostają
        // ukryte w wyborze, żeby dało się edytować bloki zapisane wcześniej.
        foreach (['tileset' => 'Nowy zestaw kafelków', 'cta' => 'Przyciski CTA', 'accordion' => 'Akordeon', 'pricing' => 'Cennik'] as $kind => $title) {
            $this->assertMatchesRegularExpression("/as: 'shortcode', hidden: true, title: '{$title}'[^\\n]*builder: '{$kind}'/u", $js, $kind);
        }
        // Wstawiony blok od razu otwiera kreator (atrybut „builder” jest jednorazowy).
        $this->assertStringContainsString('if (b.attrs.builder) {', $js);

        // „Blok z kreatora” i stara „Ramka” nie są już do wstawiania (istniejące nadal się edytuje).
        $this->assertMatchesRegularExpression("/contentblock: \\{[^\\n]*hidden: true,/", $js);
        $this->assertMatchesRegularExpression("/callout: \\{ title: 'Ramka \\(stara\\)'[^\\n]*hidden: true,/u", $js);
        $this->assertStringNotContainsString("'Umieść w ramce'", $js);
        $this->assertStringNotContainsString("wrapChecked('callout')", $js);
    }

    public function test_atrybut_builder_nie_trafia_do_zapisanych_blokow(): void
    {
        $blocks = BlockRenderer::normalize([['type' => 'shortcode', 'attrs' => ['code' => '[blok:5]', 'builder' => 'callout']]]);

        $this->assertSame(['code' => '[blok:5]'], $blocks[0]['attrs']);
    }
}
