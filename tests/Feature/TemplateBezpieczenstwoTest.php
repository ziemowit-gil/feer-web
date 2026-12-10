<?php

namespace Tests\Feature;

use App\Models\HeroSlide;
use App\Models\News;
use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Szablon „bezpieczenstwo”: rejestracja, pasek z zakładkami odbiorców, hero z kartą (slajd albo aktualność),
 * manifest z linkami, „Jak pomagamy” z podstron „nasze-uslugi”, styl wstawiony raz.
 */
class TemplateBezpieczenstwoTest extends TestCase
{
    use RefreshDatabase;

    private function useTemplate(array $extra = []): void
    {
        $reset = fn () => \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
        $reset();
        SiteSetting::current()->forceFill(['site_template' => 'bezpieczenstwo'] + $extra)->save();
        $reset();
    }

    public function test_szablon_jest_w_ustawieniach(): void
    {
        $this->assertArrayHasKey('bezpieczenstwo', SiteSetting::SITE_TEMPLATES);
        $this->assertArrayHasKey('bezpieczenstwo', SiteSetting::SITE_TEMPLATE_BRIEF);
        $this->assertContains('bezpieczenstwo', config('editions.paid_templates'));
    }

    public function test_strona_glowna_z_aktualnoscia_w_hero_manifestem_i_uslugami(): void
    {
        $this->useTemplate(['services_tabs' => "Dla firm|dla-firm\nDla instytucji|dla-instytucji", 'krs_number' => '0000999999']);
        News::create(['title' => 'Krytyczna luka w systemach', 'slug' => 'krytyczna-luka', 'excerpt' => 'Podatność pozwalała na logowanie.', 'content' => '<p>x</p>', 'is_published' => true, 'published_at' => now()]);
        Page::create(['title' => 'Nasza misja', 'slug' => 'nasza-misja', 'type' => 'standard', 'is_published' => true,
            'content' => '<p>Trwa walka o prywatność. <a href="/o-nas" class="x" onclick="alert(1)">Żyjemy pod nadzorem</a>. Każda aktywność jest rejestrowana.</p>']);
        $uslugi = Page::create(['title' => 'Nasze usługi', 'slug' => 'nasze-uslugi', 'type' => 'standard', 'is_published' => true]);
        Page::create(['title' => 'Audyty', 'slug' => 'audyty', 'type' => 'standard', 'is_published' => true, 'parent_id' => $uslugi->id, 'meta_description' => 'Sprawdzimy stan bezpieczeństwa.']);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('~<h1 id="bz-hero-title">\s*Krytyczna luka w systemach\s*</h1>~', $html);
        $this->assertStringContainsString('aria-label="Dla kogo"', $html);
        $this->assertStringContainsString('Dla instytucji', $html);
        $this->assertStringContainsString('<a href="/o-nas">Żyjemy pod nadzorem</a>', $html);
        $this->assertStringNotContainsString('alert(1)', $html);
        $this->assertStringContainsString('id="bz-help-title"', $html);
        $this->assertStringContainsString('Napędzane przez <strong>SektorCMS</strong>', $html);
        $this->assertStringContainsString('Sprawdzimy stan bezpieczeństwa.', $html);
        $this->assertStringContainsString('fa-solid fa-shield-halved', $html);
        $this->assertStringContainsString('class="bz-header bz-scope"', $html);
        $this->assertStringContainsString('class="bz-footer bz-scope"', $html);
        $this->assertSame(1, substr_count($html, '--bz-red: #b82105'));
    }

    public function test_hero_ze_slajdu_i_ciemny_baner_z_drugiego(): void
    {
        $this->useTemplate();
        HeroSlide::create(['title' => 'Łańcuch bezpieczeństwa', 'text' => 'Dbamy o każdy element.', 'button_url' => '/o-nas', 'button_label' => 'Więcej o nas', 'order' => 1]);
        HeroSlide::create(['title' => 'Kontrolujemy kontrolujących', 'text' => 'Patrzymy na ręce.', 'order' => 2]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('~<h1 id="bz-hero-title">\s*Łańcuch bezpieczeństwa\s*</h1>~', $html);
        $this->assertStringContainsString('Więcej o nas', $html);
        $this->assertMatchesRegularExpression('~<h2 id="bz-band-title">\s*Kontrolujemy kontrolujących~', $html);
    }
}
