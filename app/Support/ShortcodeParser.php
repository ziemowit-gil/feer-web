<?php

namespace App\Support;

use App\Models\FormDefinition;
use App\Models\GdprClause;
use App\Models\Page;
use Illuminate\Support\Facades\View;

/**
 * Parsuje shortcody w treści WYSIWYG i zastępuje je wyrenderowanym HTML.
 *
 * Obsługiwane shortcody:
 *   [formularz:slug] — osadza formularz o podanym identyfikatorze
 *   [kafelki:slug]   — osadza siatkę kafelków ze strony typu tiles_grid
 *   [pasek:ID]       — wstawia pasek z modułu „FEER Paski” (tytuł, tekst, przyciski)
 *   [ksiazka-telefoniczna] — wstawia listę osób z modułu „Książka telefoniczna”
 *   [banery:slug]    — strefa z modułu Banery (aktywne banery strefy, kolejność wg priorytetu, statystyki)
 *   [materialy]      — karty materiałów edukacyjnych (grupa, typ, liczba); opcje w App\Support\MaterialList
 *   [okienka:seria]  — okienka materiałów odsłaniane po dacie (kalendarz adwentowy); App\Support\MaterialWindows
 *   [baner:ID]       — pojedynczy baner z modułu Banery (z harmonogramem i statystykami)
 *   [klauzule-rodo]  — lista klauzul informacyjnych RODO zaimportowanych z SZO
 *                      ([klauzule-rodo:en] — wersje angielskie)
 *   [nabory]         — lista naborów (strony typu „Rekrutacja do projektu") z filtrem
 *                      aktualne / zakończone / wszystkie (?status=…) i archiwum
 *   [zapytania-ofertowe] — lista zapytań ofertowych z tym samym filtrem
 *   [podstrony]      — lista linków do podstron (bieżącej lub wskazanej strony),
 *                      składana przy renderowaniu; opcje w App\Support\SubpageList
 *   [rezerwacje]     — kreator rezerwacji spotkań z rezerwacje.feer.org.pl (App\Support\BookingWidget)
 *   [aktualnosci]    — lista linków do aktualności (kategoria, liczba, sortowanie, wygląd);
 *                      opcje w App\Support\NewsList
 */
class ShortcodeParser
{
    /**
     * Wstawki dodane przez moduły (np. Darowizny i zbiórki): [wzorzec wykrywania, funkcja content → content].
     *
     * @var list<array{0: string, 1: callable(string): string}>
     */
    protected static array $extensions = [];

    /** Rejestruje wstawkę modułu; $detect to wyrażenie regularne do has() (np. wyłączenia edycji inline). */
    public static function extend(string $detect, callable $renderer): void
    {
        static::$extensions[] = [$detect, $renderer];
    }

