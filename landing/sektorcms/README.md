# Landing SektorCMS (sektorcms.feer.org.pl)

Samodzielna strona bez frameworka: `public/index.php`, style, skrypt, zdjęcia i font. Zapis na wersję finalną serwer
przekazuje do formularza Mautica, a Mautic wysyła prośbę o potwierdzenie adresu.

- Serwer: MyDevil s89, `~/domains/sektorcms.feer.org.pl`, `public_html` to kopia `public/`.
- Ustawienia: `config.php` obok `public_html` (wzór: `config.example.php`). Bez niego zamiast formularza jest adres e-mail.
- Kolory: zestaw „działania z NGO” z brandbooka FEER (#EA8F00, #1D1D1A, #1E6DFF, #CBD5E7), Montserrat z własnego serwera.
- Lokalnie: `php -S 127.0.0.1:8832 -t public`.
- Funkcje „tylko w Pro” w `$needs` muszą się zgadzać z `App\Support\SektorCmsComparison` (test `SektorCmsLandingTest`).
