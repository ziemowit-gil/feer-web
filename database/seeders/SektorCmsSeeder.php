<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\FormDefinition;
use App\Models\Page;
use App\Models\Project;
use App\Models\Redirect;
use App\Support\PolishTypography;
use Illuminate\Database\Seeder;

/**
 * Działanie „SektorCMS” (dawniej weCMS): opis systemu dla organizacji pozarządowych, podstrony w menu bocznym,
 * zrzuty ekranu z dema i formularz zamówienia. Funkcje według wersji 1.14, bez rozwiązań tylko dla FEER
 * (`editions.feer_only`); podział na Free i Pro według config/editions.php.
 *
 * Istniejące działanie `wecms`, jego podstrony i formularz są przenoszone w miejscu (te same id), a stare adresy
 * przekierowują na nowe. Stan publikacji działania zostaje bez zmian; nowe powstaje jako szkic.
 * Ponowne uruchomienie nadpisuje teksty i zrzuty podstron, także poprawki zrobione w panelu.
 *
 *   php artisan db:seed --class=SektorCmsSeeder --force
 */
class SektorCmsSeeder extends Seeder
{
    public const FORM_SLUG = 'zamowienie-sektorcms';

    public const LANDING_URL = 'https://sektorcms.feer.org.pl';

    public const DEMO_URL = 'https://sektorcms-demo.feer.org.pl';

    /** Podstrony działania w kolejności menu: końcówka adresu => tytuł. */
    public const TABS = [
        'o-cms' => 'O SektorCMS',
        'funkcjonalnosci' => 'Funkcje',
        'wersje' => 'Wersje Free i Pro',
        'wdrozenie' => 'Wdrożenie i wymagania',
        'demo' => 'Demo',
        'zamowienie' => 'Zamówienie',
    ];

    /** Podstrony „Funkcji”. */
    public const FEATURES = [
        'strony' => 'Strony i struktura',
        'edytory' => 'Edytory i redakcja',
        'zespol' => 'Praca zespołowa i bezpieczeństwo',
        'aktualnosci' => 'Aktualności',
        'moduly' => 'Moduły',
        'dostepnosc' => 'Dostępność',
        'wyglad' => 'Wygląd i nawigacja',
        'integracje' => 'Integracje i zaplecze',
    ];

    public function run(): void
    {
        $project = $this->project();
        $this->orderForm();

        $texts = require __DIR__.'/content/sektorcms.php';
        $order = 1;
        foreach (self::TABS as $suffix => $title) {
            // „Wdrożenie i wymagania” powstaje z dawnej podstrony „Wymagania”.
            $this->page($suffix, $suffix === 'wdrozenie' ? 'wymagania' : $suffix, $title, $texts[$suffix], [
                'project_id' => $project->id, 'project_display' => 'tab', 'order' => $order++,
            ]);
        }

        $parent = Page::withoutGlobalScopes()->where('slug', 'sektorcms-funkcjonalnosci')->firstOrFail();
        $order = 1;
        foreach (self::FEATURES as $suffix => $title) {
            $this->page('funkcje-'.$suffix, 'funkcje-'.$suffix, $title, $texts['funkcje-'.$suffix], [
                'parent_id' => $parent->id, 'project_display' => 'link', 'order' => $order++,
            ]);
        }

        $this->redirect('/dzialania/wecms', '/dzialania/sektorcms');
    }

