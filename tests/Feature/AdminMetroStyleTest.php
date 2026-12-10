<?php

namespace Tests\Feature;

use App\Models\AccessibilityReport;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\AdminMetro;
use App\Support\Color;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Alternatywny styl panelu „Metro” (Mój profil → Wygląd panelu): wybór, motyw, pulpit z kaflami i kontrast. */
class AdminMetroStyleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
    }

    private function metroAdmin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_scheme' => 'metro']);
    }

    public function test_metro_jest_na_liscie_stylow_i_mozna_go_wybrac_w_profilu(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->get(route('profile.edit'))->assertOk()
            ->assertSee('name="admin_scheme" value="metro"', false)
            ->assertSee('Alternatywny styl wzorowany na Metro UI');

        $this->actingAs($admin)->patch(route('profile.scheme'), ['admin_scheme' => 'metro'])
            ->assertRedirect(route('profile.edit').'#wyglad-panelu')
            ->assertSessionHas('status', 'Schemat kolorów panelu: Metro.');
        $this->assertSame('metro', $admin->fresh()->adminScheme());
    }

    public function test_admin_ustawia_metro_innej_osobie_w_edycji_uzytkownika(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $editor = User::factory()->create(['role' => User::ROLE_CONTENT_EDITOR]);

        $this->actingAs($admin)->get(route('admin.uzytkownicy.edit', $editor))->assertOk()
            ->assertSee('Metro — Alternatywny styl', false);

        $this->actingAs($admin)->put(route('admin.uzytkownicy.update', $editor), [
            'name' => $editor->name, 'email' => $editor->email, 'role' => $editor->role, 'admin_scheme' => 'metro',
        ])->assertSessionHasNoErrors();
        $this->assertSame('metro', $editor->fresh()->adminScheme());
    }

    public function test_panel_w_stylu_metro_ma_klase_motyw_i_kroj_naglowkow(): void
    {
        $html = $this->actingAs($this->metroAdmin())->get(route('admin.podstrony.index'))->assertOk()->getContent();

        // Wspólny markup z motywem Joomla (klasa admin-joomla zostaje), plus klasa stylu Metro i jego arkusz.
        $this->assertStringContainsString('<body data-scheme="metro" class="admin-joomla admin-metro nav-top flex', $html);
        $this->assertStringContainsString('body.admin-metro {', $html);
        $this->assertStringContainsString('--m-radius: 0;', $html);
        $this->assertStringContainsString('family=Montserrat:wght@300;400;600;700', $html);
        // Płasko: bez zaokrągleń i cieni, pola z obrysem 2 px, fokus w kolorze akcentu, cel dotyku 44 px.
        $this->assertStringContainsString('border-radius: var(--m-radius)', $html);
        $this->assertStringContainsString('border: 2px solid var(--m-line-strong)', $html);
        $this->assertStringContainsString('min-height: 2.75rem', $html);
        $this->assertStringContainsString('.tm-head:focus-visible { outline: 3px solid var(--m-focus)', $html);
        // Ruch wyłączony przy prefers-reduced-motion i czytelne tryby kontrastu.
        $this->assertStringContainsString('@media (prefers-reduced-motion: reduce)', $html);
        $this->assertStringContainsString('html.contrast-bw .admin-metro', $html);
        // Menu: w Metro na szerokim ekranie u góry (mega menu), pasek boczny zostaje jako szuflada na telefon.
        $this->assertStringContainsString('admin-metro nav-top flex', $html);
        $this->assertStringContainsString('<nav id="mt-nav" class="mt-nav" aria-label="Menu panelu"', $html);
        $this->assertStringContainsString('id="admin-sidebar"', $html);
    }

    public function test_metro_ma_gorne_mega_menu_z_kaflami_pozycji(): void
    {
        $html = $this->actingAs($this->metroAdmin())->get(route('admin.ustawienia.edit', ['tab' => 'maintenance']))->assertOk()->getContent();
        $nav = substr($html, strpos($html, '<nav id="mt-nav"'));
        $nav = substr($nav, 0, strpos($nav, '</nav>'));

        // Grupy w pasku jako przyciski „disclosure”, panel każdej grupy zaraz za jej przyciskiem (kolejność fokusu = wzrok).
        $groups = preg_match_all('/class="mt-group[ "]/', $nav);
        $this->assertGreaterThanOrEqual(4, $groups);
        $this->assertSame($groups, substr_count($nav, 'class="mt-mega"'));
        $this->assertMatchesRegularExpression('/id="mt-btn-(\w+)"[^>]*aria-controls="mt-panel-\1">.*?<div id="mt-panel-\1" class="mt-mega"/s', $nav);
        $this->assertStringContainsString('@keydown.escape="close(true)"', $nav);

        // Bieżąca grupa (Ustawienia) i pozycja (Serwis): kreska pod grupą + „tu jesteś”, kafel w akcencie z aria-current.
        $this->assertSame(1, substr_count($nav, 'class="mt-group is-current'));
        $this->assertStringContainsString('<span class="sr-only"> (tu jesteś)</span>', $nav);
        $this->assertMatchesRegularExpression('/class="mt-tile is-current[^"]*"\s+aria-current="page"/', $nav);
        $this->assertGreaterThan(10, substr_count($nav, 'class="mt-tile'));
        $this->assertStringContainsString('class="mt-block-title"', $nav);

        // Skróty (szukaj w menu, ulubione, ostatnio otwarte), konto; bez powtórzonych id względem menu bocznego.
        $this->assertStringContainsString('id="mt-search"', $nav);
        $this->assertStringContainsString('x-data="navQuick(', $nav);
        $this->assertStringContainsString('id="mt-panel-konto"', $nav);
        $this->assertStringContainsString('Profil i hasło', $nav);
        preg_match_all('/\sid="([A-Za-z][\w:.-]*)"/', $html, $ids);
        $this->assertSame([], array_keys(array_filter(array_count_values($ids[1]), fn ($n) => $n > 1)), 'powtórzone id');

        // Style: na szerokim ekranie pasek boczny znika, menu przyklejone, pozycje grupy jako zwarta lista z ikoną i nazwą.
        $this->assertStringContainsString('body.nav-top .admin-sidebar { display: none !important; }', $html);
        $this->assertStringContainsString('.admin-metro .mt-tiles { display: flex; flex-direction: column;', $html);
        $this->assertStringContainsString('grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr))', $html);
        $this->assertStringContainsString('align-items: center; gap: .625rem; min-height: 2.5rem;', $html);
        $this->assertStringNotContainsString('min-height: 5.5rem', $html);
        // Podpozycje wcięte pod pozycją nadrzędną.
        $this->assertStringContainsString('.admin-metro .mt-children { display: flex; flex-direction: column; margin: 0 0 .25rem 2.375rem;', $html);
        $this->assertStringContainsString('class="mt-cell has-children"', $nav);
        $this->assertStringContainsString("topActive() { return this.topNav && window.matchMedia('(min-width: 1024px)').matches; }", $html);

        // Profil mówi, że wybór „Wysuwane / Rozwijane” nie działa przy Metro.
        $this->actingAs($this->metroAdmin())->get(route('profile.edit'))->assertOk()->assertSee('data-nav-tiles-note', false);
    }

    public function test_zakladki_stron_w_metro_maja_odstep_i_aktywna_w_kolorze_marki(): void
    {
        $html = $this->actingAs($this->metroAdmin())->get(route('admin.podstrony.index'))->assertOk()->getContent();

        // Zakładki w osobnym kontenerze z odstępem (wcześniej „Strony”, „Lista stron”, „Osoby” sklejały się w jeden ciąg)
        $this->assertStringContainsString('class="content-tabs"', $html);
        $this->assertStringContainsString('.content-tabs { gap: 2px !important;', $html);
        // Każda zakładka ma boczny odstęp i aktywna ma tło marki z tekstem --m-accent-fg
        $this->assertStringContainsString('padding: .625rem 1.125rem !important', $html);
        $this->assertStringContainsString('a[aria-current="page"] { background: var(--m-accent); color: var(--m-accent-fg);', $html);
        $this->assertStringNotContainsString('padding: .5rem 0 !important; border-bottom-width: 3px', $html);
    }

    public function test_naglowek_stron_to_jeden_blok_zakladki_z_glowna_akcja_i_pasek_narzedzi_pod_spodem(): void
    {
        $html = $this->actingAs($this->metroAdmin())->get(route('admin.podstrony.index'))->assertOk()->getContent();

        $head = strpos($html, 'class="content-head"');
        $row = strpos($html, 'class="content-head-row', $head);
        $tabs = strpos($html, 'class="content-tabs"', $row);
        $primary = strpos($html, 'class="content-head-primary"', $tabs);
        $toolbar = strpos($html, 'class="content-toolbar', $primary);
        $this->assertNotFalse($head);
        $this->assertTrue($row && $tabs && $primary && $toolbar, 'Kolejność: rząd zakładek → główna akcja → pasek narzędzi');

        // „Dodaj stronę” w rzędzie zakładek, Kosz i Eksport w pasku narzędzi
        $this->assertMatchesRegularExpression('/Dodaj (pod)?stronę/u', substr($html, $primary, $toolbar - $primary));
        $toolbarHtml = substr($html, $toolbar, 6000);
        $this->assertStringContainsString('Kosz', $toolbarHtml);
        $this->assertStringContainsString('Eksport CSV', $toolbarHtml);
        $this->assertDoesNotMatchRegularExpression('/Dodaj (pod)?stronę/u', $toolbarHtml);
    }

    public function test_ikony_w_przyciskach_i_na_pasku_menu_sa_subtelne(): void
    {
        $html = $this->actingAs($this->metroAdmin())->get(route('admin.podstrony.index'))->assertOk()->getContent();

        // Pasek menu: mniejsze, przygaszone ikony, po najechaniu w kolorze napisu
        $this->assertStringContainsString(':is(.mt-group, .mt-tool) > i { font-size: .875rem; color: #b8b8b2;', $html);
        $this->assertStringContainsString(':is(.mt-group, .mt-tool):is(:hover, :focus-visible, .is-open) > i { color: inherit; }', $html);
        // Przyciski w treści i zakładki: ikony w --m-muted
        $this->assertStringContainsString('> i.fa-solid:not([class*="text-"]) { font-size: .8125rem; color: var(--m-muted);', $html);
        $this->assertStringContainsString('.content-nav a > i { font-size: .8125rem; color: var(--m-muted); }', $html);
        // Kontrast przygaszonej ikony na pasku (tło #1d1d1a i najechane #34342f) ≥ 3:1
        $this->assertGreaterThanOrEqual(3, \App\Support\Color::contrast('#b8b8b2', '#34342f'));
    }

    public function test_karta_strony_ma_lekkie_akcje_i_usun_po_prawej(): void
    {
        $html = $this->actingAs($this->metroAdmin())->get(route('admin.podstrony.index'))->assertOk()->getContent();

        $start = strpos($html, 'aria-label="Szybkie akcje strony"');
        $this->assertNotFalse($start);
        $actions = substr($html, $start, 4000);
        // Akcje bez obrysu (tło dopiero po najechaniu), „Usuń” odsunięte na prawo
        $this->assertStringContainsString('hover:bg-gray-100 hover:text-brand-dark', $actions);
        $this->assertStringNotContainsString('border border-gray-200 bg-white', $actions);
        // „Przenieś w drzewie” jako rozwijany link jak „Więcej o stronie”
        $this->assertMatchesRegularExpression('/fa-chevron-down text-\[10px\]" aria-hidden="true"><\/i> Przenieś w drzewie/u', $html);
    }

    public function test_inne_style_panelu_maja_dawne_menu_z_naglowkami_grup(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_scheme' => 'krem']);
        $html = $this->actingAs($admin)->get(route('admin.podstrony.index'))->assertOk()->getContent();

        $this->assertStringContainsString('class="admin-sidebar nav-style-flyout fixed', $html);
        $this->assertStringNotContainsString('<nav id="mt-nav"', $html);
        $this->assertStringNotContainsString(' nav-top ', $html);
        $this->assertStringContainsString('x-show="fly && $store.adminNav.flyout()"', $html);
        $this->actingAs($admin)->get(route('profile.edit'))->assertOk()->assertDontSee('data-nav-tiles-note', false);
    }

    public function test_pulpit_metro_to_kafle_na_dzis_i_utworz_zamiast_klasycznego_ukladu(): void
    {
        $html = $this->actingAs($this->metroAdmin())->get(route('admin.dashboard'))->assertOk()->getContent();

        foreach (['mt-today' => 'Na dziś', 'mt-create' => 'Utwórz'] as $id => $title) {
            $this->assertMatchesRegularExpression('~<h2 id="'.$id.'" class="metro-group-title">'.preg_quote($title, '~').'</h2>~u', $html, "Brak grupy kafli: $title");
        }
        $this->assertStringContainsString('href="'.route('admin.newsy.create').'" class="metro-tile" data-tone="brand"', $html);
        $this->assertStringContainsString('<span class="sr-only">Utwórz: </span>', $html);
        // Pulpit jest prosty: bez kafli modułów, liczników i klasycznych kafli Joomla (menu boczne zastępuje skróty do modułów).
        foreach (['mt-group-', 'mt-stats', 'class="j-tile', 'id="dash-stats"', 'id="dash-tiles"', 'Panel sterowania', 'Zawartość serwisu'] as $gone) {
            $this->assertStringNotContainsString($gone, $html, $gone);
        }
    }

    public function test_pulpit_metro_bez_spraw_do_decyzji_pokazuje_kafel_komunikat(): void
    {
        // Bez spraw do decyzji: kafel-komunikat „Wszystko załatwione” (role=status), nie link.
        $html = $this->actingAs($this->metroAdmin())->get(route('admin.dashboard'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('~<p class="metro-tile" data-tone="paper" role="status">~', $html);
        $this->assertStringContainsString('Wszystko załatwione', $html);
        $this->assertStringNotContainsString('class="metro-tile metro-tile--count" data-tone="amber"', $html);
    }

    public function test_pulpit_metro_pokazuje_pilna_sprawe_jako_kafel_z_licznikiem(): void
    {
        $admin = $this->metroAdmin();
        AccessibilityReport::create(['email' => 'anna@example.com', 'message' => 'Bariera.']);
        AccessibilityReport::create(['email' => 'jan@example.com', 'message' => 'Druga bariera.']);

        $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('~<a href="'.preg_quote(route('admin.zgloszenia-barier.index'), '~').'" class="metro-tile metro-tile--count" data-tone="amber">\s*<span class="metro-tile-count">2</span>~u', $html);
        $this->assertStringContainsString('Nowe zgłoszenia barier', $html);
        $this->assertStringNotContainsString('Wszystko załatwione', $html);
    }

    public function test_koordynator_w_metro_ma_kafle_utworz_tylko_ze_swojego_zakresu(): void
    {
        $coordinator = User::factory()->create(['role' => User::ROLE_COORDINATOR, 'admin_scheme' => 'metro']);

        $html = $this->actingAs($coordinator)->get(route('admin.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('href="'.route('admin.wydarzenia.create').'" class="metro-tile" data-tone="brand"', $html);
        $this->assertStringNotContainsString('href="'.route('admin.newsy.create').'" class="metro-tile', $html);
        $this->assertStringNotContainsString('href="'.route('admin.podstrony.create').'" class="metro-tile', $html);
    }

    #[DataProvider('widokiPanelu')]
    public function test_typowe_widoki_panelu_renderuja_sie_w_stylu_metro(string $route): void
    {
        // Lista, formularz i ustawienia: ten sam layout, więc wystarczy, że renderuje się bez błędu i z klasą stylu.
        $html = $this->actingAs($this->metroAdmin())->get(route($route))->assertOk()->getContent();

        $this->assertStringContainsString('<body data-scheme="metro" class="admin-joomla admin-metro nav-top flex', $html, $route);
        $this->assertStringContainsString('id="admin-sidebar"', $html, $route);
        $this->assertStringContainsString('<h1 class="j-title', $html, $route);
    }

    public static function widokiPanelu(): array
    {
        return [
            'lista aktualności' => ['admin.newsy.index'],
            'formularz użytkownika' => ['admin.uzytkownicy.create'],
            'formularz wydarzenia' => ['admin.wydarzenia.create'],
            'lista stron' => ['admin.podstrony.index'],
            'lista działań' => ['admin.projekty.index'],
            'lista wydarzeń' => ['admin.wydarzenia.index'],
            'użytkownicy' => ['admin.uzytkownicy.index'],
            'ustawienia' => ['admin.ustawienia.edit'],
            'menu nawigacji (zakładki)' => ['admin.pozycje-menu.index'],
            'multimedia' => ['admin.multimedia.index'],
        ];
    }

    public function test_pozostale_schematy_zostaja_bez_stylu_metro(): void
    {
        foreach (['krem', 'szary', 'niebieski', 'szalwia', 'pierwotny'] as $scheme) {
            $user = User::factory()->create(['role' => User::ROLE_ADMIN, 'admin_scheme' => $scheme]);
            $html = $this->actingAs($user)->get(route('admin.dashboard'))->assertOk()->getContent();

            $this->assertStringContainsString('<body data-scheme="'.$scheme.'" class="admin-joomla flex', $html, $scheme);
            $this->assertStringNotContainsString('admin-metro', $html, $scheme);
            $this->assertStringNotContainsString('metro-tile', $html, $scheme);
            $this->assertStringNotContainsString('family=Montserrat', $html, $scheme);
            $this->assertStringContainsString('id="dash-attention"', $html, $scheme);
            $this->assertStringContainsString('id="dash-create-menu"', $html, $scheme);
        }
    }

    #[DataProvider('kolorMarki')]
    public function test_kafle_maja_kontrast_co_najmniej_4_5_w_kazdym_stanie(string $brand): void
    {
        $tones = AdminMetro::tones($brand);

        $this->assertSame(['brand', 'amber', 'paper'], array_keys($tones));
        foreach ($tones as $name => $tone) {
            foreach (['bg' => 'normalny', 'hover' => 'najechany', 'active' => 'wciśnięty'] as $state => $label) {
                $ratio = Color::contrast($tone[$state], $tone['fg']);
                $this->assertGreaterThanOrEqual(4.5, $ratio, "Ton {$name} ({$label}, marka {$brand}): kontrast {$ratio}:1");
            }
        }
    }

    public function test_niepoprawny_kolor_marki_daje_domyslne_kafle(): void
    {
        $tones = AdminMetro::tones('nie-kolor');

        // Domyślna marka FEER (#1e6dff) przyciemniona dokładnie tyle, by biały tekst miał ≥ 4,5:1.
        $this->assertSame('#1d68f2', $tones['brand']['bg']);
        $this->assertSame('#ffffff', $tones['brand']['fg']);
        foreach ($tones as $tone) {
            foreach (['bg', 'fg', 'hover', 'active'] as $key) {
                $this->assertTrue(Color::isValid($tone[$key]), $tone[$key]);
            }
        }
    }

    public static function kolorMarki(): array
    {
        return [
            'FEER niebieski' => ['#1e6dff'],
            'pomarańcz' => ['#ea8f00'],
            'żółty' => ['#ffd400'],
            'różowy' => ['#e6006f'],
            'zielony' => ['#00a86b'],
            'prawie czarny' => ['#222222'],
        ];
    }

    public function test_akcent_stylu_i_komunikaty_maja_kontrast(): void
    {
        $brand = AdminMetro::tones(SiteSetting::current()->brandPalette()['color'])['brand'];

        $this->assertGreaterThanOrEqual(4.5, Color::contrast($brand['bg'], $brand['fg']));
        $this->assertGreaterThanOrEqual(4.5, Color::contrast(AdminMetro::DANGER, AdminMetro::WHITE));
        // Obrys pól i paneli (komponent interfejsu) ≥ 3:1 na bieli i na szarym tle panelu.
        $this->assertGreaterThanOrEqual(3.0, Color::contrast('#767676', '#ffffff'));
        $this->assertGreaterThanOrEqual(3.0, Color::contrast('#767676', AdminMetro::SURFACES['page']));
        // Tekst pomocniczy i ink na szarych powierzchniach (tło strony, pasek boczny, najechany wiersz paska i listy, nagłówki tabel).
        foreach (AdminMetro::SURFACES as $name => $surface) {
            $this->assertGreaterThanOrEqual(4.5, Color::contrast(AdminMetro::MUTED, $surface), $name);
            $this->assertGreaterThanOrEqual(4.5, Color::contrast(AdminMetro::INK, $surface), $name);
        }
    }

    public function test_tla_metro_sa_jasne_i_pochodza_z_jednego_miejsca(): void
    {
        // Tło strony, menu i kafle są jasne: żadna powierzchnia (poza żywym akcentem i pomarańczem) nie jest ciemniejsza niż ok. #c6c6c6 nawet po wciśnięciu.
        foreach (AdminMetro::SURFACES as $name => $surface) {
            $this->assertLessThanOrEqual(1.4, Color::contrast($surface, '#ffffff'), "Powierzchnia {$name} jest za ciemna");
        }
        foreach (AdminMetro::tones('#1e6dff') as $name => $tone) {
            if (in_array($name, ['brand', 'amber'], true)) {
                continue; // żywy akcent z białym albo ciemnym tekstem
            }
            $this->assertLessThanOrEqual(1.8, Color::contrast($tone['active'], '#ffffff'), "Kafel {$name} jest za ciemny");
        }

        // Arkusz Metro wypisuje dokładnie te kolory (jedno źródło prawdy: AdminMetro).
        $html = $this->actingAs($this->metroAdmin())->get(route('admin.podstrony.index'))->assertOk()->getContent();
        $this->assertStringContainsString('--m-bg: '.AdminMetro::SURFACES['page'].';', $html);
        $this->assertStringContainsString('--m-side: '.AdminMetro::SURFACES['side'].';', $html);
        foreach (['brand', 'amber', 'paper'] as $tone) {
            $this->assertStringContainsString('.metro-tile[data-tone="'.$tone.'"] {', $html);
        }
        foreach (['ink', 'deep', 'slate', 'sky', 'sand', 'mist'] as $removed) {
            $this->assertStringNotContainsString('.metro-tile[data-tone="'.$removed.'"]', $html, "Ciemny ton {$removed} został usunięty");
        }
    }

    public function test_rozwiniety_panel_menu_odcina_sie_od_strony_a_kafle_maja_kolor_marki_z_kontrastem(): void
    {
        foreach (['#1e6dff', '#ea8f00', '#ffeb3b', '#000000', '#7c3aed'] as $brand) {
            $tile = \App\Support\AdminMetro::menuTile($brand, \App\Support\Color::darken($brand, 0.2));
            foreach (['bg', 'hover'] as $state) {
                $this->assertGreaterThanOrEqual(4.5, \App\Support\Color::contrast(\App\Support\AdminMetro::INK, $tile[$state]), "{$brand} {$state}");
                $this->assertNotSame('#ffffff', $tile[$state]);
            }
            $this->assertGreaterThanOrEqual(3, \App\Support\Color::contrast($tile['icon'], $tile['hover']), $brand);
        }
        $this->assertSame('#d7e5ff', \App\Support\AdminMetro::menuTile('#1e6dff', '#1752bf')['bg']);

        $css = view('admin.partials.metro-bar-css', ['siteSettings' => \App\Models\SiteSetting::current()])->render();
        $this->assertStringContainsString('--m-tile: #', $css);
        $this->assertMatchesRegularExpression('/\.mt-mega \{[^}]*background: #fff;[^}]*border-bottom: 4px solid var\(--m-accent\);[^}]*clip-path/s', $css);
        $this->assertStringContainsString('.admin-metro .mt-tile:hover { background: var(--m-tile-hover); }', $css);
    }
}
