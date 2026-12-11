<?php

namespace App\Support;

/**
 * Wzorce edytora blokowego (zakładka „Wzorce” w panelu wstawiania): gotowe układy zwykłych bloków
 * dla typowych sekcji stron FEER. Edytor dostaje je w configu (`patterns`) i wstawia jako osobne,
 * w pełni edytowalne bloki — po wstawieniu nic nie łączy ich ze wzorcem.
 *
 * Zasady: płasko i kontrastowo jak brandbook (bloki typowane zamiast własnego HTML), nagłówki od H2
 * bez przeskoków, przyciski z opisową treścią, teksty zastępcze mówią, co wpisać.
 * Wzorce zależne od treści serwisu (wydarzenia, harmonogramy, wstawki z klasycznego edytora)
 * buduje sam edytor w `resources/js/block-editor.js`.
 */
class BlockPatterns
{
    /** Kategorie wzorców w kolejności wyświetlania (klucz => nagłówek grupy). */
    public const CATEGORIES = [
        'sekcje' => 'Sekcje i wezwania',
        'oferta' => 'Oferta i projekty',
        'wydarzenia' => 'Wydarzenia i dostępność',
        'kontakt' => 'Kontakt i zespół',
        'materialy' => 'Materiały i dokumenty',
        'wstawki' => 'Wstawki i treści serwisu',
    ];

    /** @return array{categories: array<string, string>, items: list<array<string, mixed>>} */
    public static function forEditor(): array
    {
        return ['categories' => self::CATEGORIES, 'items' => self::all()];
    }

    /** Wzorzec po kluczu (np. wybrany jako układ startowy nowej strony) albo null. */
    public static function find(string $key): ?array
    {
        foreach (self::all() as $pattern) {
            if ($pattern['key'] === $key) {
                return $pattern;
            }
        }

        return null;
    }

