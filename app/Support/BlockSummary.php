<?php

namespace App\Support;

/**
 * Krótki opis bloku edytora blokowego do „Treści strony” w karcie (Strony Nawigator, jak Page module w TYPO3):
 * nazwa typu po polsku, ikona i fragment tekstu. Do tego informacja, czy blok da się poprawić w karcie
 * (szybka edycja: nagłówek, akapit i lista bez formatowania), czy tylko w pełnym edytorze.
 */
class BlockSummary
{
    /** typ => [nazwa, ikona Font Awesome] */
    public const TYPES = [
        'paragraph' => ['Akapit', 'fa-paragraph'],
        'heading' => ['Nagłówek', 'fa-heading'],
        'list' => ['Lista', 'fa-list-ul'],
        'quote' => ['Cytat', 'fa-quote-left'],
        'image' => ['Obraz', 'fa-image'],
        'gallery' => ['Galeria', 'fa-images'],
        'buttons' => ['Przyciski', 'fa-hand-pointer'],
        'callout' => ['Ramka', 'fa-square'],
        'partnerevent' => ['Materiał partnera', 'fa-handshake'],
        'columns' => ['Kolumny', 'fa-table-columns'],
        'details' => ['Rozwijana sekcja', 'fa-caret-down'],
        'table' => ['Tabela', 'fa-table'],
        'separator' => ['Linia oddzielająca', 'fa-minus'],
        'embed' => ['Osadzenie', 'fa-photo-film'],
        'file' => ['Plik', 'fa-file-arrow-down'],
        'html' => ['Kod HTML', 'fa-code'],
        'shortcode' => ['Wstawka', 'fa-puzzle-piece'],
        'subpages' => ['Lista podstron', 'fa-sitemap'],
        'newslist' => ['Lista aktualności', 'fa-newspaper'],
        'banner' => ['Baner', 'fa-panorama'],
        'imagebanner' => ['Baner graficzny', 'fa-rectangle-ad'],
        'materials' => ['Lista materiałów', 'fa-book-open'],
        'phone' => ['Telefon', 'fa-phone'],
        'tabs' => ['Zakładki', 'fa-folder'],
        'faq' => ['Pytania i odpowiedzi', 'fa-circle-question'],
        'cta' => ['Wezwanie do działania', 'fa-bullhorn'],
        'people' => ['Zespół / osoby', 'fa-users'],
        'cards' => ['Siatka kart', 'fa-table-cells-large'],
        'pictograms' => ['Piktogramy dostępności', 'fa-universal-access'],
        'faqmodule' => ['FAQ z modułu', 'fa-circle-question'],
        'logos' => ['Logotypy partnerów', 'fa-handshake'],
        'timeline' => ['Oś czasu', 'fa-timeline'],
        'stats' => ['Liczby', 'fa-chart-simple'],
        'steps' => ['Kroki', 'fa-list-ol'],
        'checklist' => ['Lista z ptaszkami', 'fa-list-check'],
    ];

    /** Znaczniki, które szybka edycja zachowuje bez utraty informacji (zwykły tekst z podziałem wierszy). */
    private const PLAIN_TAGS = '<br>';

