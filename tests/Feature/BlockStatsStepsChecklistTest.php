<?php

namespace Tests\Feature;

use App\Support\BlockPatterns;
use App\Support\BlockRenderer;
use App\Support\BlockSummary;
use Tests\TestCase;

/**
 * Bloki edytora „Liczby” (<dl>: podpis i wartość), „Kroki” (<ol> z numerami i nagłówkami)
 * i „Lista z ptaszkami” (<ul> z ikoną w CSS).
 */
class BlockStatsStepsChecklistTest extends TestCase
{
    public function test_liczby_jako_lista_opisow_z_podpisem_przed_wartoscia(): void
    {
        $html = BlockRenderer::render([['type' => 'stats', 'attrs' => ['title' => 'W liczbach', 'level' => 2, 'columns' => 7, 'items' => [
            ['value' => '1200', 'label' => 'osób na szkoleniach'],
            ['value' => '85%', 'label' => ''],
            ['value' => '', 'label' => 'bez wartości znika'],
        ]]]]);

        $this->assertStringContainsString('<h2 class="content-stats-title">W liczbach</h2>', $html);
        $this->assertStringContainsString('content-stats--cols-4', $html);
        $this->assertStringContainsString('<div class="content-stat"><dt class="content-stat-label">osób na szkoleniach</dt><dd class="content-stat-value">1200</dd></div>', $html);
        // Bez podpisu dt powtarza wartość — <dl> nie ma pustego terminu.
        $this->assertStringContainsString('<dt class="content-stat-label">85%</dt>', $html);
        $this->assertStringNotContainsString('bez wartości znika', $html);
        $this->assertSame(2, substr_count($html, 'class="content-stat"'));
    }

    public function test_kroki_jako_lista_numerowana_z_naglowkami(): void
    {
        $html = BlockRenderer::render([['type' => 'steps', 'attrs' => ['level' => 3, 'items' => [
            ['title' => 'Zgłoś się', 'text' => 'Wypełnij formularz.'],
            ['title' => '', 'text' => 'Krok bez tytułu znika.'],
            ['title' => 'Działamy', 'text' => ''],
        ]]]]);

        $this->assertSame('<ol class="content-steps"><li class="content-step"><h3 class="content-step-title">Zgłoś się</h3><p class="content-step-text">Wypełnij formularz.</p></li><li class="content-step"><h3 class="content-step-title">Działamy</h3></li></ol>', $html);
    }

    public function test_lista_z_ptaszkami(): void
    {
        $html = BlockRenderer::render([['type' => 'checklist', 'attrs' => ['title' => 'Czego się nauczysz', 'level' => 3, 'items' => ['Pisać prostym językiem', '', '<script>x</script>Opisywać zdjęcia']]]]);

        $this->assertStringContainsString('<h3 class="content-checklist-title">Czego się nauczysz</h3>', $html);
        $this->assertStringContainsString('<ul class="content-checklist-list" role="list"><li>Pisać prostym językiem</li><li>', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertSame(2, substr_count($html, '<li>'));
        $this->assertSame('', BlockRenderer::render([['type' => 'checklist', 'attrs' => ['items' => ['', ' ']]]]));
    }

    public function test_opis_edytor_style_i_wzorce(): void
    {
        $this->assertSame('Liczby', BlockSummary::describe(['type' => 'stats', 'attrs' => []])['label']);
        $this->assertSame('1200 osób', BlockSummary::describe(['type' => 'stats', 'attrs' => ['items' => [['value' => '1200', 'label' => 'osób']]]])['text']);
        $this->assertSame('Kroki', BlockSummary::describe(['type' => 'steps', 'attrs' => []])['label']);
        $this->assertSame('A · B', BlockSummary::describe(['type' => 'checklist', 'attrs' => ['items' => ['A', 'B']]])['text']);

        $js = file_get_contents(resource_path('js/block-editor.js'));
        foreach (["stats: { title: 'Liczby'", "steps: { title: 'Kroki'", "checklist: { title: 'Lista z ptaszkami'", 'stats: (b) => statsPreview(b),', "case 'checklist': {", 'Liczba ${i + 1} nie ma podpisu'] as $needle) {
            $this->assertStringContainsString($needle, $js);
        }
        $css = file_get_contents(resource_path('css/app.css'));
        foreach (['.prose dl.content-stats-list', '.prose .content-step::before', '.prose ul.content-checklist-list > li::before'] as $needle) {
            $this->assertStringContainsString($needle, $css);
        }

        $this->assertSame('stats', BlockPatterns::find('liczby-i-efekty')['blocks'][1]['type']);
        $this->assertSame('steps', BlockPatterns::find('krok-po-kroku')['blocks'][1]['type']);
        $this->assertSame('checklist', BlockPatterns::find('szkolenie')['blocks'][1]['type']);
    }
}