    /**
     * @return list<array{key: string, cat: string, title: string, desc: string, blocks: list<array<string, mixed>>}>
     */
    public static function all(): array
    {
        return [
            [
                'key' => 'sekcja-z-przyciskami', 'cat' => 'sekcje',
                'title' => 'Sekcja otwierająca z przyciskami',
                'desc' => 'Nagłówek, wyróżniony wstęp i dwa przyciski — np. początek strony programu.',
                'blocks' => [
                    self::b('heading', ['text' => 'Tytuł sekcji', 'level' => 2]),
                    self::b('paragraph', ['text' => 'Jedno, dwa zdania: dla kogo jest ta strona i co tu znajdziesz.', 'lead' => true]),
                    self::b('buttons', ['items' => [
                        ['label' => 'Zgłoś się', 'url' => '', 'variant' => 'brand', 'newTab' => false],
                        ['label' => 'Dowiedz się więcej', 'url' => '', 'variant' => 'brand', 'newTab' => false],
                    ]]),
                ],
            ],
            [
                'key' => 'wesprzyj', 'cat' => 'sekcje',
                'title' => 'Wesprzyj nas',
                'desc' => 'Apel o darowiznę z przyciskiem do wpłaty online i miejscem na numer konta.',
                'blocks' => [
                    self::b('cta', [
                        'title' => 'Wesprzyj nasze działania', 'level' => 2,
                        'text' => 'Napisz, na co przeznaczysz wsparcie, np. „Twoja darowizna sfinansuje tłumaczenie na PJM jednego spotkania”.',
                        'label' => 'Przekaż darowiznę', 'url' => '/wsparcie/darowizna', 'tone' => 'light',
                    ]),
                    self::b('paragraph', ['text' => 'Możesz też wpłacić przelewem na konto: <strong>wpisz numer konta</strong>, tytuł: „Darowizna na cele statutowe”.']),
                ],
            ],
            [
                'key' => 'kafelki-uslug', 'cat' => 'oferta',
                'title' => 'Kafelki usług',
                'desc' => 'Nagłówek, wstęp, trzy karty usług i przycisk do całej oferty.',
                'blocks' => [
                    self::b('heading', ['text' => 'Co możemy dla Ciebie zrobić', 'level' => 2]),
                    self::b('paragraph', ['text' => 'Krótko: komu pomagamy i w jaki sposób.']),
                    self::b('cards', ['level' => 3, 'columns' => 3, 'items' => [
                        self::card('Szkolenia', 'Dla kogo, w jakiej formie i czego uczestnicy się nauczą.'),
                        self::card('Audyty dostępności', 'Co sprawdzamy i co dostajesz po audycie.'),
                        self::card('Doradztwo', 'W jakich sprawach doradzamy i jak się umówić.'),
                    ]]),
                    self::b('buttons', ['items' => [['label' => 'Zobacz całą ofertę', 'url' => '', 'variant' => 'brand', 'newTab' => false]]]),
                ],
            ],
            [
                'key' => 'szkolenie', 'cat' => 'oferta',
                'title' => 'Szkolenie lub kurs',
                'desc' => 'Czego się nauczysz, najważniejsze informacje w tabeli i zapisy.',
                'blocks' => [
                    self::b('heading', ['text' => 'Czego się nauczysz', 'level' => 2]),
                    self::b('list', ['items' => ['Pierwsza umiejętność lub temat', 'Druga umiejętność lub temat', 'Trzecia umiejętność lub temat']]),
                    self::b('heading', ['text' => 'Najważniejsze informacje', 'level' => 2]),
                    self::b('table', ['caption' => 'Informacje o szkoleniu', 'headerRow' => false, 'headerColumn' => true, 'rows' => [
                        ['Termin', 'np. 12 marca 2027, 10:00–14:00'],
                        ['Forma', 'stacjonarnie / online (platforma)'],
                        ['Dla kogo', 'np. pracownicy urzędów i instytucji kultury'],
                        ['Koszt', 'np. bezpłatne'],
                    ]]),
                    self::b('cta', ['title' => 'Zapisz się na szkolenie', 'level' => 2, 'text' => 'Do kiedy trwają zapisy i ile jest miejsc.', 'label' => 'Przejdź do formularza zgłoszeniowego', 'tone' => 'light']),
                ],
            ],
            [
                'key' => 'zmiana-w-szkoleniach', 'cat' => 'oferta',
                'title' => 'Zmiana w szkoleniach',
                'desc' => 'Komunikat „Zmieniają się zasady”: od kiedy, co się zmienia, co zostaje i gdzie są nowe zasady.',
                'blocks' => [
                    self::b('heading', ['text' => 'Zmieniają się zasady', 'level' => 2]),
                    self::b('paragraph', ['text' => 'Od (data) zmieniają się zasady udziału w naszych szkoleniach. Poniżej piszemy, co to oznacza dla Ciebie.', 'lead' => true]),
                    self::b('heading', ['text' => 'Co się zmienia', 'level' => 3]),
                    self::b('list', ['items' => ['Pierwsza zmiana, np. zapisy tylko przez formularz', 'Druga zmiana, np. nowe terminy rezygnacji', 'Trzecia zmiana']]),
                    self::b('heading', ['text' => 'Co zostaje bez zmian', 'level' => 3]),
                    self::b('paragraph', ['text' => 'Np. szkolenia nadal są bezpłatne, a zapisane osoby nie muszą nic robić.']),
                    self::b('buttons', ['items' => [['label' => 'Przeczytaj nowe zasady szkoleń', 'url' => '', 'variant' => 'brand', 'newTab' => false]]]),
                ],
            ],
            [
                'key' => 'projekt-dofinansowany', 'cat' => 'oferta',
                'title' => 'Projekt dofinansowany',
                'desc' => 'Dane projektu w tabeli (tytuł, okres, wartość, dofinansowanie), cel i dokumenty.',
                'blocks' => [
                    self::b('heading', ['text' => 'O projekcie', 'level' => 2]),
                    self::b('table', ['caption' => 'Dane projektu', 'headerRow' => false, 'headerColumn' => true, 'rows' => [
                        ['Tytuł projektu', 'Pełny tytuł projektu'],
                        ['Okres realizacji', 'np. 1.01.2027–31.12.2027'],
                        ['Wartość projektu', 'kwota w zł'],
                        ['Dofinansowanie', 'kwota w zł i źródło finansowania'],
                        ['Grupa docelowa', 'Do kogo kierujemy projekt'],
                    ]]),
                    self::b('heading', ['text' => 'Cel projektu', 'level' => 2]),
                    self::b('paragraph', ['text' => 'Opisz cel i najważniejsze działania prostym językiem.']),
                    self::b('file', ['label' => 'Regulamin projektu']),
                ],
            ],
            [
                'key' => 'karta-projektu-unijnego', 'cat' => 'oferta',
                'title' => 'Karta Projektu Unijnego',
                'desc' => 'Zestawienie logotypów UE, dane i cel projektu, harmonogram oraz załączniki PDF (oznaczenie projektu z Funduszy Europejskich).',
                'blocks' => [
                    self::b('image', ['url' => '', 'alt' => 'Fundusze Europejskie, Rzeczpospolita Polska, dofinansowane przez Unię Europejską — zestawienie logotypów', 'width' => 'full']),
                    self::b('heading', ['text' => 'Nazwa projektu', 'level' => 2]),
                    self::b('paragraph', ['text' => 'Projekt jest dofinansowany ze środków Unii Europejskiej w ramach programu… (wpisz nazwę programu i działania).', 'lead' => true]),
                    self::b('table', ['caption' => 'Dane projektu', 'headerRow' => false, 'headerColumn' => true, 'rows' => [
                        ['Program', 'np. Fundusze Europejskie dla Rozwoju Społecznego 2021–2027'],
                        ['Numer umowy', 'np. FERS.01.01-IP.01-0000/27'],
                        ['Okres realizacji', 'np. 1.01.2027–31.12.2028'],
                        ['Wartość projektu', 'kwota w zł'],
                        ['Wkład Funduszy Europejskich', 'kwota w zł'],
                    ]]),
                    self::b('heading', ['text' => 'Cel projektu', 'level' => 2]),
                    self::b('paragraph', ['text' => 'Opisz cel projektu prostym językiem: komu pomaga i co się zmieni dzięki niemu.']),
                    self::b('schedule', ['title' => 'Harmonogram', 'level' => '2', 'show_status' => true, 'items' => [
                        ['task' => 'Rekrutacja', 'start' => '', 'end' => '', 'text' => 'Nabór uczestników i uczestniczek.', 'owner' => '', 'status' => 'auto'],
                        ['task' => 'Działania', 'start' => '', 'end' => '', 'text' => 'Szkolenia, doradztwo, wsparcie.', 'owner' => '', 'status' => 'auto'],
                        ['task' => 'Podsumowanie', 'start' => '', 'end' => '', 'text' => 'Efekty projektu i rozliczenie.', 'owner' => '', 'status' => 'auto'],
                    ]]),
                    self::b('heading', ['text' => 'Dokumenty do pobrania', 'level' => 2]),
                    self::b('file', ['label' => 'Regulamin projektu (PDF)']),
                    self::b('file', ['label' => 'Formularz zgłoszeniowy (PDF)']),
                ],
            ],
            [
                'key' => 'wydarzenie', 'cat' => 'wydarzenia',
                'title' => 'Wydarzenie: termin, miejsce, zapisy',
                'desc' => 'Najważniejsze informacje w tabeli, udogodnienia jako piktogramy i przycisk zapisów.',
                'blocks' => [
                    self::b('heading', ['text' => 'Informacje o wydarzeniu', 'level' => 2]),
                    self::b('table', ['caption' => 'Termin i miejsce', 'headerRow' => false, 'headerColumn' => true, 'rows' => [
                        ['Data', 'np. 15 kwietnia 2027'],
                        ['Godzina', 'np. 11:00–15:00'],
                        ['Miejsce', 'Nazwa miejsca, adres'],
                        ['Dla kogo', 'Kto może wziąć udział'],
                        ['Koszt', 'np. udział bezpłatny'],
                    ]]),
                    self::b('pictograms', ['title' => 'Udogodnienia', 'level' => 2, 'labels' => true, 'size' => 'medium', 'items' => [
                        ['key' => 'tlumaczenie-na-pjm'], ['key' => 'napisy-na-zywo'], ['key' => 'petla-indukcyjna'],
                        ['key' => 'dostepnosc-dla-osob-z-niepelnosprawnoscia-ruchowa'],
                    ]]),
                    self::b('cta', ['title' => 'Weź udział', 'level' => 2, 'text' => 'Do kiedy trwają zapisy. W formularzu zapytamy o potrzebne udogodnienia.', 'label' => 'Zapisz się na wydarzenie', 'tone' => 'light']),
                ],
            ],
            [
                'key' => 'dostepnosc-wydarzenia', 'cat' => 'wydarzenia',
                'title' => 'Dostępność wydarzenia',
                'desc' => 'Opis dostępności miejsca, piktogramy udogodnień i kontakt w sprawie innych potrzeb.',
                'blocks' => [
                    self::b('heading', ['text' => 'Dostępność', 'level' => 2]),
                    self::b('paragraph', ['text' => 'Opisz miejsce: wejście bez progów, winda, toaleta dostępna, miejsca parkingowe, jak dojechać.']),
                    self::b('pictograms', ['title' => '', 'level' => 3, 'labels' => true, 'size' => 'medium', 'items' => [
                        ['key' => 'dostepnosc-dla-osob-z-niepelnosprawnoscia-ruchowa'], ['key' => 'tlumaczenie-na-pjm'],
                        ['key' => 'audiodeskrypcja'], ['key' => 'petla-indukcyjna'], ['key' => 'miejsce-wyciszenia'],
                    ]]),
                    self::b('paragraph', ['text' => 'Potrzebujesz innego udogodnienia? Napisz do nas do (data) na adres <a href="mailto:adres@feer.org.pl">adres@feer.org.pl</a> albo zadzwoń.']),
                ],
            ],
            [
                'key' => 'zespol', 'cat' => 'kontakt',
                'title' => 'Zespół',
                'desc' => 'Nagłówek, krótki wstęp i karty osób ze zdjęciem, funkcją i kontaktem.',
                'blocks' => [
                    self::b('heading', ['text' => 'Nasz zespół', 'level' => 2]),
                    self::b('paragraph', ['text' => 'Kim jesteśmy i w jakich sprawach można się z nami kontaktować.']),
                    self::b('people', ['level' => 3, 'columns' => 3, 'items' => [
                        self::person('Imię Nazwisko', 'Koordynacja projektu'),
                        self::person('Imię Nazwisko', 'Dostępność cyfrowa'),
                        self::person('Imię Nazwisko', 'Biuro i rozliczenia'),
                    ]]),
                ],
            ],
            [
                'key' => 'kontakt-biuro', 'cat' => 'kontakt',
                'title' => 'Kontakt z biurem',
                'desc' => 'Adres i godziny pracy w dwóch kolumnach, numer telefonu i przycisk „Napisz do nas”.',
                'blocks' => [
                    self::b('heading', ['text' => 'Kontakt', 'level' => 2]),
                    self::b('columns', ['ratio' => 'equal'], [
                        self::b('column', [], [
                            self::b('heading', ['text' => 'Adres', 'level' => 3]),
                            self::b('paragraph', ['text' => 'Nazwa organizacji<br>ulica i numer<br>kod pocztowy, miasto']),
                        ]),
                        self::b('column', [], [
                            self::b('heading', ['text' => 'Godziny pracy', 'level' => 3]),
                            self::b('paragraph', ['text' => 'poniedziałek–piątek, 9:00–17:00']),
                        ]),
                    ]),
                    self::b('phone', ['label' => 'Pokaż numer telefonu', 'number' => '', 'note' => '']),
                    self::b('buttons', ['items' => [['label' => 'Napisz do nas', 'url' => 'mailto:adres@feer.org.pl', 'variant' => 'brand', 'newTab' => false]]]),
                ],
            ],
            [
                'key' => 'pytania-i-kontakt', 'cat' => 'kontakt',
                'title' => 'Pytania i kontakt',
                'desc' => 'Rozwijane pytania (FAQ) i pod nimi zaproszenie do kontaktu.',
                'blocks' => [
                    self::b('faq', ['title' => 'Najczęstsze pytania', 'level' => 2, 'items' => [
                        ['q' => 'Pierwsze pytanie', 'a' => 'Krótka odpowiedź.'],
                        ['q' => 'Drugie pytanie', 'a' => 'Krótka odpowiedź.'],
                        ['q' => 'Trzecie pytanie', 'a' => 'Krótka odpowiedź.'],
                    ]]),
                    self::b('cta', ['title' => 'Nie ma tu odpowiedzi na Twoje pytanie?', 'level' => 2, 'text' => 'Napisz albo zadzwoń — odpowiemy w ciągu dwóch dni roboczych.', 'label' => 'Napisz do nas', 'url' => 'mailto:adres@feer.org.pl', 'tone' => 'gray']),
                ],
            ],
            [
                'key' => 'material-w-wersjach', 'cat' => 'materialy',
                'title' => 'Materiał w kilku wersjach',
                'desc' => 'Opis materiału i pliki: dostępny PDF, edytowalny DOCX i wersja łatwa do czytania (ETR).',
                'blocks' => [
                    self::b('heading', ['text' => 'Materiały do pobrania', 'level' => 2]),
                    self::b('paragraph', ['text' => 'Czego dotyczy materiał i dla kogo jest.']),
                    self::b('file', ['label' => 'Pobierz materiał (PDF)', 'description' => 'Wersja dostępna dla czytników ekranu']),
                    self::b('file', ['label' => 'Pobierz materiał (DOCX)', 'description' => 'Wersja do edycji']),
                    self::b('file', ['label' => 'Pobierz tekst łatwy do czytania (PDF)', 'description' => 'Ta sama treść w wersji ETR']),
                ],
            ],
            [
                'key' => 'nagranie-z-transkrypcja', 'cat' => 'materialy',
                'title' => 'Nagranie z transkrypcją',
                'desc' => 'Film z YouTube lub Vimeo i rozwijana transkrypcja pod spodem.',
                'blocks' => [
                    self::b('heading', ['text' => 'Nagranie', 'level' => 2]),
                    self::b('embed', ['url' => '', 'title' => 'Tytuł nagrania', 'caption' => 'Nagranie ma napisy. Pod filmem jest transkrypcja.']),
                    self::b('details', ['summary' => 'Transkrypcja nagrania', 'open' => false], [
                        self::b('paragraph', ['text' => 'Wklej tutaj tekst nagrania.']),
                    ]),
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function b(string $type, array $attrs = [], ?array $inner = null): array
    {
        return array_filter(['type' => $type, 'attrs' => $attrs, 'inner' => $inner], fn ($v) => $v !== null);
    }

    /** @return array<string, string> */
    private static function card(string $title, string $text): array
    {
        return ['title' => $title, 'text' => $text, 'image' => '', 'alt' => '', 'url' => ''];
    }

    /** @return array<string, string> */
    private static function person(string $name, string $role): array
    {
        return ['name' => $name, 'role' => $role, 'photo' => '', 'email' => '', 'phone' => '', 'bio' => ''];
    }
}