    /** @return array{label:string, icon:string, text:string, editable:bool, schedule:?string, scheduleState:?string} */
    public static function describe(array $block): array
    {
        $type = (string) ($block['type'] ?? '');
        $a = is_array($block['attrs'] ?? null) ? $block['attrs'] : [];
        $structured = Blocks\BlockTypeRegistry::get($type);
        [$label, $icon] = self::types()[$type] ?? [$type, 'fa-cube'];
        $inner = is_array($block['inner'] ?? null) ? $block['inner'] : [];

        $text = match ($type) {
            'paragraph', 'quote', 'partnerevent' => self::plain($a['text'] ?? ''),
            'heading' => 'H'.((int) ($a['level'] ?? 2)).': '.self::plain($a['text'] ?? ''),
            'list' => implode(' · ', array_map([self::class, 'plain'], array_slice($a['items'] ?? [], 0, 4))).(count($a['items'] ?? []) > 4 ? ' …' : ''),
            'image' => ($a['decorative'] ?? false) ? 'ozdobny: '.basename((string) ($a['url'] ?? '')) : ((string) ($a['alt'] ?? '') ?: basename((string) ($a['url'] ?? ''))),
            'gallery' => count($a['images'] ?? []).' '.self::plural(count($a['images'] ?? []), 'zdjęcie', 'zdjęcia', 'zdjęć'),
            'buttons' => implode(' · ', array_map(fn ($b) => (string) ($b['label'] ?? ''), $a['items'] ?? [])),
            'table' => ($a['caption'] ?? '') !== '' ? $a['caption'] : count($a['rows'] ?? []).' '.self::plural(count($a['rows'] ?? []), 'wiersz', 'wiersze', 'wierszy'),
            'details' => (string) ($a['summary'] ?? ''),
            'embed' => (string) (($a['title'] ?? '') ?: ($a['url'] ?? '')),
            'file' => (string) (($a['label'] ?? '') ?: basename((string) ($a['url'] ?? ''))),
            'banner' => (string) ($a['title'] ?? ''),
            'imagebanner' => (string) ($a['alt'] ?? ''),
            'phone' => trim(($a['label'] ?? '').' '.($a['number'] ?? '')),
            'shortcode' => (string) ($a['code'] ?? ''),
            'faqmodule' => ($a['categories'] ?? []) !== [] ? implode(', ', (array) $a['categories']) : 'wszystkie pytania',
            'tabs' => implode(' · ', array_map(fn ($t) => (string) ($t['attrs']['label'] ?? ''), $inner)),
            'faq' => trim(($a['title'] ?? '').' · '.count($a['items'] ?? []).' '.self::plural(count($a['items'] ?? []), 'pytanie', 'pytania', 'pytań'), ' ·'),
            'cta' => trim(($a['title'] ?? '').(($a['label'] ?? '') !== '' ? ' → '.$a['label'] : '')),
            'people' => implode(' · ', array_map(fn ($p) => (string) ($p['name'] ?? ''), array_slice($a['items'] ?? [], 0, 4))).(count($a['items'] ?? []) > 4 ? ' …' : ''),
            'cards' => implode(' · ', array_map(fn ($c) => (string) ($c['title'] ?? ''), array_slice($a['items'] ?? [], 0, 4))).(count($a['items'] ?? []) > 4 ? ' …' : ''),
            'logos' => implode(' · ', array_map(fn ($l) => (string) ($l['name'] ?? ''), array_slice($a['items'] ?? [], 0, 4))).(count($a['items'] ?? []) > 4 ? ' …' : ''),
            'timeline' => implode(' · ', array_map(fn ($t) => trim(($t['date'] ?? '').' '.($t['title'] ?? '')), array_slice($a['items'] ?? [], 0, 3))).(count($a['items'] ?? []) > 3 ? ' …' : ''),
            'stats' => implode(' · ', array_map(fn ($x) => trim(($x['value'] ?? '').' '.($x['label'] ?? '')), array_slice($a['items'] ?? [], 0, 3))).(count($a['items'] ?? []) > 3 ? ' …' : ''),
            'steps' => implode(' · ', array_map(fn ($x) => (string) ($x['title'] ?? ''), array_slice($a['items'] ?? [], 0, 4))).(count($a['items'] ?? []) > 4 ? ' …' : ''),
            'checklist' => implode(' · ', array_map(fn ($x) => is_array($x) ? (string) ($x['text'] ?? '') : (string) $x, array_slice($a['items'] ?? [], 0, 4))).(count($a['items'] ?? []) > 4 ? ' …' : ''),
            'pictograms' => implode(' · ', array_map(fn ($it) => (string) (($it['label'] ?? '') ?: (AccessibilityPictograms::ALL[$it['key'] ?? ''] ?? '')), array_slice($a['items'] ?? [], 0, 4))).(count($a['items'] ?? []) > 4 ? ' …' : ''),
            'columns', 'callout' => count($inner).' '.self::plural(count($inner), 'element', 'elementy', 'elementów').': '
                .implode(' · ', array_map(fn ($b) => self::describe($b)['label'], array_slice(self::flatten($inner), 0, 4))),
            default => $structured ? $structured->summary($structured->normalize($a)) : '',
        };

        return [
            'label' => $label,
            'icon' => $icon,
            'text' => mb_strimwidth(trim(preg_replace('/\s+/u', ' ', $text)), 0, 140, '…'),
            'editable' => self::quickEditable($block),
            // Harmonogram („Pokaż od” / „Ukryj od”): opis i stan scheduled|active|expired albo null.
            'schedule' => BlockSchedule::label($block),
            'scheduleState' => BlockSchedule::stateOf($block),
        ];
    }

    /**
     * Typy bloków z nazwą i ikoną: wbudowane i strukturalne z rejestru (App\Support\Blocks).
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function types(): array
    {
        return self::TYPES + array_map(fn ($t) => [$t->title(), 'fa-'.$t->icon()], Blocks\BlockTypeRegistry::all());
    }

    /** Numer bloku wspólnego, gdy blok to sama wstawka [blok:ID] (inaczej null). */
    public static function sharedId(array $block): ?int
    {
        return ($block['type'] ?? '') === 'shortcode' && preg_match('/^\[blok:(\d+)\]$/i', (string) ($block['attrs']['code'] ?? ''), $m)
            ? (int) $m[1] : null;
    }

    /** Szybka edycja w karcie: nagłówek, akapit i lista, o ile nie mają formatowania (linków, pogrubień), które by zginęło. */
    public static function quickEditable(array $block): bool
    {
        $a = is_array($block['attrs'] ?? null) ? $block['attrs'] : [];

        return match ($block['type'] ?? '') {
            'heading', 'paragraph' => self::isPlain((string) ($a['text'] ?? '')),
            'list' => collect($a['items'] ?? [])->every(fn ($i) => self::isPlain((string) $i)),
            default => false,
        };
    }

    /** Tekst do pola szybkiej edycji (bez znaczników; <br> → nowy wiersz). */
    public static function editText(array $block): string
    {
        $a = $block['attrs'] ?? [];

        return ($block['type'] ?? '') === 'list'
            ? implode("\n", array_map(fn ($i) => self::decode((string) $i), $a['items'] ?? []))
            : self::decode((string) ($a['text'] ?? ''));
    }

    private static function isPlain(string $html): bool
    {
        return strip_tags($html, self::PLAIN_TAGS) === $html;
    }

    private static function decode(string $html): string
    {
        return html_entity_decode(preg_replace('#<br\s*/?>#i', "\n", $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private static function plain(mixed $html): string
    {
        return html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />'], ' ', (string) $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /** @return array<int, array<string, mixed>> bloki z kolumn spłaszczone o jeden poziom (kolumna → jej bloki). */
    private static function flatten(array $blocks): array
    {
        $out = [];
        foreach ($blocks as $b) {
            if (($b['type'] ?? '') === 'column') {
                array_push($out, ...($b['inner'] ?? []));
            } else {
                $out[] = $b;
            }
        }

        return $out;
    }

    private static function plural(int $n, string $one, string $few, string $many): string
    {
        if ($n === 1) {
            return $one;
        }

        return ($n % 10 >= 2 && $n % 10 <= 4 && ($n % 100 < 10 || $n % 100 >= 20)) ? $few : $many;
    }
}