    /** Parsuje shortcody w $content i zwraca gotowy HTML. */
    public static function render(?string $content): string
    {
        if (blank($content)) {
            return '';
        }

        $content = static::unwrapBlockShortcodes($content);

        // Bloki wspólne najpierw — ich treść może zawierać formularz, kafelki czy listy, które rozwijają się niżej.
        $content = preg_replace_callback(
            '/(?:<p>\s*)?\[blok:(\d+)\](?:\s*<\/p>)?/i',
            fn ($matches) => static::renderBlock((int) $matches[1]),
            $content,
        );

        // Bloki z harmonogramem („Pokaż od” / „Ukryj od” w edytorze blokowym) — poza terminem znikają.
        $content = BlockSchedule::filter($content);

        $content = preg_replace_callback(
            '/\[formularz:([a-z0-9_\-]+)\]/i',
            fn ($matches) => static::renderForm(trim($matches[1])),
            $content,
        );

        $content = preg_replace_callback(
            '/\[kafelki:([a-z0-9_\-]+)\]/i',
            fn ($matches) => static::renderTilesGrid(trim($matches[1])),
            $content,
        );

        $content = preg_replace_callback(
            '/(?:<p>\s*)?\[kafelki-zestaw:(\d+)\](?:\s*<\/p>)?/i',
            fn ($matches) => static::renderTileSet((int) $matches[1]),
            $content,
        );

        $content = preg_replace_callback(
            '/(?:<p>\s*)?\[pasek:(\d+)\](?:\s*<\/p>)?/i',
            fn ($matches) => static::renderBand((int) $matches[1]),
            $content,
        );

        $content = preg_replace_callback(
            '/(?:<p>\s*)?\[ksiazka-telefoniczna\](?:\s*<\/p>)?/i',
            fn () => static::renderPhoneBook(),
            $content,
        );

        $content = preg_replace_callback(
            '/(?:<p>\s*)?\[banery:([a-z0-9_\-]+)\](?:\s*<\/p>)?/i',
            fn ($matches) => static::renderBannerZone(strtolower($matches[1])),
            $content,
        );

        $content = preg_replace_callback(
            '/(?:<p>\s*)?\[baner:(\d+)\](?:\s*<\/p>)?/i',
            fn ($matches) => static::renderBanner((int) $matches[1]),
            $content,
        );

        $content = preg_replace_callback(
            '/(?:<p>\s*)?\[klauzule-rodo(?::([a-z]{2}))?\](?:\s*<\/p>)?/i',
            fn ($matches) => static::renderGdprClauses(strtolower($matches[1] ?? '') ?: 'pl'),
            $content,
        );

        $content = preg_replace_callback(
            '/(?:<p>\s*)?\[(nabory|zapytania-ofertowe)\](?:\s*<\/p>)?/i',
            fn ($matches) => static::renderListing(strtolower($matches[1]) === 'nabory' ? 'recruitment' : 'tender'),
            $content,
        );

        // Lista podstron i lista aktualności — akapit może mieć klasę/opis zaślepki z edytora WYSIWYG (<p class="content-subpages-shortcode" …>).
        $content = preg_replace_callback(
            '~(?:<p\b[^>]*>\s*)?\[podstrony(?::([^\]\r\n<]{0,200}))?\](?:\s*</p>)?~i',
            fn ($matches) => SubpageList::render(SubpageList::parse($matches[1] ?? '')),
            $content,
        );

        // Lista aktualności i materiałów (bloki edytora) — pusta, gdy moduł jest wyłączony w Ustawienia → Moduły.
        $content = preg_replace_callback(
            '~(?:<p\b[^>]*>\s*)?\[aktualnosci(?::([^\]\r\n<]{0,200}))?\](?:\s*</p>)?~i',
            fn ($matches) => \App\Models\SiteSetting::current()->isModuleEnabled('news') ? NewsList::render(NewsList::parse($matches[1] ?? '')) : '',
            $content,
        );

        $content = preg_replace_callback(
            '~(?:<p\b[^>]*>\s*)?\[materialy(?::([^\]\r\n<]{0,200}))?\](?:\s*</p>)?~i',
            fn ($matches) => \App\Models\SiteSetting::current()->isModuleEnabled('materials') ? MaterialList::render(MaterialList::parse($matches[1] ?? '')) : '',
            $content,
        );

        // Okienka materiałów (np. kalendarz adwentowy): [okienka:seria]; App\Support\MaterialWindows.
        $content = preg_replace_callback(
            '~(?:<p\b[^>]*>\s*)?\[okienka:([a-z0-9-]{1,60})\](?:\s*</p>)?~i',
            fn ($matches) => \App\Models\SiteSetting::current()->isModuleEnabled('materials') ? MaterialWindows::render($matches[1]) : '',
            $content,
        );

        // Piktogramy dostępności: [piktogramy:etr,audiodeskrypcja] (klucze plików z public/img/piktogramy-dostepnosci).
        $content = preg_replace_callback(
            '~(?:<p\b[^>]*>\s*)?\[piktogramy:([a-z0-9,\s\-]{1,1000})\](?:\s*</p>)?~i',
            fn ($matches) => AccessibilityPictograms::renderShortcode($matches[1]),
            $content,
        );

        // Sekcja FAQ z modułu FAQ: [faq], [faq: Szkolenia, Edukacja; tytul=…; wstep=…; limit=5; poziom=3] (App\Support\FaqSection).
        $content = preg_replace_callback(
            '~(?:<p\b[^>]*>\s*)?\[faq(?::([^\]\r\n<]{0,400}))?\](?:\s*</p>)?~iu',
            fn ($matches) => FaqSection::render(FaqSection::parse($matches[1] ?? '')),
            $content,
        );

        // Rezerwacja spotkań z rezerwacje.feer.org.pl: [rezerwacje], [rezerwacje: typ=…; tryb=przycisk; napis=…].
        $content = preg_replace_callback(
            '~(?:<p\b[^>]*>\s*)?\[rezerwacje(?::([^\]\r\n<]{0,300}))?\](?:\s*</p>)?~iu',
            fn ($matches) => BookingWidget::render(BookingWidget::parse($matches[1] ?? '')),
            $content,
        );

        foreach (static::$extensions as [, $renderer]) {
            $content = (string) $renderer($content);
        }

        return $content;
    }

