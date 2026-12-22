<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\HeroSlide;
use App\Models\Category;
use App\Models\Page;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Support\Ready4it;
use Database\Seeders\Ready4itDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Szablon „ready4it”: rejestracja, strona główna, lista wydarzeń z kalendarzem i strona wydarzenia. */
class TemplateReady4itTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        // Ustawienia witryny są trzymane w pamięci klasy, więc trzeba je wyczyścić między testami.
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
        SiteSetting::current()->forceFill(['site_template' => 'ready4it', 'site_name' => 'Fundacja Ready4IT'])->save();
    }

    private function event(array $extra = []): Event
    {
        return Event::create($extra + ['title' => 'NextGenIT #10', 'slug' => 'nextgenit-10', 'lead' => 'Wieczór warsztatów.', 'type' => 'warsztat', 'mode' => 'stacjonarnie',
            'location' => 'Kraków', 'starts_at' => now()->addWeek()->setTime(17, 30), 'is_published' => true, 'contact_email' => 'info@example.org', 'registration_cta_label' => 'Zapisz się']);
    }

    public function test_szablon_jest_w_ustawieniach(): void
    {
        $this->assertArrayHasKey('ready4it', SiteSetting::SITE_TEMPLATES);
        $this->assertArrayHasKey('ready4it', SiteSetting::SITE_TEMPLATE_BRIEF);
        $this->assertContains('ready4it', config('editions.paid_templates'));
    }

    public function test_pusta_witryna_dziala(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('&lt;Ready<b>4IT</b>/&gt;', $html);
        $this->assertStringNotContainsString('class="r4-next"', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSame(1, substr_count($html, '--r4-night: #07102a'));
    }

    public function test_strona_glowna_ze_slajdem_najblizszym_wydarzeniem_i_dolacz(): void
    {
        HeroSlide::create(['title' => 'Rozpocznij drogę w IT', 'button_url' => '#projekty', 'button_label' => 'Zobacz projekty', 'order' => 1]);
        $this->event();
        $this->event(['title' => 'Dawny meetup', 'slug' => 'dawny', 'starts_at' => now()->subMonth()]);
        $this->event(['title' => 'Szkic meetupu', 'slug' => 'szkic', 'is_published' => false]);
        $join = Page::create(['title' => 'Dołącz do nas', 'slug' => 'dolacz-do-nas', 'type' => 'standard', 'is_published' => true]);
        Page::create(['title' => 'Zostań ambasadorem', 'slug' => 'ambasador', 'type' => 'standard', 'is_published' => true, 'parent_id' => $join->id]);

        $this->get('/')->assertOk()
            ->assertSee('Rozpocznij drogę w IT</h1>', false)
            ->assertSeeInOrder(['class="r4-next"', 'NextGenIT #10', 'Zapisy trwają', 'Zostań ambasadorem'], false)
            ->assertSee('Dawny meetup')->assertSee('Zakończone')
            ->assertDontSee('Szkic meetupu');
    }

    public function test_lista_i_strona_wydarzenia(): void
    {
        $event = $this->event(['description' => "## Program\n\nPierwszy wiersz\nDrugi <script>alert(1)</script>\n\n[zły](javascript:alert(2))"]);
        $event->faqs()->create(['question' => 'Czy jest dress code?', 'answer' => 'Nie.', 'order' => 1]);

        $this->get('/wydarzenia')->assertOk()->assertSee('r4Agenda(', false)->assertSee('NextGenIT #10');
        $html = $this->get('/wydarzenia/nextgenit-10')->assertOk()
            ->assertSee('<h2>Program</h2>', false)->assertSee('Czy jest dress code?')
            ->assertSee('mailto:info@example.org', false)->assertSee('"@type":"Event"', false)->getContent();
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringNotContainsString('javascript:alert(2)', $html);
    }

    public function test_zakonczone_wydarzenie_bez_zapisow(): void
    {
        $this->event(['starts_at' => now()->subWeek()]);

        $this->get('/wydarzenia/nextgenit-10')->assertOk()->assertSee('To wydarzenie już się odbyło')->assertDontSee('>Zapisz się<', false);
    }

    private function project(array $extra = []): Project
    {
        $category = Category::firstOrCreate(['slug' => 'projekty'], ['name' => 'Projekty']);

        return Project::create($extra + ['category_id' => $category->id, 'title' => 'NextGenIT', 'slug' => 'nextgenit', 'excerpt' => 'Meetupy dla uczniów.', 'content' => '<p>Praktyka i ludzie.</p>',
            'is_published' => true, 'is_completed' => false, 'order' => 1]);
    }

    public function test_projekty_maja_wlasny_widok(): void
    {
        SiteSetting::current()->forceFill(['projects_extras_enabled' => true, 'projects_stages_enabled' => true, 'projects_team_funding_enabled' => true])->save();
        $this->project([
            'metrics' => [['value' => '9', 'label' => 'spotkań']], 'faq' => [['q' => 'Ile to kosztuje?', 'a' => 'Nic.']],
            'stages' => [['title' => 'Start', 'state' => 'done', 'from' => '2026-01-10']], 'team' => [['name' => 'Jan Test', 'role' => 'Prowadzenie']],
            'testimonials' => [['text' => 'Polecam', 'author' => 'Ola']], 'custom_sections' => [['title' => 'Dojazd', 'content' => '<p>Tramwajem.</p>']],
            'funding' => ['sources' => [['name' => 'Miasto Kraków']], 'budget' => '5000 zł'], 'why' => 'Bo warto.',
        ]);
        $this->project(['title' => 'AGILE', 'slug' => 'agile', 'order' => 2]);

        $this->get('/')->assertOk()->assertSee('name="r4-projects"', false)->assertDontSee('class="r4-projects"', false);
        $this->get('/dzialania')->assertOk()->assertSee('class="r4-strip"', false)->assertSee('AGILE');
        $this->get('/dzialania/nextgenit')->assertOk()
            ->assertSeeInOrder(['Praktyka i ludzie.', 'Bo warto.', 'spotkań', 'Dojazd', '10 sty 2026', 'Polecam', 'Jan Test', 'Ile to kosztuje?', 'Miasto Kraków', 'Następny projekt', 'AGILE'])
            ->assertDontSee('5000 zł')->assertDontSee('proj-wrap', false);
    }

    public function test_belka_i_sciezka_strony(): void
    {
        Page::create(['title' => 'Networking', 'slug' => 'networking', 'type' => 'standard', 'is_published' => true, 'content' => '<p>Gra.</p>']);

        $html = $this->get('/networking')->assertOk()->assertSee('r4-crumbs', false)->assertSee('id="r4-a11y"', false)->getContent();
        $this->assertStringNotContainsString('border-b border-gray-200 bg-gray-50', $html);
        $this->assertSame(1, substr_count($html, 'aria-label="Ścieżka nawigacyjna"'));
    }

    public function test_menu_boczne_podstron(): void
    {
        $join = Page::create(['title' => 'Dołącz do nas', 'slug' => 'dolacz-do-nas', 'type' => 'standard', 'is_published' => true, 'content' => '<p>x</p>']);
        foreach (['Ambasador' => 'ambasador', 'Prelegent' => 'prelegent'] as $title => $slug) {
            Page::create(['title' => $title, 'slug' => $slug, 'type' => 'standard', 'is_published' => true, 'parent_id' => $join->id, 'content' => '<p>x</p>']);
        }

        $html = $this->get('/prelegent')->assertOk()->assertSee('class="r4-side r4-dark r4-scope"', false)->assertSee('r4-page-grid')->getContent();
        $this->assertMatchesRegularExpression('~r4-side-title">\s*<a href="[^"]*/dolacz-do-nas">Dołącz do nas</a>~', $html);
        $this->assertMatchesRegularExpression('~/prelegent"\s+aria-current="page"\s*>Prelegent~', $html);
        $this->assertStringNotContainsString('tracking-widest', $html);
        // Treść w jednej kolumnie obok menu: rozpiętość na trzy kolumny zrzucała ją pod panel.
        $this->assertStringNotContainsString('lg:col-span-3', $html);
    }

    public function test_mapa_strony_buduje_sie_z_tresci(): void
    {
        $this->get('/mapa-strony')->assertOk()->assertDontSee('>Wydarzenia</a>', false)->assertDontSee('>Praca</a>', false)->assertDontSee('>Projekty</a>', false);

        $this->event();
        $this->project();
        Page::create(['title' => 'Networking', 'slug' => 'networking', 'type' => 'standard', 'is_published' => true]);

        $this->get('/mapa-strony')->assertOk()
            ->assertSeeInOrder(['>Projekty</a>', '>Wydarzenia</a>', '>Networking</a>', '>NextGenIT</a>', '>NextGenIT #10</a>'], false)
            ->assertDontSee('>Praca</a>', false);
        $this->get('/sitemap.xml')->assertOk()->assertSee('/wydarzenia/nextgenit-10')->assertSee('/networking');
    }

    public function test_wspolna_mapa_pomija_puste_dzialy(): void
    {
        SiteSetting::current()->forceFill(['site_template' => 'default'])->save();
        $this->get('/mapa-strony')->assertOk()->assertDontSee('Oferty pracy i współpracy')->assertSee('Adres, telefon, formularz');
    }

    public function test_kontakt_ma_wlasny_uklad(): void
    {
        SiteSetting::current()->forceFill(['contact_email' => 'info@example.org', 'contact_address' => 'ul. Testowa 1', 'contact_city' => 'Kraków', 'krs_number' => '0000999999'])->save();

        $html = $this->get('/kontakt')->assertOk()->assertSee('Porozmawiajmy</h1>', false)->assertSee('ul. Testowa 1')->assertSee('0000999999')
            ->assertSee('class="r4-form scroll-mt-24"', false)->getContent();
        $form = substr($html, strpos($html, 'id="formularz"'), strpos($html, 'r4-contact-side') - strpos($html, 'id="formularz"'));
        $this->assertStringContainsString('<form', $form);
        $this->assertStringContainsString('_token', $form);
        $this->assertStringNotContainsString('rounded-2xl border border-gray-200 bg-gray-50', $html);
    }

    public function test_strona_wydarzen(): void
    {
        $this->get('/wydarzenia')->assertOk()->assertSee('Kolejny termin ogłosimy wkrótce')->assertDontSee('r4Agenda(', false);

        $this->event();
        $this->event(['title' => 'Dawny meetup', 'slug' => 'dawny', 'starts_at' => now()->subMonth()]);
        $html = $this->get('/wydarzenia')->assertOk()
            ->assertSeeInOrder(['<h1>Wydarzenia</h1>', 'NextGenIT #10', 'Program i szczegóły', 'r4Agenda(', 'class="r4-cal"', 'Za nami', 'Dawny meetup'], false)->getContent();
        $this->assertSame(1, substr_count($html, 'window.r4Agenda = '));
        $this->assertSame(1, substr_count($html, 'class="r4-cal"'));
        $this->assertStringNotContainsString('aria-label="Pokaż cykl"', $html);
        $this->get('/')->assertOk()->assertSee('class="r4-cal"', false)->assertSee('window.r4Agenda = ', false);
    }

    public function test_pasek_cookies_ma_rowne_przyciski(): void
    {
        $html = $this->get('/')->assertOk()->assertSee('r4-cookies r4-dark', false)->getContent();
        $this->assertMatchesRegularExpression('~data-cookie-accept\s+class="r4-btn"~', $html);
        $this->assertMatchesRegularExpression('~data-cookie-reject\s+class="r4-btn"~', $html);
    }

    public function test_opis_zachowuje_wiersze(): void
    {
        $this->assertStringContainsString('<br>', Ready4it::richText("Raz\nDwa"));
    }

    public function test_seeder_demo_mozna_uruchomic_dwa_razy(): void
    {
        $this->seed(Ready4itDemoSeeder::class);
        $this->seed(Ready4itDemoSeeder::class);

        $this->assertSame(4, Ready4it::projects(6)->count());
        $this->get('/')->assertOk()->assertSee('AGILE pod Wawelem')->assertSee('Urszula Zemlińska-Sikora');
        $this->get('/mapa-strony')->assertOk()->assertDontSee('FEER')->assertSee('Zostań ambasadorem');
        foreach (['/wydarzenia', '/wydarzenia/nextgenit-9-pega', '/dzialania', '/dzialania/nextgenit', '/o-nas', '/zostan-ambasadorem', '/networking', '/kontakt'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
