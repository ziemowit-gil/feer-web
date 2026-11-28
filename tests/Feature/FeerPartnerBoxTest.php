<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\SiteSetting;
use App\Support\BlockPatterns;
use App\Support\BlockRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * „Ramka partnera” w szablonie FEER: jasna ramka z paskiem #EA8F00 i kaflem z ikoną (motyw `partials/theme-feer`),
 * zamiast pełnego pomarańczu z dużym znakiem w tle. Inne szablony zostają przy dawnym wyglądzie z app.css.
 */
class FeerPartnerBoxTest extends TestCase
{
    use RefreshDatabase;

    private function pageHtml(string $template): string
    {
        SiteSetting::current()->update(['site_template' => $template]);
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();

        $blocks = BlockPatterns::find('partner-centrum-obywatelskie')['blocks'];
        Page::create(['title' => 'Szkolenie partnera', 'slug' => 'szkolenie-partnera', 'is_published' => true,
            'blocks' => BlockRenderer::normalize($blocks), 'content' => BlockRenderer::render($blocks)]);

        return $this->get('/szkolenie-partnera')->assertOk()->getContent();
    }

    public function test_ramka_partnera_ma_wyglad_feer(): void
    {
        $html = $this->pageHtml('feer');

        $this->assertStringContainsString('<div class="partner-event-box"><p class="partner-event-tag">Materiał partnera', $html);
        $this->assertStringContainsString('Centrum Obywatelskim – Reymonta 20', $html);
        $this->assertMatchesRegularExpression('/html \.partner-event-box, html \.prose \.partner-event-box\s*\{[^}]*background:\s*#fff4e0[^}]*border-left:\s*6px solid #ea8f00/', $html);
        $this->assertMatchesRegularExpression('/html \.partner-event-box::before\s*\{[^}]*background:\s*#ea8f00/', $html);
        // Kontrastowa etykieta i linki, obramowanie w trybie wysokiego kontrastu.
        $this->assertMatchesRegularExpression('/\.partner-event-tag\s*\{[^}]*color:\s*#7a4100/', $html);
        $this->assertMatchesRegularExpression('/@media \(forced-colors: active\)\s*\{\s*html \.partner-event-box/', $html);
    }

    public function test_inne_szablony_bez_wygladu_feer(): void
    {
        $html = $this->pageHtml('ngo');

        $this->assertStringContainsString('partner-event-box', $html);
        $this->assertStringNotContainsString('html .partner-event-box::before', $html);
    }
}
