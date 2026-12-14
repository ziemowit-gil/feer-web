<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();
    }

    private function useLayout(string $layout, array $attributes = []): void
    {
        SiteSetting::current()->forceFill(array_merge([
            'contact_layout' => $layout,
            'contact_email' => 'kontakt@example.test',
            'contact_phone' => '+48 123 456 789',
            'contact_address' => 'ul. Testowa 1',
            'contact_city' => '00-001 Testowo',
        ], $attributes))->save();

        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();
    }

    public function test_classic_layout_renders_form_and_details(): void
    {
        $this->useLayout('classic');

        $this->get('/kontakt')->assertOk()
            ->assertSee('Kontakt')
            ->assertSee('Wyślij wiadomość')
            ->assertSee('kontakt@example.test')
            ->assertDontSee('Napisz e-mail');
    }

    public function test_split_layout_renders_quick_tiles_and_the_same_form(): void
    {
        $this->useLayout('split');

        $this->get('/kontakt')->assertOk()
            ->assertSee('Napisz e-mail')
            ->assertSee('Zadzwoń')
            ->assertSee('Odwiedź nas')
            ->assertSee('Wyślij wiadomość')
            ->assertSee('kontakt@example.test');
    }

    public function test_card_layout_shows_office_phone_and_email_on_top(): void
    {
        $this->useLayout('card', [
            'contact_office_address' => 'ul. Przykładowa 10/3',
            'contact_office_city' => '30-001 Kraków',
            'contact_office_building' => 'Biurowiec HEXAGON',
        ]);

        $this->get('/kontakt')->assertOk()
            ->assertSee('Biuro / korespondencja')
            ->assertSee('Biurowiec HEXAGON')
            ->assertSee('+48 123 456 789')
            ->assertSee('kontakt@example.test')
            ->assertSee('Napisz do nas')
            ->assertSee('Wyślij wiadomość');
    }

    public function test_card_layout_uses_the_office_photo_as_hero_background(): void
    {
        $this->useLayout('card');

        // Bez zdjęcia nagłówek jest jednolity — brak klasy tła i przyciemnienia.
        $this->get('/kontakt')->assertOk()->assertDontSee('contact-hero-photo', false);

        $settings = SiteSetting::current();
        $settings->addMediaFromString('udawane-zdjecie')
            ->usingFileName('biuro.jpg')
            ->toMediaCollection('office_photo');

        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();

        $this->get('/kontakt')->assertOk()
            ->assertSee('contact-hero-photo', false)
            // Przyciemnienie 65% czerni daje białemu tekstowi min. 7:1 (WCAG 1.4.3).
            ->assertSee('bg-black/65', false);
    }

    public function test_tabs_layout_uses_accessible_tab_pattern(): void
    {
        $this->useLayout('tabs');

        $response = $this->get('/kontakt')->assertOk()
            ->assertSee('Zapraszamy do kontaktu!')
            ->assertSee('Dane teleadresowe')
            ->assertSee('Napisz do nas')
            ->assertSee('kontakt@example.test');

        $html = $response->getContent();

        // Wzorzec ARIA Tabs: lista zakładek, zakładki i powiązane panele.
        $this->assertStringContainsString('role="tablist"', $html);
        $this->assertSame(2, substr_count($html, 'role="tab"'));
        $this->assertSame(2, substr_count($html, 'role="tabpanel"'));
        $this->assertStringContainsString('aria-controls="panel-dane"', $html);
        $this->assertStringContainsString('aria-labelledby="tab-dane"', $html);
        // Obsługa klawiatury i awaryjne odsłonięcie paneli bez JS.
        $this->assertStringContainsString('keydown.arrow-right', $html);
        $this->assertStringContainsString('[x-cloak] { display: block !important; }', $html);
    }

    public function test_team_layout_shows_details_form_and_phone_book_people(): void
    {
        $this->useLayout('team', ['contact_phone_hours' => 'pon.–pt. 9–15']);

        // Bez wpisów w książce: dane i formularz, bez sekcji osób.
        $this->get('/kontakt')->assertOk()
            ->assertSee('Dane kontaktowe')
            ->assertSee('Napisz do nas')
            ->assertSee('pon.–pt. 9–15')
            ->assertDontSee('Szczegółowy kontakt')
            ->assertDontSee('ct-btn" href', false);

        $site = SiteSetting::current();
        $entry = fn (array $a) => \App\Models\PhoneBookEntry::create($a + ['site_id' => $site->site_id ?? null, 'is_active' => true]);
        $entry(['group' => 'Projekty', 'name' => 'Anna Kowalska', 'role' => 'Koordynatorka', 'phone' => '+48 500 100 200', 'email' => 'anna@example.test', 'topic' => 'Wolontariat i szkolenia', 'hours' => 'wt. i czw. 10–14', 'order' => 1]);
        $entry(['group' => 'Finanse', 'name' => 'Jan Nowak', 'role' => 'Rozliczenia', 'phone' => '', 'email' => 'jan@example.test', 'topic' => '', 'hours' => '', 'order' => 2]);
        $entry(['group' => 'Finanse', 'name' => 'Osoba Nieaktywna', 'role' => '', 'phone' => '', 'email' => 'nie@example.test', 'topic' => '', 'hours' => '', 'order' => 3, 'is_active' => false]);
        $entry(['name' => 'Dział szkoleń', 'is_department' => true, 'phone' => '', 'email' => 'szkolenia@example.test', 'topic' => 'Zapisy na kursy', 'order' => 4]);

        $html = $this->get('/kontakt')->assertOk()->getContent();

        $this->assertStringContainsString('<h1 class="ct-h1">Kontakt</h1>', $html);
        $this->assertStringContainsString('href="tel:+48123456789"', $html);
        $this->assertStringContainsString('href="mailto:kontakt@example.test"', $html);
        $this->assertStringContainsString('Szczegółowy kontakt', $html);
        $this->assertStringContainsString('<h3 class="ct-group-h">Kontakt do osób</h3>', $html);
        $this->assertStringContainsString('<h4 class="ct-sub-h">Projekty</h4>', $html);
        $this->assertStringContainsString('<h5 class="ct-person-name">Anna Kowalska</h5>', $html);
        $this->assertStringContainsString('Wolontariat i szkolenia', $html);
        $this->assertStringContainsString('<a class="ct-link" href="tel:+48500100200">+48 500 100 200</a>', $html);
        $this->assertStringContainsString('href="mailto:jan@example.test"', $html);
        $this->assertStringNotContainsString('Osoba Nieaktywna', $html);
        // Kontakt do działów stoi osobno, przed osobami.
        $this->assertStringContainsString('<h3 class="ct-group-h">Kontakt do działów</h3>', $html);
        $this->assertStringContainsString('<h4 class="ct-person-name">Dział szkoleń</h4>', $html);
        $this->assertLessThan(strpos($html, 'Kontakt do osób'), strpos($html, 'Kontakt do działów'));
        $this->assertSame(3, substr_count($html, 'class="ct-person"'));
        // Przycisk do książki telefonicznej pod danymi kontaktowymi (moduł z wpisami albo strona książki).
        $this->assertStringContainsString('<a class="ct-btn" href="'.url('/nasze-numery-telefonow').'">', $html);
        $this->assertSame(1, substr_count($html, '<h1'));

        // Ukrywanie numerów z ustawień książki: na stronie kontaktu zostaje sam adres e-mail osoby.
        $this->useLayout('team', ['phonebook_hide_numbers' => true]);
        $html = $this->get('/kontakt')->assertOk()->getContent();
        $this->assertStringNotContainsString('tel:+48500100200', $html);
        $this->assertStringContainsString('href="mailto:anna@example.test"', $html);
    }

    public function test_unknown_layout_falls_back_to_classic(): void
    {
        $this->useLayout('nie-ma-takiego');

        $this->get('/kontakt')->assertOk()->assertDontSee('Napisz e-mail');
    }

    public function test_correspondence_note_renders_once_per_page(): void
    {
        $this->useLayout('split', [
            'contact_correspondence_note' => 'Korespondencję prosimy kierować na adres biura.',
        ]);

        $response = $this->get('/kontakt')->assertOk()
            ->assertSee('Korespondencję prosimy kierować na adres biura.');

        $this->assertSame(1, substr_count($response->getContent(), 'Korespondencję prosimy kierować na adres biura.'));
    }
}