    private function project(): Project
    {
        $category = Category::firstOrCreate(
            ['slug' => 'wsparcie-dla-organizacji'],
            ['name' => 'Wsparcie dla organizacji', 'order' => (int) Category::max('order') + 1],
        );
        $texts = require __DIR__.'/content/sektorcms.php';

        $project = Project::withoutGlobalScopes()->where('slug', 'sektorcms')->first()
            ?? Project::withoutGlobalScopes()->where('slug', 'wecms')->first()
            ?? new Project(['is_published' => false, 'is_paid' => false, 'category_id' => $category->id]);

        $project->fill([
            'slug' => 'sektorcms',
            'title' => 'SektorCMS: system do stron organizacji pozarządowych',
            'kind' => 'product',
            'nav_title' => 'SektorCMS',
            'excerpt' => null,
            'content' => PolishTypography::html($texts['dzialanie']),
            'blocks' => null,
            'custom_sections' => null,
            'sections_as_tabs' => false,
            'sections_nav' => 'sidebar',
            'sidebar_buttons' => [
                ['label' => 'Poznaj SektorCMS', 'url' => self::LANDING_URL, 'style' => 'primary', 'new_tab' => false],
                ['label' => 'Otwórz demo', 'url' => self::DEMO_URL, 'style' => 'outline', 'new_tab' => false],
            ],
            'image_hero' => true,
        ])->save();
        $this->hero($project);

        return $project;
    }

    /** Grafika nagłówka działania. Zdjęcie wgrane później w panelu zostaje. */
    private function hero(Project $project): void
    {
        $current = $project->getFirstMedia('image')?->file_name;
        if (! in_array($current, [null, 'WeCMS.png', 'hero-sektorcms.png'], true)) {
            return;
        }

        $project->addMedia(__DIR__.'/assets/sektorcms/hero-sektorcms.png')->preservingOriginal()->toMediaCollection('image');
        $project->update(['image_alt' => 'Ilustracja: okno strony internetowej z sercem i sylwetką osoby, obok aktualność, formularz i znak dostępności']);
    }

    /** @param array<string, mixed> $attributes */
    private function page(string $suffix, string $oldSuffix, string $title, string $content, array $attributes): void
    {
        $page = Page::withoutGlobalScopes()->where('slug', 'sektorcms-'.$suffix)->first()
            ?? Page::withoutGlobalScopes()->where('slug', 'wecms-'.$oldSuffix)->first()
            ?? new Page(['type' => 'standard', 'is_published' => true]);

        $page->fill($attributes + [
            'slug' => 'sektorcms-'.$suffix, 'title' => $title, 'content' => PolishTypography::html($content), 'blocks' => null,
        ])->save();

        $this->screenshots($page, $suffix);
        $this->redirect('/wecms-'.$oldSuffix, '/sektorcms-'.$suffix);
    }

    private function redirect(string $from, string $to): void
    {
        Redirect::updateOrCreate(['from_path' => $from], ['to_url' => $to, 'is_active' => true]);
    }