    /**
     * Shortcody bloków (kafelki, zestawy, bloki CTA/akordeon, formularze) wstawione przez pomyłkę do ramki
     * („Ważne", notatka, ramka tekstowa, cytat) dziedziczyłyby jej tło i obramowanie — takie ramki rozpakowujemy.
     */
    private static function unwrapBlockShortcodes(string $content): string
    {
        $blocks = '(?:(?:kafelki-zestaw|kafelki|blok|formularz|banery|baner):[a-z0-9_\-]+|nabory|zapytania-ofertowe|(?:podstrony|aktualnosci|materialy|faq)(?::[^\]\r\n<]*)?)';

        return preg_replace_callback(
            '~<(blockquote|div class="content-(?:box|note|important)")[^>]*>((?:(?!</?(?:blockquote|div)\b).)*?)</(?:blockquote|div)>~is',
            fn ($m) => preg_match('/\['.$blocks.'\]/i', $m[2]) ? $m[2] : $m[0],
            $content,
        ) ?? $content;
    }

    /** Wzorzec wszystkich shortcodów — do wykrywania (np. wyłączenie edycji inline). */
    public const DETECT_PATTERN = '/\[(?:(?:formularz|kafelki):[a-z0-9_\-]+|kafelki-zestaw:\d+|blok:\d+|pasek:\d+|ksiazka-telefoniczna|banery:[a-z0-9_\-]+|baner:\d+|klauzule-rodo(?::[a-z]{2})?|okienka:[a-z0-9-]{1,60}|nabory|zapytania-ofertowe|piktogramy:[a-z0-9,\s\-]{1,1000}|(?:podstrony|aktualnosci|materialy)(?::[^\]\r\n<]{0,200})?|faq(?::[^\]\r\n<]{0,400})?|rezerwacje(?::[^\]\r\n<]{0,300})?)\]/i';

    public static function has(?string $content): bool
    {
        if (blank($content)) {
            return false;
        }
        if (preg_match(self::DETECT_PATTERN, $content)) {
            return true;
        }
        foreach (static::$extensions as [$detect]) {
            if (preg_match($detect, $content)) {
                return true;
            }
        }

        return false;
    }

    /** Filtry list naborów / zapytań: wartość parametru ?status= => etykieta. */
    public const LISTING_FILTERS = [
        'aktualne'   => 'Aktualne',
        'zakonczone' => 'Zakończone',
        'wszystkie'  => 'Wszystkie',
    ];

    /** Liczba pozycji na jednej stronie listy naborów / zapytań. */
    public const LISTING_PER_PAGE = 12;

