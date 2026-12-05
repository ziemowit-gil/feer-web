<?php

namespace Database\Seeders;

use App\Models\HeroSlide;
use App\Models\NavItem;
use App\Models\News;
use App\Models\Page;
use App\Models\Project;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

/**
 * Treść demo szablonu „bezpieczenstwo” (wecms-bezpieczenstwo.feer.org.pl): instytut bezpieczeństwa cyfrowego.
 * Teksty własne, układ jak na bezpieczenstwo.org. Bez zdjęć — dodaje się je w panelu.
 */
class BezpieczenstwoDemoSeeder extends Seeder
{
    public function run(): void
    {
        $site = SiteSetting::current();
        $site->forceFill([
            'site_name' => 'Instytut Bezpieczeństwa Cyfrowego',
            'site_name_genitive' => 'Instytutu Bezpieczeństwa Cyfrowego',
            'tagline' => 'Pomagamy ludziom i organizacjom budować bezpieczeństwo cyfrowe',
            'meta_description' => 'Instytut Bezpieczeństwa Cyfrowego: edukacja, audyty, testy penetracyjne i zgodność z przepisami dla osób prywatnych, samorządów, NGO i firm.',
            'site_template' => 'bezpieczenstwo',
            'brand_color' => '#2b6cb0',
            'contact_email' => 'kontakt@example.org',
            'contact_phone' => '+48 000 000 000',
            'contact_city' => 'Kraków',
            'krs_number' => '0000000000',
            'allow_indexing' => false,
            'services_tabs' => "Osoby prywatne|dla-osob-prywatnych\nSamorządy|dla-samorzadow\nOrganizacje pozarządowe|dla-ngo\nFirmy|dla-firm",
        ])->save();

        $page = fn (string $title, string $slug, string $content, array $extra = []) => Page::updateOrCreate(
            ['slug' => $slug],
            $extra + ['title' => $title, 'type' => 'standard', 'is_published' => true, 'content' => $content, 'site_id' => $site->id]
        );

        $about = $page('O nas', 'o-nas', '<p>Jesteśmy organizacją non-profit. Zespół łączy doświadczenie z biznesu i trzeciego sektora.</p><p>Tłumaczymy trudne, techniczne tematy prostym językiem i pokazujemy rozwiązania, które można wdrożyć od razu.</p>');
        $page('Nasza misja', 'nasza-misja', '<p>Łańcuch bezpieczeństwa jest tak silny, jak jego <a href="/nasze-uslugi">najsłabsze ogniwo</a>. Dlatego dbamy o każdy element: ludzi, procedury i technologię.</p><p>Uczymy, jak rozpoznawać zagrożenia, <a href="/nasze-uslugi/audyty">sprawdzamy zabezpieczenia</a> i pomagamy je poprawiać. <strong>Czynimy cyfrowy świat bezpieczniejszym.</strong></p>', ['parent_id' => $about->id]);

        $uslugi = $page('Nasze usługi', 'nasze-uslugi', '<p>Pracujemy rzetelnie i według sprawdzonych standardów.</p>', [
            'meta_description' => 'Rzetelność i profesjonalizm. Doświadczenie z biznesu i NGO kierujemy do wszystkich, którzy potrzebują wsparcia.',
        ]);
        foreach ([
            ['Szkolenia', 'szkolenia', 'Uczymy o atakach, zagrożeniach, prywatności i dezinformacji.', 'fa-person-chalkboard'],
            ['Testy penetracyjne', 'testy-penetracyjne', 'Sprawdzamy, czy do Twoich systemów i aplikacji da się włamać.', 'fa-user-secret'],
            ['Audyty', 'audyty', 'Oceniamy obecny stan bezpieczeństwa organizacji.', 'fa-clipboard-check'],
            ['Zgodność', 'zgodnosc', 'Pomagamy przygotować polityki i procedury wymagane przepisami.', 'fa-scale-balanced'],
        ] as $i => [$t, $s, $d, $icon]) {
            $page($t, $s, '<p>'.$d.'</p>', ['parent_id' => $uslugi->id, 'order' => $i + 1, 'meta_description' => $d, 'layout_data' => ['icon' => $icon]]);
        }
        foreach ([['Osoby prywatne', 'dla-osob-prywatnych'], ['Samorządy', 'dla-samorzadow'], ['Organizacje pozarządowe', 'dla-ngo'], ['Firmy', 'dla-firm']] as [$t, $s]) {
            $page($t, $s, '<p>Wsparcie w zakresie bezpieczeństwa cyfrowego: '.mb_strtolower($t).'.</p>');
        }

        HeroSlide::query()->delete();
        HeroSlide::create(['site_id' => $site->id, 'order' => 1, 'title' => 'Łańcuch bezpieczeństwa jest tak silny, jak jego najsłabsze ogniwo',
            'text' => 'Edukujemy, sprawdzamy i wzmacniamy zabezpieczenia osób, samorządów, organizacji i firm.', 'button_label' => 'Więcej o nas', 'button_url' => '/o-nas']);
        HeroSlide::create(['site_id' => $site->id, 'order' => 2, 'title' => 'Bezpieczeństwo to proces',
            'text' => 'Pełnego bezpieczeństwa nie ma. Potrzebna jest stała edukacja, ocena rozwiązań i dostosowanie do nowych zagrożeń.', 'button_label' => 'Zobacz, jak pracujemy', 'button_url' => '/nasze-uslugi']);
        HeroSlide::create(['site_id' => $site->id, 'order' => 3, 'title' => 'Prostota',
            'text' => 'Trudne tematy przedstawiamy w zrozumiały sposób. Każde pytanie o bezpieczeństwo jest dobre.']);
        HeroSlide::create(['site_id' => $site->id, 'order' => 4, 'title' => 'Praktyka',
            'text' => 'Pokazujemy konkretne działania, które można wdrożyć od razu.']);

        foreach ([
            ['Nowe przepisy o sztucznej inteligencji', 'nowe-przepisy-o-ai', 'Co nowa ustawa oznacza dla prywatności i bezpieczeństwa danych.', 1],
            ['Luka w systemach publicznych poprawiona', 'luka-w-systemach-publicznych', 'Błąd pozwalał zalogować się na cudze konto. Wyjaśniamy, jak się chronić.', 3],
            ['Jak jedna infekcja otworzyła drzwi do firmy', 'jedna-infekcja', 'Dlaczego świadomość pracowników to pierwsza linia obrony.', 6],
            ['Oszustwa „na wnuczka” w nowej odsłonie', 'oszustwa-na-wnuczka', 'Rozmawialiśmy z seniorami o deepfake’ach i fałszywych telefonach.', 9],
        ] as [$t, $s, $e, $days]) {
            News::updateOrCreate(['slug' => $s], ['site_id' => $site->id, 'title' => $t, 'excerpt' => $e, 'content' => '<p>'.$e.'</p>', 'is_published' => true, 'published_at' => now()->subDays($days)]);
        }

        $category = \App\Models\Category::firstOrCreate(['slug' => 'edukacja'], ['name' => 'Edukacja']);
        foreach ([
            ['Spotkania z seniorami', 'spotkania-z-seniorami', 'Warsztaty o oszustwach telefonicznych i internetowych w małych miejscowościach.'],
            ['Forum odporności społecznej', 'forum-odpornosci', 'Wymiana doświadczeń między samorządami, NGO i firmami.'],
            ['Bezpieczna organizacja', 'bezpieczna-organizacja', 'Audyty i szkolenia dla organizacji pozarządowych.'],
        ] as $i => [$t, $s, $e]) {
            Project::updateOrCreate(['slug' => $s], ['site_id' => $site->id, 'category_id' => $category->id, 'title' => $t, 'excerpt' => $e, 'content' => '<p>'.$e.'</p>', 'is_published' => true, 'show_on_home' => true, 'is_completed' => false, 'order' => $i + 1]);
        }

        NavItem::query()->where('location', 'main')->delete();
        foreach ([['O nas', '/o-nas'], ['Usługi', '/nasze-uslugi'], ['Działania', '/dzialania'], ['Aktualności', '/aktualnosci'], ['Kontakt', '/kontakt']] as $i => [$l, $u]) {
            NavItem::create(['site_id' => $site->id, 'label' => $l, 'url' => $u, 'type' => 'link', 'location' => 'main', 'is_active' => true, 'order' => $i + 1]);
        }
    }
}