    /** Zrzuty z dema pod treścią podstrony. Poprzednie zdjęcia podstrony są zastępowane. */
    private function screenshots(Page $page, string $suffix): void
    {
        $shots = [
            'o-cms' => [
                ['panel-pulpit', 'Pulpit panelu SektorCMS z zadaniami na dziś i kaflami do tworzenia treści', 'Pulpit: zadania na dziś i skróty do tworzenia treści'],
                ['strona-glowna', 'Strona główna przykładowej fundacji ze zdjęciem i aktualnościami', 'Strona przykładowej fundacji w demo'],
            ],
            'funkcje-strony' => [
                ['panel-drzewo-stron', 'Drzewo stron w panelu i karta wybranej strony', 'Drzewo stron'],
                ['panel-nowa-strona', 'Formularz nowej strony: tytuł, adres, typ strony i miejsce w serwisie', 'Zakładanie strony na jednym ekranie'],
                ['strona-naboru', 'Strona naboru do projektu z kryteriami, terminem i przyciskiem zgłoszenia', 'Typ strony „Rekrutacja do projektu”'],
                ['zapytanie-ofertowe', 'Zapytanie ofertowe z warunkami, kryteriami i terminem składania ofert', 'Typ strony „Zapytanie ofertowe”'],
            ],
            'funkcje-edytory' => [
                ['panel-edytor-blokowy', 'Edytor blokowy z treścią strony i panelem publikacji po prawej', 'Edytor blokowy'],
                ['panel-pliki', 'Biblioteka plików z folderami, wyszukiwarką i miniaturami zdjęć', 'Biblioteka plików'],
                ['panel-jakosc-tekstow', 'Raport jakości tekstów z liczbą miejsc do poprawy', 'Przegląd jakości tekstów'],
            ],
            'funkcje-zespol' => [
                ['panel-zadania', 'Lista zadań redakcji z terminami i osobami', 'Zadania redakcji'],
                ['panel-kalendarz', 'Kalendarz redakcyjny z aktualnościami i wydarzeniami', 'Kalendarz redakcyjny'],
            ],
            'funkcje-aktualnosci' => [
                ['panel-aktualnosci', 'Lista aktualności w panelu z filtrami i statusem', 'Aktualności w panelu'],
                ['aktualnosci', 'Lista aktualności na stronie z kategoriami i zdjęciami', 'Aktualności na stronie'],
            ],
            'funkcje-moduly' => [
                ['panel-kreator-formularzy', 'Kreator formularzy z listą pól i podglądem', 'Kreator formularzy z polem KRS'],
                ['panel-newsletter', 'Formularz nowej kampanii newslettera', 'Nowa kampania newslettera'],
                ['bip', 'Strona główna Biuletynu Informacji Publicznej z wyszukiwarką i działami', 'BIP'],
            ],
            'funkcje-dostepnosc' => [
                ['panel-dostepnosc-tresci', 'Raport dostępności treści z uwagami i przyciskiem automatycznej poprawy', 'Raport dostępności treści'],
                ['pasek-dostepnosci', 'Strona poradnika z otwartym paskiem dostępności: wielkość liter, odstępy, kontrast', 'Pasek dostępności dla odwiedzających'],
                ['deklaracja-dostepnosci', 'Deklaracja dostępności ze statusem zgodności i przyciskiem zgłoszenia problemu', 'Deklaracja dostępności'],
            ],
            'funkcje-wyglad' => [
                ['panel-menu', 'Edycja menu nawigacji: lista pozycji i karta wybranej pozycji', 'Menu nawigacji w panelu'],
            ],
            'funkcje-integracje' => [
                ['panel-kopie-zapasowe', 'Ekran kopii zapasowych z harmonogramem i serwerem zdalnym', 'Kopie zapasowe'],
            ],
        ][$suffix] ?? [];

        $page->images()->get()->each->delete();
        $figures = '';
        foreach ($shots as $i => [$file, $alt, $caption]) {
            $image = $page->images()->create(['alt' => $alt, 'caption' => $caption, 'order' => $i + 1]);
            $image->addMedia(__DIR__."/assets/sektorcms/{$file}.jpg")->preservingOriginal()->toMediaCollection('image');
            // Ścieżka względna (/storage/...), niezależna od domeny instalacji.
            $src = parse_url((string) $image->fresh()->image_url, PHP_URL_PATH);
            $figures .= '<figure><img src="'.e($src).'" alt="'.e($alt).'" loading="lazy"><figcaption>'.e($caption).'</figcaption></figure>';
        }

        if ($figures !== '') {
            $page->update(['content' => $page->content.'<h2>Jak to wygląda</h2>'.$figures]);
        }
    }

