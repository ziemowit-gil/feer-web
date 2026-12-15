<?php

namespace Tests\Feature;

use App\Models\FormDefinition;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Typy stron „Kampania” (strona docelowa bez menu) i „Oś czasu” (historia w latach). */
class PageCampaignTimelineTypesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();
    }

    public function test_kampania_zapis_w_panelu_i_samodzielna_strona_z_formularzem(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        FormDefinition::create(['title' => 'Zapisy na kurs', 'slug' => 'zapisy-kurs', 'is_active' => true, 'fields' => [
            ['key' => 'imie', 'label' => 'Imię', 'type' => 'text', 'required' => true],
        ]]);
        $page = Page::create(['title' => 'Kurs obsługi czytnika ekranu', 'slug' => 'kurs-czytnik', 'type' => 'campaign', 'is_published' => true, 'content' => '<p>Opis akcji w dwóch zdaniach.</p>']);

        $html = $this->actingAs($admin)->get(route('admin.podstrony.edit', [$page, 'klasyczny' => 1]))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~data-type-fields="campaign" class="[^"]*pt-5 "~', $html);
        $this->assertStringContainsString('name="type_data[camp_form]"', $html);
        $this->assertStringContainsString('name="type_data[testimonials][__INDEX__][text]"', $html);

        $this->put(route('admin.podstrony.update', $page), [
            'title' => 'Kurs obsługi czytnika ekranu', 'slug' => 'kurs-czytnik', 'type' => 'campaign', 'parent_id' => '', 'is_published' => '1',
            'content' => '<p>Opis akcji w dwóch zdaniach.</p>',
            'type_data' => [
                'camp_kicker' => 'Zapisy do 31 stycznia', 'lead' => 'Naucz się pracy z NVDA w cztery tygodnie.', 'camp_color' => 'orange',
                'camp_image' => '/storage/media/kurs.jpg', 'camp_image_alt' => 'Uczestniczka przy komputerze',
                'camp_form' => 'zapisy-kurs', 'camp_form_heading' => 'Zapisz się na kurs', 'cta_label' => 'Zapisz się', 'camp_note' => 'Udział jest bezpłatny.',
                'benefits' => [['icon' => 'fa-solid fa-headphones', 'title' => 'Praktyka', 'text' => 'Ćwiczenia na własnym sprzęcie.'], ['icon' => '', 'title' => '', 'text' => '']],
                'testimonials' => [['text' => 'Po kursie sama obsługuję pocztę.', 'author' => 'Anna, uczestniczka']],
            ],
        ])->assertSessionHasNoErrors();
        auth()->logout();

        $html = $this->get('/kurs-czytnik')->assertOk()->getContent();

        // Samodzielna strona: bez menu i stopki witryny, z logo albo nazwą jako linkiem do strony głównej.
        $this->assertStringContainsString('data-page-type="campaign"', $html);
        $this->assertStringContainsString('class="cp-skip"', $html);
        $this->assertStringNotContainsString('id="main-content"', $html);
        $this->assertStringNotContainsString('<nav', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('~<h1 id="cp-title" class="cp-title">Kurs obsługi czytnika ekranu</h1>~', $html);
        $this->assertStringContainsString('Zapisy do 31 stycznia', $html);
        $this->assertStringContainsString('cp cp--orange', $html);
        $this->assertStringContainsString('--bg: #EA8F00; --ink: #1D1D1A;', $html);
        $this->assertMatchesRegularExpression('~<img src="/storage/media/kurs.jpg" alt="Uczestniczka przy komputerze" class="cp-hero-img"~', $html);
        // Jeden cel: przycisk z góry prowadzi do formularza na tej samej stronie.
        $this->assertMatchesRegularExpression('~<a href="#formularz" class="cp-btn">Zapisz się~', $html);
        $this->assertMatchesRegularExpression('~<section id="formularz"[^>]*aria-labelledby="cp-form-h"~', $html);
        $this->assertStringContainsString('Zapisz się na kurs', $html);
        $this->assertStringContainsString('<form', $html);
        $this->assertStringContainsString('Imię', $html);
        $this->assertStringContainsString('Udział jest bezpłatny.', $html);
        // Korzyści (bez pustego wiersza), opinie i opis akcji.
        $this->assertSame(1, substr_count($html, 'cp-benefit-icon"'));
        $this->assertStringContainsString('fa-solid fa-headphones cp-benefit-icon', $html);
        $this->assertMatchesRegularExpression('~<blockquote><p>Po kursie sama obsługuję pocztę\.</p></blockquote>\s*<figcaption>Anna, uczestniczka</figcaption>~', $html);
        $this->assertStringContainsString('Opis akcji w dwóch zdaniach.', $html);
    }

    public function test_kampania_bez_formularza_ma_przycisk_z_adresem(): void
    {
        Page::create(['title' => 'Wesprzyj nas', 'slug' => 'wesprzyj', 'type' => 'campaign', 'is_published' => true,
            'type_data' => ['cta_label' => 'Przekaż darowiznę', 'cta_url' => '/wsparcie/darowizna', 'benefits' => [['title' => 'Pomagasz', 'text' => 'Każda wpłata idzie na szkolenia.']]]]);

        $html = $this->get('/wesprzyj')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSame(2, preg_match_all('~<a href="/wsparcie/darowizna" class="cp-btn">Przekaż darowiznę~', $html));
        $this->assertStringNotContainsString('id="formularz"', $html);
        $this->assertStringContainsString('cp cp--blue', $html);
        $this->assertStringNotContainsString('cp-hero-img"', $html);
    }

    public function test_os_czasu_grupuje_wpisy_w_lata_i_odwraca_kolejnosc(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $page = Page::create(['title' => 'Nasza historia', 'slug' => 'historia', 'type' => 'timeline', 'is_published' => true, 'content' => '<p>Wstęp do historii.</p>']);

        $this->actingAs($admin)->put(route('admin.podstrony.update', $page), [
            'title' => 'Nasza historia', 'slug' => 'historia', 'type' => 'timeline', 'parent_id' => '', 'is_published' => '1', 'content' => '<p>Wstęp do historii.</p>',
            'type_data' => [
                'lead' => 'Od pierwszego szkolenia do dziś.',
                'tl_items' => [
                    ['year' => '2015', 'title' => 'Rejestracja fundacji', 'text' => 'Wpis do KRS.', 'image' => '', 'image_alt' => '', 'url' => '', 'link_label' => ''],
                    ['year' => '2015', 'title' => 'Pierwsze szkolenie', 'text' => 'Dziesięć osób.', 'image' => '/storage/media/2015.jpg', 'image_alt' => 'Sala szkoleniowa', 'url' => '/aktualnosci/pierwsze', 'link_label' => ''],
                    ['year' => '2020', 'title' => 'Kursy online', 'text' => '', 'image' => '', 'image_alt' => '', 'url' => 'https://example.test/kursy', 'link_label' => 'Zobacz kursy'],
                    ['year' => '', 'title' => '', 'text' => '', 'image' => '', 'image_alt' => '', 'url' => '', 'link_label' => ''],
                ],
            ],
        ])->assertSessionHasNoErrors();
        auth()->logout();

        $html = $this->get('/historia')->assertOk()->getContent();

        // Zwykły układ witryny, jeden <h1>, wstęp nad osią.
        $this->assertStringContainsString('data-page-type="timeline"', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('Od pierwszego szkolenia do dziś.', $html);
        $this->assertStringContainsString('Wstęp do historii.', $html);
        // Dwa lata = dwie grupy; rok 2015 ma dwa wpisy pod jednym nagłówkiem.
        $this->assertSame(2, substr_count($html, 'class="tl-group"'));
        $this->assertSame(1, substr_count($html, '<h2 class="tl-year">2015</h2>'));
        $this->assertSame(3, substr_count($html, 'class="tl-item"'));
        $this->assertLessThan(strpos($html, 'Kursy online'), strpos($html, 'Rejestracja fundacji'));
        $this->assertMatchesRegularExpression('~<img src="/storage/media/2015.jpg" alt="Sala szkoleniowa" class="tl-img"~', $html);
        // Link bez własnego napisu dostaje nazwę z tytułem wpisu (dla czytników ekranu).
        $this->assertMatchesRegularExpression('~<a href="/aktualnosci/pierwsze" class="tl-link">Dowiedz się więcej<span class="sr-only">: Pierwsze szkolenie</span>~', $html);
        $this->assertMatchesRegularExpression('~<a href="https://example.test/kursy" class="tl-link">Zobacz kursy~', $html);

        // Kolejność odwrócona: najnowszy wpis na górze.
        $page->fresh()->update(['type_data' => ['tl_order' => 'desc'] + $page->fresh()->type_data]);
        $html = $this->get('/historia')->assertOk()->getContent();
        $this->assertLessThan(strpos($html, 'Rejestracja fundacji'), strpos($html, 'Kursy online'));

        // Pola typu są w formularzu strony.
        $form = $this->actingAs($admin)->get(route('admin.podstrony.edit', [$page, 'klasyczny' => 1]))->assertOk()->getContent();
        $this->assertStringContainsString('name="type_data[tl_items][0][year]"', $form);
        $this->assertStringContainsString('name="type_data[tl_items][__INDEX__][image]"', $form);
    }
}
