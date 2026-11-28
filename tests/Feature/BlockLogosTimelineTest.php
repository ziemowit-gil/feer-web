<?php

namespace Tests\Feature;

use App\Support\BlockPatterns;
use App\Support\BlockRenderer;
use App\Support\BlockSummary;
use Tests\TestCase;

/**
 * Bloki edytora „Logotypy partnerów” (siatka logo z nazwą w alt i opcjonalnym linkiem) i „Oś czasu”
 * (lista uporządkowana: data, tytuł jako nagłówek, opis).
 */
class BlockLogosTimelineTest extends TestCase
{
    public function test_logotypy_z_nazwa_w_alt_linkiem_i_napisem_bez_grafiki(): void
    {
        $html = BlockRenderer::render([['type' => 'logos', 'attrs' => [
            'title' => 'Partnerzy', 'level' => 3, 'columns' => 9,
            'items' => [
                ['name' => 'Miasto Kraków', 'image' => '/storage/krakow.png', 'url' => 'https://www.krakow.pl'],
                ['name' => 'Centrum Obywatelskie', 'image' => '', 'url' => ''],
                ['name' => '', 'image' => '/storage/bez-nazwy.png', 'url' => ''],
                ['name' => 'Zły link', 'image' => '/storage/x.png', 'url' => 'javascript:alert(1)'],
            ],
        ]]]);

        $this->assertStringContainsString('<h3 class="content-logos-title">Partnerzy</h3>', $html);
        $this->assertStringContainsString('content-logos--cols-6', $html, 'liczba kolumn ograniczona do 3–6');
        $this->assertStringContainsString('<a class="content-logo-link" href="https://www.krakow.pl"><img class="content-logo-image" src="/storage/krakow.png" alt="Miasto Kraków" loading="lazy"></a>', $html);
        $this->assertStringContainsString('<li class="content-logo"><span class="content-logo-name">Centrum Obywatelskie</span></li>', $html);
        // Logo bez nazwy nie ma tekstu alternatywnego — pomijamy je; niebezpieczny adres znika, logo zostaje bez linku.
        $this->assertStringNotContainsString('bez-nazwy.png', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringContainsString('alt="Zły link"', $html);
        $this->assertSame(3, substr_count($html, '<li class="content-logo">'));

        $this->assertSame('', BlockRenderer::render([['type' => 'logos', 'attrs' => ['items' => [['name' => '']]]]]));
    }

    public function test_os_czasu_jako_lista_uporzadkowana_z_naglowkami(): void
    {
        $html = BlockRenderer::render([['type' => 'timeline', 'attrs' => [
            'level' => 3,
            'items' => [
                ['date' => '2010', 'title' => 'Powstanie fundacji', 'text' => 'Pierwsze szkolenia.'],
                ['date' => '', 'title' => 'Bez daty', 'text' => ''],
                ['date' => '2027', 'title' => '', 'text' => 'Etap bez tytułu znika.'],
                ['date' => '<b>2030</b>', 'title' => 'Plany <script>', 'text' => ''],
            ],
        ]]]);

        $this->assertStringStartsWith('<ol class="content-timeline" role="list">', $html);
        $this->assertStringContainsString('<li class="content-timeline-item"><p class="content-timeline-date">2010</p><h3 class="content-timeline-title">Powstanie fundacji</h3><p class="content-timeline-text">Pierwsze szkolenia.</p></li>', $html);
        $this->assertStringContainsString('<li class="content-timeline-item"><h3 class="content-timeline-title">Bez daty</h3></li>', $html);
        $this->assertStringNotContainsString('Etap bez tytułu znika.', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertSame(3, substr_count($html, '<li class="content-timeline-item">'));

        $level = BlockRenderer::normalize([['type' => 'timeline', 'attrs' => ['level' => 9, 'items' => [['title' => 'x']]]]]);
        $this->assertSame(4, $level[0]['attrs']['level']);
    }

    public function test_opis_bloku_w_panelu_i_uprawnieniach(): void
    {
        $this->assertSame('Logotypy partnerów', BlockSummary::describe(['type' => 'logos', 'attrs' => ['items' => [['name' => 'Miasto Kraków']]]])['label']);
        $this->assertSame('Miasto Kraków', BlockSummary::describe(['type' => 'logos', 'attrs' => ['items' => [['name' => 'Miasto Kraków']]]])['text']);
        $this->assertSame('2010 Powstanie', BlockSummary::describe(['type' => 'timeline', 'attrs' => ['items' => [['date' => '2010', 'title' => 'Powstanie']]]])['text']);
    }

    public function test_edytor_ma_bloki_i_wzorce_z_nich_korzystaja(): void
    {
        $js = file_get_contents(resource_path('js/block-editor.js'));
        $this->assertMatchesRegularExpression("/logos: \\{ title: 'Logotypy partnerów'[^\\n]*cat: 'design'/u", $js);
        $this->assertMatchesRegularExpression("/timeline: \\{ title: 'Oś czasu'[^\\n]*cat: 'design'/u", $js);
        $this->assertStringContainsString('logos: (b) => logosPreview(b),', $js);
        $this->assertStringContainsString("case 'timeline': {", $js);
        $this->assertStringContainsString('Logo ${i + 1} nie ma nazwy', $js);

        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('.prose ol.content-timeline', $css);
        $this->assertStringContainsString('.prose .content-logo-link:focus-visible::after', $css);

        $this->assertSame('logos', BlockPatterns::find('partnerzy-i-finansowanie')['blocks'][2]['type']);
        $this->assertSame('timeline', BlockPatterns::find('historia-organizacji')['blocks'][2]['type']);
        $this->assertSame('timeline', BlockPatterns::find('etapy-projektu')['blocks'][1]['type']);
    }
}
