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
        'organizacja' => 'Organizacja i współpraca',
        'wstawki' => 'Wstawki i treści serwisu',
    ];

    /** Grupy i wzorce dodane przez moduły (np. Darowizny i zbiórki). @var array<string, array{label: string, items: callable(): list<array>}> */
    protected static array $extra = [];

    /** Rejestruje grupę wzorców modułu; $items wywoływane leniwie (np. lista kampanii z bazy). */
    public static function extend(string $category, string $label, callable $items): void
    {
        static::$extra[$category] = ['label' => $label, 'items' => $items];
    }

    /** @return array{categories: array<string, string>, items: list<array<string, mixed>>} */
    public static function forEditor(): array
    {
        return ['categories' => self::CATEGORIES + array_map(fn ($e) => $e['label'], static::$extra), 'items' => self::all()];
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
        $extra = [];
        foreach (static::$extra as $category => $e) {
            foreach ((array) rescue(fn () => ($e['items'])(), [], false) as $item) {
                $extra[] = ['cat' => $category] + $item;
            }
        }

        return array_merge(self::builtIn(), $extra);
    }

    /** @return list<array{key: string, cat: string, title: string, desc: string, blocks: list<array<string, mixed>>}> */
    private static function builtIn(): array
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
                    self::b('checklist', ['title' => '', 'level' => 3, 'items' => ['Pierwsza umiejętność lub temat', 'Druga umiejętność lub temat', 'Trzecia umiejętność lub temat']]),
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
                'key' => 'partner-centrum-obywatelskie', 'cat' => 'wydarzenia',
                'title' => 'Materiał partnera: Centrum Obywatelskie',
                'desc' => 'Pomarańczowa ramka partnera z wpisanym kontaktem: Centrum Obywatelskie – Reymonta 20, e-mail i telefon.',
                'blocks' => [
                    self::b('partnerevent', ['text' => 'Jeżeli masz pytania, skontaktuj się z <strong>Centrum Obywatelskim – Reymonta 20</strong>: '
                        .'<a href="mailto:centrum@krafos.pl">centrum@krafos.pl</a> lub telefonicznie <a href="tel:+48669528381">669 528 381</a>.<br>'
                        .'Nie jesteśmy organizatorem tego wydarzenia.']),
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
                'key' => 'kontakt-z-zespolem', 'cat' => 'kontakt',
                'title' => 'Strona kontaktowa z zespołem',
                'desc' => 'Cała strona kontaktu: adres, telefon z godzinami i e-mail, formularz „Napisz do nas” oraz lista osób z zakresem spraw, telefonem i adresem e-mail.',
                'blocks' => [
                    self::b('heading', ['text' => 'Dane kontaktowe', 'level' => 2]),
                    self::b('columns', ['ratio' => 'equal'], [
                        self::b('column', [], [
                            self::b('heading', ['text' => 'Adres', 'level' => 3]),
                            self::b('paragraph', ['text' => 'Nazwa organizacji<br>ulica i numer<br>kod pocztowy, miasto']),
                        ]),
                        self::b('column', [], [
                            self::b('heading', ['text' => 'Telefon i e-mail', 'level' => 3]),
                            self::b('paragraph', ['text' => 'Telefon: <a href="tel:+48000000000">+48 000 000 000</a><br>Dzwoń od poniedziałku do piątku w godzinach 9:00–15:00.<br>E-mail: <a href="mailto:adres@feer.org.pl">adres@feer.org.pl</a>']),
                        ]),
                    ]),
                    self::contactFormBlock(),
                    self::b('heading', ['text' => 'Szczegółowy kontakt', 'level' => 2]),
                    self::b('paragraph', ['text' => 'Napisz albo zadzwoń od razu do osoby, która zajmuje się Twoją sprawą.']),
                    self::b('people', ['level' => 3, 'columns' => 3, 'items' => [
                        self::person('Imię Nazwisko', 'Koordynacja zespołu', 'imie.nazwisko@feer.org.pl', '+48 000 000 001'),
                        self::person('Imię Nazwisko', 'Projekty i wolontariat', 'imie.nazwisko@feer.org.pl', '+48 000 000 002'),
                        self::person('Imię Nazwisko', 'Szkolenia', 'imie.nazwisko@feer.org.pl', '+48 000 000 003'),
                        self::person('Imię Nazwisko', 'Promocja i komunikacja', 'imie.nazwisko@feer.org.pl', '+48 000 000 004'),
                        self::person('Imię Nazwisko', 'Rozliczenia i finanse', 'imie.nazwisko@feer.org.pl', '+48 000 000 005'),
                        self::person('Imię Nazwisko', 'Biuro', 'imie.nazwisko@feer.org.pl', '+48 000 000 006'),
                    ]]),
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
            [
                'key' => 'liczby-i-efekty', 'cat' => 'sekcje',
                'title' => 'Liczby i efekty',
                'desc' => 'Nagłówek i cztery duże liczby z podpisem — np. efekty projektu albo roku.',
                'blocks' => [
                    self::b('heading', ['text' => 'Nasze działania w liczbach', 'level' => 2]),
                    self::b('stats', ['title' => '', 'level' => 3, 'columns' => 4, 'items' => [
                        ['value' => '1200', 'label' => 'osób na szkoleniach w 2026 roku'],
                        ['value' => '85', 'label' => 'audytów dostępności'],
                        ['value' => '40', 'label' => 'organizacji partnerskich'],
                        ['value' => '15 lat', 'label' => 'działalności'],
                    ]]),
                ],
            ],
            [
                'key' => 'opinie-uczestnikow', 'cat' => 'sekcje',
                'title' => 'Opinie uczestników',
                'desc' => 'Nagłówek i dwa cytaty z podpisem — po szkoleniu albo wydarzeniu.',
                'blocks' => [
                    self::b('heading', ['text' => 'Co mówią uczestnicy', 'level' => 2]),
                    self::b('quote', ['text' => 'Wpisz opinię uczestnika — jedno, dwa zdania.', 'cite' => 'Imię, organizacja']),
                    self::b('quote', ['text' => 'Wpisz drugą opinię.', 'cite' => 'Imię, organizacja']),
                ],
            ],
            [
                'key' => 'krok-po-kroku', 'cat' => 'sekcje',
                'title' => 'Krok po kroku',
                'desc' => 'Jak skorzystać z oferty: numerowane kroki z opisem i przycisk na końcu.',
                'blocks' => [
                    self::b('heading', ['text' => 'Jak to działa', 'level' => 2]),
                    self::b('steps', ['level' => 3, 'items' => [
                        ['title' => 'Zgłoś się', 'text' => 'Wypełnij formularz albo zadzwoń.'],
                        ['title' => 'Porozmawiamy', 'text' => 'Ustalimy, czego potrzebujesz.'],
                        ['title' => 'Przygotujemy propozycję', 'text' => 'Termin, zakres i koszt.'],
                        ['title' => 'Działamy', 'text' => 'Realizujemy i podsumowujemy efekty.'],
                    ]]),
                    self::b('buttons', ['items' => [['label' => 'Zgłoś się', 'url' => '', 'variant' => 'brand', 'newTab' => false]]]),
                ],
            ],
            [
                'key' => 'nabor-do-projektu', 'cat' => 'oferta',
                'title' => 'Nabór do projektu',
                'desc' => 'Kto może się zgłosić, terminy w tabeli, regulamin i formularz do pobrania, przycisk zgłoszenia.',
                'blocks' => [
                    self::b('heading', ['text' => 'Kto może się zgłosić', 'level' => 2]),
                    self::b('checklist', ['title' => '', 'level' => 3, 'items' => ['Pierwszy warunek udziału', 'Drugi warunek udziału', 'Trzeci warunek udziału']]),
                    self::b('heading', ['text' => 'Terminy i zasady', 'level' => 2]),
                    self::b('table', ['caption' => 'Najważniejsze informacje o naborze', 'headerRow' => false, 'headerColumn' => true, 'rows' => [
                        ['Zgłoszenia do', 'np. 31 stycznia 2027'],
                        ['Liczba miejsc', 'np. 20 osób'],
                        ['Koszt udziału', 'np. bezpłatnie'],
                        ['Wyniki naboru', 'np. do 10 lutego 2027, e-mailem'],
                    ]]),
                    self::b('file', ['label' => 'Regulamin naboru']),
                    self::b('file', ['label' => 'Formularz zgłoszeniowy', 'description' => 'Wersja do wypełnienia na komputerze']),
                    self::b('cta', ['title' => 'Zgłoś się do projektu', 'level' => 2, 'text' => 'Masz pytania o nabór? Napisz albo zadzwoń.', 'label' => 'Wypełnij zgłoszenie online', 'tone' => 'light']),
                ],
            ],
            [
                'key' => 'program-wydarzenia', 'cat' => 'wydarzenia',
                'title' => 'Program wydarzenia',
                'desc' => 'Tabela z godzinami, punktami programu i osobami prowadzącymi.',
                'blocks' => [
                    self::b('heading', ['text' => 'Program', 'level' => 2]),
                    self::b('table', ['caption' => 'Program wydarzenia', 'headerRow' => true, 'headerColumn' => false, 'rows' => [
                        ['Godzina', 'Punkt programu', 'Prowadzi'],
                        ['10:00–10:15', 'Powitanie', 'Imię Nazwisko'],
                        ['10:15–11:30', 'Wykład lub warsztat', 'Imię Nazwisko'],
                        ['11:30–11:45', 'Przerwa kawowa', ''],
                        ['11:45–13:00', 'Dyskusja i pytania', 'Imię Nazwisko'],
                    ]]),
                ],
            ],
            [
                'key' => 'wydarzenie-online', 'cat' => 'wydarzenia',
                'title' => 'Wydarzenie online',
                'desc' => 'Termin i platforma w tabeli, udogodnienia online (napisy na żywo, PJM) i zapisy.',
                'blocks' => [
                    self::b('heading', ['text' => 'Spotkanie online', 'level' => 2]),
                    self::b('table', ['caption' => 'Termin i dostęp', 'headerRow' => false, 'headerColumn' => true, 'rows' => [
                        ['Data i godzina', 'np. 20 maja 2027, 18:00–19:30'],
                        ['Platforma', 'np. Zoom (bez instalacji, w przeglądarce)'],
                        ['Link', 'Wyślemy e-mailem dzień przed spotkaniem'],
                        ['Nagranie', 'np. dostępne po spotkaniu na tej stronie'],
                    ]]),
                    self::b('pictograms', ['title' => 'Udogodnienia', 'level' => 2, 'labels' => true, 'size' => 'medium', 'items' => [
                        ['key' => 'napisy-na-zywo'], ['key' => 'tlumaczenie-na-pjm'],
                    ]]),
                    self::b('cta', ['title' => 'Zapisz się', 'level' => 2, 'text' => 'Po zapisie dostaniesz link i instrukcję połączenia.', 'label' => 'Zapisz się na spotkanie online', 'tone' => 'light']),
                ],
            ],
            [
                'key' => 'partnerzy-i-finansowanie', 'cat' => 'organizacja',
                'title' => 'Partnerzy i finansowanie',
                'desc' => 'Nagłówek, informacja o finansowaniu i siatka logotypów — każde z nazwą i linkiem.',
                'blocks' => [
                    self::b('heading', ['text' => 'Partnerzy i finansowanie', 'level' => 2]),
                    self::b('paragraph', ['text' => 'Zadanie publiczne finansowane ze środków (nazwa grantodawcy).']),
                    self::b('logos', ['title' => '', 'level' => 3, 'columns' => 4, 'items' => [
                        self::logo('Nazwa grantodawcy'), self::logo('Nazwa partnera'), self::logo('Nazwa partnera'), self::logo('Nazwa patrona'),
                    ]]),
                ],
            ],
            [
                'key' => 'wolontariat', 'cat' => 'organizacja',
                'title' => 'Dołącz jako wolontariusz',
                'desc' => 'Trzy karty: co robisz, co zyskujesz, ile czasu — i przycisk zgłoszenia.',
                'blocks' => [
                    self::b('heading', ['text' => 'Zostań wolontariuszem', 'level' => 2]),
                    self::b('paragraph', ['text' => 'W jednym zdaniu: przy czym możesz pomóc i dlaczego to ważne.', 'lead' => true]),
                    self::b('cards', ['level' => 3, 'columns' => 3, 'items' => [
                        self::card('Co robisz', 'Np. pomoc przy wydarzeniach, testowanie dostępności stron.'),
                        self::card('Co zyskujesz', 'Np. szkolenia, zaświadczenie, nowe doświadczenia.'),
                        self::card('Ile czasu', 'Np. kilka godzin w miesiącu, także zdalnie.'),
                    ]]),
                    self::b('buttons', ['items' => [['label' => 'Zgłoś się na wolontariat', 'url' => '', 'variant' => 'brand', 'newTab' => false]]]),
                ],
            ],
            [
                'key' => 'oferta-pracy', 'cat' => 'organizacja',
                'title' => 'Oferta pracy',
                'desc' => 'Kogo szukamy: obowiązki, wymagania, co oferujemy, sposób aplikowania i informacja o dostępności.',
                'blocks' => [
                    self::b('heading', ['text' => 'Kogo szukamy', 'level' => 2]),
                    self::b('paragraph', ['text' => 'Stanowisko, wymiar pracy, miejsce (zdalnie / stacjonarnie).', 'lead' => true]),
                    self::b('heading', ['text' => 'Obowiązki', 'level' => 3]),
                    self::b('list', ['items' => ['Pierwszy obowiązek', 'Drugi obowiązek']]),
                    self::b('heading', ['text' => 'Wymagania', 'level' => 3]),
                    self::b('list', ['items' => ['Pierwsze wymaganie', 'Drugie wymaganie']]),
                    self::b('heading', ['text' => 'Oferujemy', 'level' => 3]),
                    self::b('list', ['items' => ['Rodzaj umowy i wynagrodzenie', 'Elastyczne godziny pracy']]),
                    self::b('paragraph', ['text' => 'Zachęcamy do aplikowania osoby z niepełnosprawnościami. Napisz, jeśli potrzebujesz dostosowań w rekrutacji.']),
                    self::b('cta', ['title' => 'Aplikuj', 'level' => 2, 'text' => 'CV i kilka zdań o sobie wyślij do (data).', 'label' => 'Wyślij zgłoszenie e-mailem', 'url' => 'mailto:adres@feer.org.pl', 'tone' => 'gray']),
                ],
            ],
            [
                'key' => 'historia-organizacji', 'cat' => 'organizacja',
                'title' => 'Historia organizacji',
                'desc' => 'Nagłówek, wstęp i oś czasu z najważniejszymi momentami.',
                'blocks' => [
                    self::b('heading', ['text' => 'Nasza historia', 'level' => 2]),
                    self::b('paragraph', ['text' => 'Jednym zdaniem: od czego zaczęliśmy i dokąd zmierzamy.', 'lead' => true]),
                    self::b('timeline', ['level' => 3, 'items' => [
                        self::step('rok', 'Powstanie organizacji', 'Kto założył, z jakim celem.'),
                        self::step('rok', 'Pierwszy duży projekt', 'Co zrobiliśmy i dla kogo.'),
                        self::step('rok', 'Nowy obszar działania', 'Np. audyty dostępności, szkolenia online.'),
                        self::step('dziś', 'Gdzie jesteśmy teraz', 'Ile osób, organizacji i projektów.'),
                    ]]),
                ],
            ],
            [
                'key' => 'etapy-projektu', 'cat' => 'oferta',
                'title' => 'Etapy projektu',
                'desc' => 'Oś czasu z etapami projektu (okres, nazwa, opis) i przycisk do szczegółów.',
                'blocks' => [
                    self::b('heading', ['text' => 'Etapy projektu', 'level' => 2]),
                    self::b('timeline', ['level' => 3, 'items' => [
                        self::step('np. styczeń–luty 2027', 'Rekrutacja uczestników', 'Nabór zgłoszeń i wybór osób.'),
                        self::step('np. marzec–czerwiec 2027', 'Szkolenia i warsztaty', 'Spotkania stacjonarne i online.'),
                        self::step('np. lipiec–październik 2027', 'Wdrożenie', 'Uczestnicy stosują wiedzę w swoich organizacjach.'),
                        self::step('np. listopad 2027', 'Podsumowanie', 'Raport z efektów i konferencja.'),
                    ]]),
                    self::b('buttons', ['items' => [['label' => 'Szczegóły projektu', 'url' => '', 'variant' => 'brand', 'newTab' => false]]]),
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
    private static function logo(string $name): array
    {
        return ['name' => $name, 'image' => '', 'url' => ''];
    }

    /** @return array<string, string> */
    private static function step(string $date, string $title, string $text): array
    {
        return ['date' => $date, 'title' => $title, 'text' => $text];
    }

    /** @return array<string, string> */
    private static function card(string $title, string $text): array
    {
        return ['title' => $title, 'text' => $text, 'image' => '', 'alt' => '', 'url' => ''];
    }

    /** @return array<string, string> */
    private static function person(string $name, string $role, string $email = '', string $phone = ''): array
    {
        return ['name' => $name, 'role' => $role, 'photo' => '', 'email' => $email, 'phone' => $phone, 'bio' => ''];
    }

    /**
     * Formularz kontaktowy z kreatora (temat wiadomości i zgodę ustawia się w Formularzach); gdy takiego
     * formularza nie ma, przycisk z adresem e-mail — pusty blok formularza blokowałby zapis strony.
     */
    private static function contactFormBlock(): array
    {
        $slug = ContactForm::SLUG;

        return isset(Blocks\Types\FormEmbedBlock::forms()[$slug])
            ? self::b('formembed', ['form' => $slug, 'title' => 'Napisz do nas', 'level' => '2', 'intro' => 'Wybierz temat i opisz sprawę. Odpowiadamy zwykle w ciągu jednego dnia roboczego.'])
            : self::b('buttons', ['items' => [['label' => 'Napisz do nas', 'url' => 'mailto:adres@feer.org.pl', 'variant' => 'brand', 'newTab' => false]]]);
    }
}