    /**
     * Opublikowane strony naborów ('recruitment') albo zapytań ofertowych ('tender')
     * bieżącej witryny, podzielone na aktualne (najbliższy termin najpierw, bez
     * terminu na końcu) i zakończone (najnowsze najpierw). Pozostałe statusy
     * (np. nabór wstrzymany) trafiają tylko do „Wszystkie".
     *
     * @return array{active: \Illuminate\Support\Collection, archive: \Illuminate\Support\Collection, other: \Illuminate\Support\Collection}
     */
    public static function listingGroups(string $type): array
    {
        $pages = Page::forCurrentSite()->live()->ofType($type)
            ->where('is_disabled', false)
            ->orderBy('title')
            ->get()
            ->reject(fn (Page $p) => $p->requiresAccess() || $p->isDisabled())
            ->values();

        $active = Page::LISTING_ACTIVE_STATUSES[$type];
        $archive = Page::LISTING_ARCHIVE_STATUSES[$type];
        $farFuture = PHP_INT_MAX;

        // Strona po dacie ważności z akcją „do archiwum” (HasExpiry) trafia do zakończonych bez względu na status.
        $isArchive = fn (Page $p) => in_array($p->listingStatus(), $archive, true) || $p->isExpiredToArchive();

        return [
            'active' => $pages->filter(fn (Page $p) => in_array($p->listingStatus(), $active, true) && ! $p->isExpiredToArchive())
                ->sortBy(fn (Page $p) => $p->listingDeadline()?->getTimestamp() ?? $farFuture)->values(),
            'archive' => $pages->filter($isArchive)
                ->sortByDesc(fn (Page $p) => ($p->listingDeadline() ?? $p->publish_at ?? $p->created_at)?->getTimestamp() ?? 0)->values(),
            'other' => $pages->reject(fn (Page $p) => in_array($p->listingStatus(), [...$active, ...$archive], true) || $p->isExpiredToArchive())->values(),
        ];
    }

    /** Lista naborów / zapytań ofertowych z filtrem statusu (bez JS) i prostą paginacją. */
    private static function renderListing(string $type): string
    {
        $filter = (string) request()->query('status', 'aktualne');
        if (! array_key_exists($filter, self::LISTING_FILTERS)) {
            $filter = 'aktualne';
        }

        $groups = static::listingGroups($type);
        $counts = [
            'aktualne' => $groups['active']->count(),
            'zakonczone' => $groups['archive']->count(),
            'wszystkie' => $groups['active']->count() + $groups['archive']->count() + $groups['other']->count(),
        ];
        $items = match ($filter) {
            'zakonczone' => $groups['archive'],
            'wszystkie' => $groups['active']->concat($groups['other'])->concat($groups['archive']),
            default => $groups['active'],
        };

        $perPage = self::LISTING_PER_PAGE;
        $lastPage = max(1, (int) ceil($items->count() / $perPage));
        $current = min($lastPage, max(1, (int) request()->query('strona', 1)));

        return View::make('partials.listings.'.($type === 'recruitment' ? 'recruitments' : 'tenders'), [
            'items' => $items->forPage($current, $perPage)->values(),
            'filter' => $filter,
            'counts' => $counts,
            'currentPage' => $current,
            'lastPage' => $lastPage,
        ])->render();
    }

    /** [ksiazka-telefoniczna] — lista osób z modułu „Książka telefoniczna” (puste, gdy moduł wyłączony). */
    private static function renderPhoneBook(): string
    {
        $site = \App\Models\SiteSetting::current();
        if (! $site->isModuleEnabled('phone_book')) {
            return '';
        }

        return View::make('partials.phone-book.list', [
            'contacts' => \App\Models\PhoneBookEntry::listForCurrentSite(),
            'layout' => $site->phonebook_layout ?: 'table',
            'sort' => $site->phonebook_sort ?: 'manual',
            'hide' => (bool) $site->phonebook_hide_numbers,
        ])->render();
    }

    private static function renderBand(int $id): string
    {
        $site = \App\Models\SiteSetting::current();
        if (! $site->isModuleEnabled('feer_bands')) {
            return '';
        }

        $band = \App\Models\FeerBand::forCurrentSite()->active()->find($id);

        return $band ? View::make('partials.feer-band', ['band' => $band, 'inContent' => true])->render() : '';
    }

    private static function renderGdprClauses(string $lang): string
    {
        $clauses = GdprClause::listed($lang)->get();

        return View::make('partials._gdpr-clauses', ['clauses' => $clauses, 'lang' => $lang])->render();
    }

