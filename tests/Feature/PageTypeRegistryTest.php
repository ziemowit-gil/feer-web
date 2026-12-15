<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use App\PageTypes\PageType;
use App\PageTypes\PageTypeRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

/**
 * Rejestr typów stron (app/PageTypes): odtwarza dawne stałe Page::TYPES,
 * TYPE_GROUPS, TYPE_ICONS, TYPE_DATA_TYPES, a nowy typ = jedna klasa + widoki,
 * bez zmian w modelu Page, kontrolerze i widokach wspólnych.
 */
class PageTypeRegistryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();
    }

    protected function tearDown(): void
    {
        PageTypeRegistry::reset();
        parent::tearDown();
    }

    public function test_registry_reproduces_previous_type_constants(): void
    {
        $this->assertSame([
            'standard' => 'Standardowa',
            'event' => 'Wydarzenie',
            'schedule' => 'Harmonogram zajęć / spotkań',
            'about' => 'O organizacji',
            'faq' => 'FAQ (pytania i odpowiedzi)',
            'training_institution' => 'Instytucja szkoleniowa',
            'bip_move' => 'Przeniesiono do BIP',
            'internal' => 'Wewnętrzna (dostęp ograniczony)',
            'internal_hub' => 'Strefa współpracownika (wewnętrzny panel: komunikaty i odnośniki)',
            'links_hub' => 'Strona z kafelkami — metro (publiczne linki do działów)',
            'tiles_grid' => 'Siatka kafelków + treść (kafelki z ikonami, treść nad lub pod nimi, boczne menu)',
            'wspolpraca' => 'Współpraca z FEER (partnerstwo, sektory, formy, CTA)',
            'legacy' => 'Prezentacja tego, co było',
            'brand_assets' => 'Marka — identyfikacja wizualna (pliki do pobrania)',
            'about_person' => 'O organizacji — osoba',
            'contact' => 'Kontakt (dane, formularz i podstrony: spotkania, przesyłki, rachunki, oddziały, książka)',
            'contact_book' => 'Kontakt — książka (kto, numer komórkowy i w jakiej sprawie dzwonić)',
            'form_page' => 'Formularz (wstęp, formularz, co przygotować, co dalej)',
            'phone_book' => 'Książka telefoniczna (kto, numer komórkowy i w jakiej sprawie się kontaktować)',
            'service' => 'Oferta / usługa (korzyści, dla kogo, jak działamy, CTA)',
            'guide' => 'Poradnik krok po kroku (numerowane kroki, wymagania, podsumowanie)',
            'glossary' => 'Słownik pojęć (hasła z definicjami i indeksem liter)',
            'case_study' => 'Studium przypadku (wyzwanie, rozwiązanie, efekty, cytat)',
            'pricing' => 'Cennik i opłaty (karty cen, zasady płatności)',
            'training_offer' => 'Szkolenie (program, terminy, cena, trener, zapisy)',
            'training_catalog' => 'Katalog szkoleń (lista szkoleń z podstron, slider wyróżnionych)',
            'trainer_profile' => 'Trener (specjalizacje, kwalifikacje, prowadzone szkolenia)',
            'training_accreditations' => 'Akredytacje i jakość kształcenia (wpisy, certyfikaty, wyniki ankiet)',
            'training_participants' => 'Dla uczestników szkoleń (aktualności, najważniejsze linki i dokumenty)',
            'team' => 'Zespół (osoby z rolą i krótkim opisem)',
            'documents' => 'Dokumenty (grupy odnośników do plików i stron)',
            'regulation' => 'Regulamin lub dokument (data obowiązywania, spis treści)',
            // Doktypy jak w TYPO3: skrót i folder systemowy (2026-11-20).
            'shortcut' => 'Skrót (przenosi do pierwszej podstrony albo wskazanej strony)',
            'redirect' => 'Przekierowanie (strona przenosi na inny adres)',
            'menu_link' => 'Własny link w menu (pozycja prowadzi pod wskazany adres)',
            'menu_heading' => 'Nagłówek w menu (grupuje podstrony, bez własnej treści)',
            'sys_folder' => 'Folder systemowy (porządkuje strony w panelu, niewidoczny na stronie)',
            'reports' => 'Sprawozdania roczne (tabela z modułu Sprawozdania — np. do BIP)',
            'partners' => 'Partnerzy i sponsorzy (logotypy w grupach, z modułu Partnerzy lub własne)',
            'recruitment' => 'Rekrutacja do projektu (status naboru, terminy, kryteria, dokumenty, zgłoszenie)',
            'tender' => 'Zapytanie ofertowe (zasada konkurencyjności: termin ofert, warunki, kryteria, zmiany, wynik)',
            'tyflo_consultations' => 'Konsultacje tyflo (opis, konsultanci, zgłoszenie i harmonogram terminów)',
            'tyflo_trainings' => 'Szkolenia tyflo (program, prowadzący, wymagania, zgłoszenie i harmonogram terminów)',
            'intro' => 'Intro (pełnoekranowy wybór z dwóch części serwisu, bez menu i stopki)',
            'campaign' => 'Kampania (strona docelowa: jeden cel, korzyści, opinie, formularz, bez menu)',
            'timeline' => 'Oś czasu (historia: lata z wydarzeniami, zdjęciami i linkami)',
        ], Page::types());

        $this->assertSame([
            'Treść i informacja' => ['standard', 'faq', 'glossary', 'guide', 'documents', 'regulation'],
            'Oferta i edukacja' => ['service', 'pricing', 'case_study', 'training_institution', 'recruitment', 'tyflo_consultations', 'tyflo_trainings', 'training_offer', 'training_catalog', 'trainer_profile', 'training_accreditations', 'training_participants', 'campaign'],
            'Organizacja' => ['about', 'about_person', 'team', 'wspolpraca', 'legacy', 'brand_assets', 'reports', 'partners', 'tender', 'timeline'],
            'Kafelki i nawigacja' => ['links_hub', 'tiles_grid', 'intro'],
            // Dawny typ „Książka telefoniczna” (phone_book) jest wycofany z wyboru — zastąpił go „Kontakt — książka” z modułu Kontakt.
            'Kontakt i wydarzenia' => ['contact', 'contact_book', 'form_page', 'event', 'schedule'],
            'Wewnętrzne i przekierowania' => ['internal', 'internal_hub', 'bip_move', 'shortcut', 'redirect', 'menu_link', 'menu_heading', 'sys_folder'],
        ], Page::typeGroups());

        // Dawne TYPE_ICONS + ikona instytucji szkoleniowej (wcześniej tylko w drzewie stron).
        $icons = Page::typeIcons();
        ksort($icons);
        $expected = [
            'pricing' => 'fa-coins', 'team' => 'fa-people-group', 'documents' => 'fa-folder-open', 'regulation' => 'fa-scale-balanced', 'redirect' => 'fa-share', 'menu_link' => 'fa-link', 'menu_heading' => 'fa-heading', 'shortcut' => 'fa-diamond-turn-right', 'sys_folder' => 'fa-box-archive', 'reports' => 'fa-file-invoice', 'partners' => 'fa-handshake',
            'recruitment' => 'fa-user-plus', 'tyflo_consultations' => 'fa-eye-low-vision', 'tyflo_trainings' => 'fa-chalkboard-user', 'tender' => 'fa-file-signature', 'service' => 'fa-briefcase', 'guide' => 'fa-list-ol', 'glossary' => 'fa-book', 'case_study' => 'fa-chart-line',
            'faq' => 'fa-circle-question', 'event' => 'fa-calendar', 'schedule' => 'fa-calendar-days', 'links_hub' => 'fa-table-cells-large',
            'tiles_grid' => 'fa-table-cells', 'internal' => 'fa-lock', 'internal_hub' => 'fa-user-lock', 'bip_move' => 'fa-landmark',
            'about' => 'fa-building', 'contact' => 'fa-envelope', 'wspolpraca' => 'fa-handshake', 'brand_assets' => 'fa-palette', 'legacy' => 'fa-clock-rotate-left',
            'training_institution' => 'fa-graduation-cap', 'form_page' => 'fa-pen-to-square', 'phone_book' => 'fa-address-book', 'contact_book' => 'fa-address-book',
            'training_offer' => 'fa-chalkboard-user', 'training_catalog' => 'fa-graduation-cap', 'trainer_profile' => 'fa-user-tie', 'training_accreditations' => 'fa-award', 'training_participants' => 'fa-user-graduate', 'intro' => 'fa-table-columns', 'campaign' => 'fa-bullhorn', 'timeline' => 'fa-timeline',
        ];
        ksort($expected);
        $this->assertSame($expected, $icons);

        $this->assertSame(
            ['contact_book', 'form_page', 'phone_book', 'service', 'guide', 'glossary', 'case_study', 'pricing', 'training_offer', 'training_catalog', 'trainer_profile', 'training_accreditations', 'training_participants', 'team', 'documents', 'regulation', 'shortcut', 'redirect', 'menu_link', 'reports', 'partners', 'recruitment', 'tender', 'tyflo_consultations', 'tyflo_trainings', 'intro', 'campaign', 'timeline'],
            Page::typeDataTypes(),
        );

        // Układ standardowy mają tylko strona standardowa i wewnętrzna (oraz typy spoza rejestru).
        $standard = array_keys(array_filter(PageTypeRegistry::all(), fn (PageType $t) => $t->standardLayout()));
        $this->assertSame(['standard', 'internal'], $standard);
        $this->assertTrue((new Page(['type' => 'nieznany']))->usesStandardLayout());

        $listKeys = PageTypeRegistry::listKeys();
        sort($listKeys);
        $this->assertSame(['accreditations', 'audience', 'benefits', 'bonus', 'consultants', 'contacts', 'criteria', 'docs', 'editions', 'faq', 'intro_logos', 'links', 'members', 'notices', 'outcomes', 'partner_groups', 'partners', 'price_rows', 'program', 'qualifications', 'quality_stats', 'rec_faq', 'requirements', 'results', 'slots', 'specializations', 'steps', 'terms', 'testimonials', 'tl_items', 'trainers', 'tt_program', 'versions'], $listKeys);

        // Każdy typ `type_data` ma widok publiczny i sekcję pól w panelu, które istnieją.
        foreach (PageTypeRegistry::all() as $key => $type) {
            if ($type->usesTypeData()) {
                $this->assertTrue(View::exists($type->frontView()), "Brak widoku publicznego typu {$key}");
                $this->assertTrue(View::exists($type->adminView()), "Brak sekcji pól typu {$key}");
                $this->assertNotEmpty($type->rules(), "Typ {$key} nie ma reguł type_data");
            } else {
                $this->assertNull($type->frontView());
                $this->assertNull($type->adminView());
            }
        }
    }

    public function test_new_type_is_a_single_class_without_touching_page_or_controller(): void
    {
        View::addNamespace('pagetype-fixture', base_path('tests/fixtures/page-types/views'));
        PageTypeRegistry::register(new class extends PageType
        {
            public function key(): string { return 'fixture_type'; }

            public function label(): string { return 'Typ testowy (tylko w testach)'; }

            public function group(): string { return 'Treść i informacja'; }

            public function order(): int { return 1000; }

            public function icon(): ?string { return 'fa-flask'; }

            public function usesTypeData(): bool { return true; }

            public function rules(): array
            {
                return [
                    'type_data.fixture_note' => ['nullable', 'string', 'max:20'],
                    'type_data.fixture_rows' => ['nullable', 'array'],
                    'type_data.fixture_rows.*.text' => ['nullable', 'string', 'max:100'],
                ];
            }

            public function listKeys(): array { return ['fixture_rows']; }

            public function frontView(): ?string { return 'pagetype-fixture::front'; }

            public function adminView(): ?string { return 'pagetype-fixture::admin'; }
        });

        $this->assertSame('Typ testowy (tylko w testach)', Page::types()['fixture_type']);
        $this->assertContains('fixture_type', Page::typeGroups()['Treść i informacja']);
        $this->assertContains('fixture_type', Page::typeDataTypes());
        $this->assertSame('fa-flask', Page::typeIcons()['fixture_type']);

        $page = Page::create(['title' => 'Strona testowa', 'slug' => 'typ-testowy', 'type' => 'fixture_type', 'is_published' => true]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        // Panel: typ w wyborze typu i sekcja pól typu w formularzu.
        $this->actingAs($admin)->get(route('admin.podstrony.edit', $page))->assertOk()
            ->assertSee('<option value="fixture_type" selected>', false)
            ->assertSee('data-type-fields="fixture_type"', false)
            ->assertSee('name="type_data[fixture_note]"', false)
            ->assertSee('name="type_data[fixture_rows][__INDEX__][text]"', false);

        // Zapis: reguły typu walidują, pola zapisują się w type_data, pola spoza reguł odpadają.
        $payload = ['title' => 'Strona testowa', 'slug' => 'typ-testowy', 'type' => 'fixture_type', 'parent_id' => '', 'is_published' => '1'];
        $this->actingAs($admin)->put(route('admin.podstrony.update', $page), $payload + [
            'type_data' => ['fixture_note' => str_repeat('x', 21)],
        ])->assertSessionHasErrors('type_data.fixture_note');

        $this->actingAs($admin)->put(route('admin.podstrony.update', $page), $payload + [
            'type_data' => [
                'fixture_note' => 'Działa bez zmian',
                'fixture_rows' => [['text' => 'Pierwszy'], ['text' => '  ']],
                'undeclared' => 'odrzucone',
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $page->refresh();
        $this->assertSame('Działa bez zmian', $page->type_data['fixture_note']);
        $this->assertArrayNotHasKey('undeclared', $page->type_data);
        // listKeys(): puste wiersze usuwa Page::typeData().
        $this->assertSame([['text' => 'Pierwszy']], $page->typeData()['fixture_rows']);
        $this->assertFalse($page->usesStandardLayout());

        // Strona publiczna: widok wskazany przez frontView().
        auth()->logout();
        $this->get('/typ-testowy')->assertOk()
            ->assertSee('data-fixture-front', false)
            ->assertSee('Notatka: Działa bez zmian')
            ->assertSee('Wiersze: 1');
    }
}
