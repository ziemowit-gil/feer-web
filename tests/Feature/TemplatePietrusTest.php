<?php

namespace Tests\Feature;

use App\Models\HeroSlide;
use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Szablon „pietrus”: rejestracja, strona główna (hero z pierwszego slajdu, „Jak pomagamy” z kolejnych, blok 1,5%)
 * i podstrony z menu bocznym działu zamiast kafelków podstron.
 */
class TemplatePietrusTest extends TestCase
{
    use RefreshDatabase;

    private function useTemplate(array $extra = []): void
    {
        $reset = fn () => \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
        $reset();
        SiteSetting::current()->forceFill(['site_template' => 'pietrus'] + $extra)->save();
        $reset();
    }

    private function page(string $title, string $slug, array $extra = []): Page
    {
        return Page::create($extra + ['title' => $title, 'slug' => $slug, 'type' => 'standard', 'is_published' => true]);
    }

    public function test_szablon_jest_w_ustawieniach(): void
    {
        $this->assertArrayHasKey('pietrus', SiteSetting::SITE_TEMPLATES);
        $this->assertArrayHasKey('pietrus', SiteSetting::SITE_TEMPLATE_BRIEF);
        $this->assertContains('pietrus', config('editions.paid_templates'));
    }

    public function test_strona_glowna_ma_hero_jak_pomagamy_i_krs(): void
    {
        $this->useTemplate(['krs_number' => '0000123456', 'tagline' => 'Wspieramy dzieci i rodziców']);
        HeroSlide::create(['title' => 'Razem dla dzieci', 'text' => 'Terapia i edukacja.', 'order' => 1]);
        HeroSlide::create(['title' => 'Wsparcie dla dzieci', 'text' => 'Zajęcia pozaszkolne.', 'button_url' => '/dzialania/dzieci', 'order' => 2]);
        HeroSlide::create(['title' => 'Wsparcie dla rodziców', 'text' => 'Warsztaty i psycholog.', 'order' => 3]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('pt-hero', $html);
        $this->assertMatchesRegularExpression('~<h1[^>]*>\s*Razem dla dzieci\s*</h1>~', $html);
        $this->assertStringContainsString('Jak pomagamy', $html);
        $this->assertStringContainsString('Wsparcie dla rodziców', $html);
        $this->assertStringContainsString('0000123456', $html);
        $this->assertStringContainsString('class="pt-header pt-scope"', $html);
        $this->assertStringContainsString('class="pt-footer pt-scope"', $html);
        // Styl wstawiony raz, mimo że dołączają go i nagłówek, i stopka.
        $this->assertSame(1, substr_count($html, '--pt-orange: #eb5310'));
    }

    public function test_misja_z_strony_nasza_misja_jest_pod_hero(): void
    {
        $this->useTemplate();
        HeroSlide::create(['title' => 'Razem dla dzieci', 'text' => 'Terapia i edukacja.', 'order' => 1]);
        $this->page('Nasza misja', 'nasza-misja', ['content' => '<p>Głównym celem &bdquo;naszej&rdquo; działalności jest wspieranie dzieci z ASD.</p><p>Drugi akapit.</p>']);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('pt-mission', $html);
        $this->assertStringContainsString('Głównym celem „naszej” działalności jest wspieranie dzieci z ASD.', $html);
        $this->assertStringNotContainsString('Drugi akapit', $html);
        $this->assertLessThan(strpos($html, 'pt-mission-title'), strpos($html, 'pt-hero-title'));
        $this->assertStringContainsString('Poznaj fundację', $html);
    }

    public function test_bez_strony_misji_nie_ma_sekcji(): void
    {
        $this->useTemplate();
        $this->assertStringNotContainsString('pt-mission-title', $this->get('/')->assertOk()->getContent());
    }

    public function test_bip_bez_wlasnego_wstepu_mowi_o_tej_organizacji_nie_o_feer(): void
    {
        $this->useTemplate(['site_name' => 'Fundacja Piętrus', 'bip_intro' => null, 'bip_mode' => 'internal']);
        if (! \Illuminate\Support\Facades\Route::has('bip')) {
            $this->markTestSkipped('Moduł BIP nieaktywny w tej instalacji testowej.');
        }

        $html = $this->get(route('bip'))->assertOk()->getContent();
        $this->assertStringContainsString('Biuletynie Informacji Publicznej Fundacji Piętrus', $html);
        $this->assertStringNotContainsString('Fundacja FEER', $html);
        $this->assertStringContainsString('body .bip-head', $html);
    }

    public function test_bip_jest_w_pasku_gornym_i_stopce(): void
    {
        $this->useTemplate(['bip_mode' => 'external', 'bip_url' => 'https://bip.example.org']);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'href="https://bip.example.org"'));
        $this->assertStringContainsString('class="pt-bip"', $html);
    }

    public function test_podstrona_dzialu_ma_menu_boczne_zamiast_kafelkow(): void
    {
        $this->useTemplate();
        $root = $this->page('Nasze działania', 'nasze-dzialania', ['content' => '<p>Nasze działania</p>']);
        $kids = $this->page('Zajęcia dla dzieci', 'zajecia-dla-dzieci', ['parent_id' => $root->id, 'order' => 1]);
        $parents = $this->page('Zajęcia dla rodziców', 'zajecia-dla-rodzicow', ['parent_id' => $root->id, 'order' => 2, 'content' => '<p>Wsparcie psychologów</p>']);
        $this->page('Warsztaty', 'warsztaty', ['parent_id' => $parents->id, 'order' => 1]);

        $html = $this->get('/zajecia-dla-rodzicow')->assertOk()->getContent();

        $this->assertStringContainsString('pt-side', $html);
        $this->assertStringContainsString('Wsparcie psychologów', $html);
        $this->assertMatchesRegularExpression('~<a href="[^"]*zajecia-dla-rodzicow"[^>]*aria-current="page"~', $html);
        $this->assertStringContainsString('zajecia-dla-dzieci', $html);
        // Gałąź bieżącej strony rozwinięta.
        $this->assertStringContainsString('Warsztaty', $html);
        $this->assertStringNotContainsString('kc-child-card', $html);

        // Strona działu: menu z jej podstronami.
        $rootHtml = $this->get('/nasze-dzialania')->assertOk()->getContent();
        $this->assertStringContainsString('id="pt-side-list"', $rootHtml);
        $this->assertStringContainsString('Zajęcia dla dzieci', $rootHtml);
    }

    public function test_strona_bez_podstron_nie_ma_menu_bocznego(): void
    {
        $this->useTemplate();
        $this->page('Kontakt z nami', 'kontakt-z-nami', ['content' => '<p>Napisz</p>']);

        $html = $this->get('/kontakt-z-nami')->assertOk()->getContent();
        $this->assertStringNotContainsString('id="pt-side-list"', $html);
        $this->assertStringContainsString('pt-page-title', $html);
    }

    public function test_aktualnosci_maja_wlasny_widok_szablonu(): void
    {
        $this->useTemplate();
        $news = \App\Models\News::create(['title' => 'Kupimy pomoce', 'slug' => 'kupimy-pomoce', 'content' => '<p>Treść wpisu</p>', 'is_published' => true, 'published_at' => now()->subDay()]);
        \App\Models\News::create(['title' => 'Starszy wpis', 'slug' => 'starszy-wpis', 'content' => '<p>x</p>', 'is_published' => true, 'published_at' => now()->subDays(3)]);

        $list = $this->get('/aktualnosci')->assertOk()->getContent();
        $this->assertStringContainsString('pt-cards', $list);
        $this->assertStringContainsString('Kupimy pomoce', $list);

        $show = $this->get('/aktualnosci/kupimy-pomoce')->assertOk()->getContent();
        $this->assertStringContainsString('pt-news-grid', $show);
        $this->assertStringContainsString('Treść wpisu', $show);
        $this->assertStringContainsString('Starszy wpis', $show);
    }

    public function test_dzialania_maja_prosty_widok(): void
    {
        $this->useTemplate();
        $c = \App\Models\Category::create(['name' => 'Działania', 'slug' => 'dzialania'])->id;
        $parent = \App\Models\Project::create(['category_id' => $c, 'title' => 'Dla dzieci', 'slug' => 'dla-dzieci', 'excerpt' => 'Zajęcia po szkole.', 'content' => '<p>Opis zajęć.</p>', 'is_published' => true]);
        \App\Models\Project::create(['category_id' => $c, 'title' => 'Świetlica', 'slug' => 'swietlica', 'content' => '<p>x</p>', 'is_published' => true, 'parent_id' => $parent->id]);
        \App\Models\Project::create(['category_id' => $c, 'title' => 'Dla rodziców', 'slug' => 'dla-rodzicow', 'content' => '<p>y</p>', 'is_published' => true]);

        $this->get('/dzialania')->assertOk()->assertSee('pt-sa-grid', false)->assertSee('Dla dzieci')->assertSee('Zajęcia po szkole.')
            ->assertDontSee('pt-act-num', false);
        $this->get('/dzialania/dla-dzieci')->assertOk()->assertSee('Opis zajęć.', false)
            ->assertSee('W ramach działania')->assertSee('Świetlica')->assertSee('Inne działania')->assertSee('Dla rodziców')
            ->assertDontSee('W skrócie');
    }
}