    private static function renderForm(string $slug): string
    {
        static $cache = [];

        if (! isset($cache[$slug])) {
            $cache[$slug] = FormDefinition::where('slug', $slug)
                ->where('is_active', true)
                ->first();
        }

        $form = $cache[$slug];

        if (! $form) {
            return '';
        }

        return View::make('formularz._embed', ['form' => $form])->render();
    }

    /** Blok treści z kreatora edytora ([blok:ID]): przyciski CTA albo akordeon. */
    private static function renderBlock(int $id): string
    {
        $block = \App\Models\ContentBlock::find($id);
        if (! $block) {
            return '';
        }
        // Blok wspólny z edytora blokowego: bloki renderowane przy wyświetlaniu (zmiana działa na wszystkich stronach).
        // Harmonogram jego bloków rozstrzygamy od razu (numery okien zaczynają się od 1 w każdym renderowaniu),
        // a wstawek innych bloków wspólnych w środku nie rozwijamy — jeden poziom, bez pętli.
        if ($block->isShared()) {
            return (string) preg_replace('/(?:<p>\s*)?\[blok:\d+\](?:\s*<\/p>)?/i', '', BlockSchedule::filter(BlockRenderer::render((array) ($block->data['blocks'] ?? []))));
        }

        return View::make('partials.blocks.'.(in_array($block->type, ['accordion', 'callout', 'pricing'], true) ? $block->type : 'cta'), ['block' => $block])->render();
    }

    /** Strefa z modułu Banery ([banery:slug]) — ten sam komponent co w szablonach (<x-banner-zone>). */
    private static function renderBannerZone(string $slug): string
    {
        return trim(\Illuminate\Support\Facades\Blade::renderComponent(new \App\View\Components\BannerZone($slug)));
    }

    /** Pojedynczy baner z modułu Banery ([baner:ID]) — tylko aktywny i w oknie czasowym. */
    private static function renderBanner(int $id): string
    {
        if (! \App\Models\SiteSetting::current()->isModuleEnabled('banners')) {
            return '';
        }

        $banner = \App\Models\Banner::find($id);
        if (! $banner || ! $banner->is_active || $banner->isScheduled() || $banner->isExpired()) {
            return '';
        }

        return '<div class="banner-zone banner-zone--single not-prose flex flex-col items-center gap-4">'
            .View::make('components.banner-item', ['banner' => $banner])->render().'</div>';
    }

    /** Zestaw kafelków z kreatora edytora ([kafelki-zestaw:ID]). */
    private static function renderTileSet(int $id): string
    {
        $set = \App\Models\TileSet::find($id);
        if (! $set) {
            return '';
        }

        $html = '';
        foreach (TileSections::groups($set->tiles) as $g) {
            $hid = $g['heading'] ? 'tiles-h-'.\Illuminate\Support\Str::random(8) : null;
            $html .= '<section'.($hid ? ' aria-labelledby="'.$hid.'"' : '').'>';
            if ($hid) {
                $html .= '<h2 id="'.$hid.'" class="mb-3 mt-8 text-2xl font-bold text-ink">'.e($g['heading']).'</h2>';
            }
            $html .= View::make('partials._tiles-grid', ['tiles' => collect($g['tiles']), 'label' => $set->name, 'labelledby' => $hid])->render().'</section>';
        }

        return $html;
    }

    private static function renderTilesGrid(string $slug): string
    {
        static $cache = [];

        if (! isset($cache[$slug])) {
            $cache[$slug] = Page::where('slug', $slug)
                ->where('type', 'tiles_grid')
                ->where('is_published', true)
                ->first();
        }

        $page = $cache[$slug];

        if (! $page) {
            return '';
        }

        $tiles = collect($page->tiles ?? [])
            ->filter(fn ($t) => filled($t['label'] ?? null) && filled($t['url'] ?? null))
            ->values();

        if ($tiles->isEmpty()) {
            return '';
        }

        return View::make('partials._tiles-grid', ['tiles' => $tiles, 'label' => $page->title])->render();
    }
}