    private function orderForm(): void
    {
        $field = fn (string $uid, string $label, string $type, array $extra = []) => $extra + [
            'uid' => $uid, 'label' => $label, 'type' => $type, 'required' => false,
            'placeholder' => null, 'options' => null, 'help_text' => null,
        ];

        $form = FormDefinition::withTrashed()->where('slug', self::FORM_SLUG)->first()
            ?? FormDefinition::withTrashed()->where('slug', 'zamowienie-wecms')->first()
            ?? new FormDefinition(['is_active' => true]);

        $form->fill([
            'title' => 'Zamówienie SektorCMS',
            'slug' => self::FORM_SLUG,
            'description' => 'Zgłoszenie organizacji, która chce mieć stronę w SektorCMS.',
            'fields' => [
                $field('wcmsstp1', 'Organizacja i kontakt', 'step', ['help_text' => 'Kto zamawia i jak się z tobą skontaktować?']),
                $field('wcmsname', 'Imię i nazwisko', 'text', ['required' => true, 'placeholder' => 'np. Anna Kowalska']),
                $field('wcmskrs0', 'Numer KRS organizacji', 'krs', ['help_text' => 'Opcjonalnie. Po wpisaniu uzupełnimy nazwę i stronę organizacji z rejestru.']),
                $field('wcmsorg0', 'Nazwa organizacji', 'text', ['required' => true, 'placeholder' => 'np. Fundacja Otwarte Drzwi', 'krs_fill' => 'nazwa']),
                $field('wcmstype', 'Rodzaj organizacji', 'select', ['required' => true, 'options' => 'Fundacja, Stowarzyszenie, Federacja lub sieć organizacji, Gmina lub urząd, Inna']),
                $field('wcmsmail', 'Adres e-mail', 'email', ['required' => true, 'placeholder' => 'np. anna@fundacja.org.pl']),
                $field('wcmstel0', 'Numer telefonu', 'tel', ['help_text' => 'Opcjonalnie.']),
                $field('wcmswww0', 'Obecna strona organizacji', 'text', ['placeholder' => 'np. https://fundacja.org.pl', 'krs_fill' => 'www', 'help_text' => 'Jeśli macie stronę, pomożemy przenieść treści.']),

                $field('wcmsstp2', 'Zamówienie', 'step', ['help_text' => 'Czego potrzebujecie? Jeśli nie wiesz, zaznacz „Nie wiem”, a doradzimy.']),
                $field('wcmsver0', 'Wersja SektorCMS', 'radio', ['required' => true, 'options' => 'Free, Pro, Nie wiem']),
                $field('wcmshost', 'Gdzie ma działać strona?', 'radio', ['required' => true, 'options' => 'Na serwerze FEER, Na naszym serwerze, Nie wiem']),
                $field('wcmsmods', 'Których modułów potrzebujecie?', 'checkboxes', ['options' => 'BIP, Newsletter, Darowizny online, Sklep, Wolontariat, Kreator formularzy, Szkolenia i zapisy, Wiele witryn (np. ośrodki)', 'help_text' => 'Zaznacz wszystkie, które was interesują.']),
                $field('wcmstpl0', 'Szablon strony', 'radio', ['required' => true, 'options' => 'Mamy identyfikację wizualną (logo i kolory), Potrzebujemy pomocy z wyglądem, Nie wiem', 'help_text' => 'Szablon graficzny zazwyczaj dobieramy indywidualnie.']),
                $field('wcmsmove', 'Przeniesienie treści ze starej strony', 'radio', ['options' => 'Tak, Nie, Nie mamy jeszcze strony']),
                $field('wcmswhen', 'Kiedy strona powinna ruszyć?', 'text', ['placeholder' => 'np. do końca marca']),
                $field('wcmsnote', 'Dodatkowe informacje', 'textarea', ['placeholder' => 'Czego oczekujecie od strony? Ile osób będzie ją prowadzić?']),

                $field('wcmsstp3', 'Zgoda', 'step'),
                $field('wcmsrodo', 'Wyrażam zgodę na przetwarzanie moich danych osobowych w celu obsługi zamówienia SektorCMS i kontaktu w tej sprawie.', 'consent', ['required' => true]),
            ],
            'settings' => array_merge([
                'notification_email' => 'ziemowit.gil@feer.org.pl',
                'delivery' => 'email',
                'reply_to_submitter' => true,
                'send_copy_to_submitter' => true,
            ], (array) $form->settings, [
                'notification_subject' => 'Nowe zamówienie SektorCMS',
                'confirmation_message' => 'Dziękujemy! Mamy Twoje zgłoszenie. Odezwiemy się w ciągu 3 dni roboczych i omówimy wdrożenie.',
                'submitter_copy_message' => 'Dziękujemy za zgłoszenie. Poniżej kopia przesłanych informacji.',
            ]),
        ])->save();
    }
}
