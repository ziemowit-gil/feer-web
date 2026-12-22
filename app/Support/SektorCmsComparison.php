<?php

namespace App\Support;

/**
 * Interaktywne porównanie wersji Free i Pro SektorCMS: wstawka [sektorcms-porownanie] na stronie „Wersje Free i Pro”.
 *
 * Wiersz: [funkcja, objaśnienie, klucz z config/editions.php albo null]. Z kluczem funkcja jest tylko w Pro, bez klucza
 * w obu wersjach. Zgodność z editions pilnuje SektorCmsComparisonTest.
 */
class SektorCmsComparison
{
    public const DETECT = '~\[sektorcms-porownanie\]~';

    private const PATTERN = '~(?:<p\b[^>]*>\s*)?\[sektorcms-porownanie\](?:\s*</p>)?~';

    public const AREAS = [
        'Strona i treści' => [
            ['Strony, aktualności i działania', 'Ponad 40 typów stron, drzewo stron, archiwum', null],
            ['Edytor blokowy i klasyczny', 'Z historią zmian i koszem', null],
            ['Biblioteka plików i galeria', 'Foldery, opisy zdjęć, porządki', null],
            ['Szkolenia i wydarzenia z zapisami', 'Terminy, limit miejsc, lista rezerwowa', null],
            ['Materiały edukacyjne i FAQ', 'Pliki do pobrania, pytania i odpowiedzi', null],
            ['Import z Worda', 'Plik DOCX z nagłówkami, tabelami i zdjęciami', 'docx_import'],
            ['Szablony treści', 'Zapisany układ do ponownego użycia', 'content_templates'],
        ],
        'Dostępność' => [
            ['Pasek dostępności dla odwiedzających', 'Wielkość liter, odstępy, kontrast', null],
            ['Raport dostępności treści', 'Z automatyczną poprawą prostych błędów', null],
            ['Deklaracja dostępności i zgłaszanie barier', 'Formularz ze skrzynką w panelu', null],
            ['Skaner WCAG gotowych stron', 'Sprawdza stronę pod wskazanym adresem', 'wcag_scan'],
            ['Wyszukiwanie martwych linków', 'Z odnośnikiem do miejsca poprawki', 'link_check'],
        ],
        'Kontakt z ludźmi' => [
            ['Strona kontaktu z formularzem', 'Wiadomości także w skrzynce w panelu', null],
            ['Kreator formularzy', '20 typów pól, dane z KRS, eksport zgłoszeń', 'forms'],
            ['Newsletter', 'Zapis z potwierdzeniem, listy, kampanie, statystyki', 'newsletter'],
            ['Ankiety', 'Krótkie pytania na stronie głównej', 'polls'],
            ['Wolontariat', 'Ogłoszenia z terminem', 'volunteering'],
            ['Oferty pracy', 'Ogłoszenia z terminem i wydrukiem PDF', 'jobs'],
            ['Zgłoszenia współpracy', 'Formularz i skrzynka odpowiedzi', 'cooperation'],
        ],
        'Pieniądze' => [
            ['Strona „Wesprzyj nas”', 'Dane do przelewu i inne formy pomocy', null],
            ['Darowizny online', 'Płatności przez Przelewy24', 'donations'],
            ['Kampanie zbiórek', 'Cel i pasek postępu', 'campaigns'],
            ['Sklep', 'Koszyk, kody rabatowe, plik po opłaceniu', 'sklep'],
        ],
        'Przejrzystość' => [
            ['BIP', 'Działy, rejestr zmian, wyszukiwarka', 'bip'],
            ['Sprawozdania', 'Merytoryczne i finansowe według lat', 'reports'],
        ],
        'Zespół i utrzymanie' => [
            ['Role użytkowników', 'Między innymi edytor, koordynator i redaktor BIP', null],
            ['Logowanie dwuetapowe', 'Aplikacja z kodami albo klucz YubiKey', null],
            ['Kopie zapasowe i eksport treści', 'Zabierasz swoje dane, kiedy chcesz', null],
            ['Zadania redakcji', 'Termin, priorytet, osoba odpowiedzialna', 'tasks'],
            ['Grupy użytkowników', 'Własny zestaw uprawnień', 'user_groups'],
            ['Wiele witryn w jednej instalacji', 'Dla federacji i organizacji z ośrodkami', 'multisite'],
        ],
    ];

    /** @return array<string, list<array{string, string, ?string}>> */
    private static function areas(): array
    {
        $text = fn (?string $value) => PolishTypography::html((string) $value);

        return array_map(fn (array $rows) => array_map(fn (array $row) => [$text($row[0]), $text($row[1]), $row[2]], $rows), self::AREAS);
    }

    public static function expand(string $content): string
    {
        return (string) preg_replace_callback(self::PATTERN, fn () => view('sektorcms.comparison', ['areas' => self::areas()])->render(), $content);
    }
}
