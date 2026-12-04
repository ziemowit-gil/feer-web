<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\NewsCategory;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Szablon FEER, strona główna — sekcja „Aktualności” po lekkiej przebudowie: karty jak „Na skróty”,
 * wiersz „data · kategoria” zawsze nad tytułem, zajawka, strzałka i kafel zastępczy bez zdjęcia.
 */
class FeerNewsCardsTest extends TestCase
{
    use RefreshDatabase;

    private function home(): string
    {
        SiteSetting::current()->update(['site_template' => 'feer']);
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();

        return $this->get('/')->assertOk()->getContent();
    }

    public function test_karty_aktualnosci_maja_meta_nad_tytulem_zajawke_i_strzalke(): void
    {
        $category = NewsCategory::create(['name' => 'Fundacja', 'slug' => 'fundacja']);
        News::create(['title' => 'Zmiany w szkoleniach', 'slug' => 'zmiany', 'content' => 'x', 'excerpt' => '<p>Od grudnia nowe zasady zapisów.</p>',
            'news_category_id' => $category->id, 'is_published' => true, 'published_at' => now()->subDay()]);
        News::create(['title' => 'Bez kategorii', 'slug' => 'bez-kategorii', 'content' => 'x', 'excerpt' => '', 'is_published' => true, 'published_at' => now()->subDays(2)]);

        $html = $this->home();
        $this->assertSame(2, substr_count($html, 'data-news-card'));

        // Meta (data, opcjonalnie kategoria) jest przed tytułem w każdej karcie — tytuły zaczynają się na tej samej wysokości.
        preg_match_all('/data-news-card.*?<\/article>/s', $html, $cards);
        foreach ($cards[0] as $card) {
            $this->assertLessThan(strpos($card, '<h3'), strpos($card, 'data-news-meta'));
            $this->assertStringContainsString('<time datetime=', $card);
            $this->assertMatchesRegularExpression('/aria-hidden="true">→<\/span>/', $card);
        }
        $this->assertStringContainsString('font-bold text-brand-dark">Fundacja</span>', $cards[0][0]);
        $this->assertStringContainsString('Od grudnia nowe zasady zapisów.', $cards[0][0]);
        $this->assertStringNotContainsString('<p>Od grudnia', $cards[0][0]);
        $this->assertStringNotContainsString('line-clamp-3', $cards[0][1]);

        // Bez zdjęcia: kafel zastępczy ukryty przed czytnikami ekranu, rząd kart ma równe wysokości.
        $this->assertStringContainsString('data-news-placeholder', $cards[0][1]);
        $this->assertMatchesRegularExpression('/aria-hidden="true" data-news-placeholder/', $cards[0][1]);

        // Link „Wszystkie aktualności” bez aria-label innego niż widoczny tekst (WCAG 2.5.3).
        $this->assertMatchesRegularExpression('/Wszystkie aktualności<span aria-hidden="true">→<\/span>/u', $html);
        $this->assertStringNotContainsString('aria-label="Zobacz wszystkie aktualności"', $html);
    }

    public function test_zdjecie_aktualnosci_wypelnia_ramke_bez_szarych_pasow(): void
    {
        $view = file_get_contents(resource_path('views/templates/feer/partials/news.blade.php'));
        $this->assertStringContainsString('class="aspect-[16/9] w-full object-cover"', $view);
        $this->assertStringNotContainsString('object-contain', $view);
        $this->assertStringNotContainsString('bg-gray-100', $view);
    }
}
