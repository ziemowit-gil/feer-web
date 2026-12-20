# SektorCMS w wersji z wieloma instalacjami (tenantami)

Gałąź `sektorcms-tenant`, folder `~/webev-projects/sektorcms-tenant` (git worktree). Ta wersja zastępuje osobne instalacje
SektorCMS udostępniane organizacjom. Oparta na [spatie/laravel-multitenancy v4](https://spatie.be/docs/laravel-multitenancy/v4/introduction)
(model „osobna baza na instalację”).

**Wersja dla FEER (feer.org.pl, gałąź `main`) jest zawsze rozwijana osobno** i nie jest instalacją SektorCMS. Ta gałąź służy
tylko organizacjom; zmiany z `main` dociągamy tu scaleniem, nigdy odwrotnie bez decyzji.

## Adresy

- `https://app.sektorcms.pl/<nazwa>`: instalacja zamontowana pod prefiksem jak w podkatalogu (router widzi `/aktualnosci`,
  `url()`/`route()` dają `app.sektorcms.pl/<nazwa>/aktualnosci`). Subwitryny działają pod drugim segmentem.
- Własna domena (opcjonalna): finder sprawdza najpierw domenę, potem ścieżkę, więc domena działa od chwili, gdy kieruje na serwer.
  **Głównym adresem** zostaje dopiero, gdy `App\SaaS\DomainVerifier` potwierdzi, że pod `https://<domena>/.well-known/sektorcms-domain`
  (odpowiada `MountTenant`, także dla wstrzymanej instalacji) jest token tej instalacji, czyli HTTPS z ważnym certyfikatem działa.
  Wtedy adres ze ścieżką przekierowuje 301 na domenę (`SEKTORCMS_REDIRECT_PATH_TO_DOMAIN`), a linki z panelu prowadzą pod domenę.
  Stan traci po dwóch nieudanych sprawdzeniach z rzędu (harmonogram co godzinę). Sam rekord DNS nie wystarcza; działa też za proxy
  (Cloudflare), bo sprawdzamy odpowiedź aplikacji. DNS: A/AAAA na serwer albo CNAME na `app.sektorcms.pl` (subdomeny).
- `app.sektorcms.pl/panel`: panel SektorCMS. `app.sektorcms.pl/`: strona centralna. Nieznana nazwa: 404. Wstrzymana albo
  zakończona instalacja: 503 z komunikatem. `/install` w instalacjach: 404 (instalacje zakłada panel).

## Panel SektorCMS (`/panel`)

Osobne konta (`landlord_users`, strażnik `landlord`, ciasteczko `sektorcms_panel_session` ze ścieżką `/panel`), baza centralna.
Trasy w `routes/saas.php` (rejestruje `SektorCmsServiceProvider` przed trasami CMS), kontrolery `App\Http\Controllers\SaaS\*`,
widoki `resources/views/saas`, styl `public/css/saas-panel.css` (jak panel licencji CMSLicense).

- **Pulpit**: liczby instalacji według stanu, przychód miesięczny netto (MRR), należności do zapłaty, „Wymaga uwagi”
  (zaległość, wstrzymanie, koniec próby, domena, przekroczone limity, brak połączenia z bazą, niewykonane migracje).
- **Instalacje**: zakładanie (`App\SaaS\TenantProvisioner`: baza, migracje, moduły z planu, konto administratora z linkiem
  do ustawienia hasła, e-mail powitalny), edycja (plan, cykl, daty, domena, baza), „Zaloguj do panelu instalacji”
  (`App\SaaS\TenantSso`: jednorazowy token na 60 s, w bazie tylko skrót; omija wymóg 2FA przez `login_method=sektorcms_sso`),
  sprawdzanie (`App\SaaS\TenantInspector`: baza, migracje, pliki, konta, witryny), migracje, domena, należności,
  wstrzymanie, archiwum (z potwierdzeniem nazwą), przywracanie.
- **Klienci** (dane do faktury), **Plany i cennik** (wersja CMS free/pro i lista funkcji płatnych, ceny netto w groszach, VAT,
  próba, limity), **Płatności** (należności `SCMS/RRRR/MM/0001`, oznaczanie opłaconych, anulowanie), **Komunikaty**
  (pasek w panelu administracyjnym instalacji: wszystkie, wybrane plany albo instalacje, od–do), **Domeny**, **Operacje**
  (migracje, sprawdzenie, przegląd rozliczeń we wszystkich instalacjach), **Dziennik zdarzeń**, **Administratorzy panelu**.

## Bazy danych

- Centralna (`landlord`): `tenants`, `landlord_users`, `saas_customers`, `saas_plans`, `saas_payments`, `saas_announcements`,
  `saas_activities`, `saas_login_tokens`. Migracje w `database/migrations/landlord`.
- Każda instalacja ma własną bazę: na serwerze domyślnym (`TENANT_DB_*`) albo na własnym (pola instalacji `db_host`, `db_port`,
  `db_username`, `db_password` zapisane zaszyfrowane). Panel zakłada bazę sam (`CREATE DATABASE` przez połączenie
  z `information_schema`) i nigdy nie zapisuje do bazy, która ma już tabele. Gdy hosting nie pozwala zakładać baz
  (np. MyDevil), zakłada się ją w panelu hostingu i zaznacza „Baza już istnieje i jest pusta”.
- `DB_CONNECTION=tenant`: poza instalacją (konsola bez instalacji) zapytania CMS kończą się błędem zamiast trafić do złej bazy.
- Pamięć podręczna: `CACHE_STORE=database` (tabela `cache` w bazie instalacji, `PrepareTenantContextTask` tworzy magazyn od nowa)
  albo redis. **Nie `file`**: magazyn plikowy nie ma prefiksów, instalacje dzieliłyby wpisy.
- Sesje: `SESSION_DRIVER=database` (w bazie instalacji, ciasteczko `sektorcms_<nazwa>_session`), panel na plikach.

## Plany, wersja CMS i rozliczenia

- `App\Support\Edition` w trybie tenantów bierze wersję i funkcje z planu bieżącej instalacji (`features` = null: wszystkie).
  Przy zakładaniu `disabled_modules` wyłącza moduły spoza planu i zawsze rozwiązania tylko dla FEER.
- `App\SaaS\Billing::run()` (codziennie): koniec próby → aktywna (plan bezpłatny) albo zaległość z należnością (płatny);
  koniec opłaconego okresu → zaległość z należnością; zaległość dłuższa niż `SEKTORCMS_GRACE_DAYS` (14) → wstrzymanie
  z powodem „Brak płatności”. Opłacenie przedłuża `paid_until` i przywraca działanie.

## Faktury i KSeF

Biblioteka [n1ebieski/ksef-php-client](https://github.com/N1ebieski/ksef-php-client) **1.11** (2.x wymaga phpseclib 4,
a `laravel/socialite` i `league/flysystem-sftp-v3` są na phpseclib 3; przejść na 2.x, gdy one przejdą).

- `App\SaaS\Ksef\Invoicing::issueFor($payment)`: faktura FA(3) (`saas_invoices`, numer `FV/RRRR/MM/0001`) powstaje przy
  opłaceniu należności (`Billing::markPaid`) albo przyciskiem „Wystaw fakturę” w Płatnościach (wtedy z terminem płatności
  i rachunkiem). Dane sprzedawcy z `.env` i dane nabywcy z karty klienta są zapisane w fakturze w chwili wystawienia.
- Nabywca: nazwa, NIP (sprawdzana suma kontrolna; bez NIP: „brak identyfikatora”), adres z karty klienta
  (pierwszy wiersz ulica, reszta kod i miejscowość), numer klienta = nazwa instalacji.
- Treść: jedna pozycja (opis należności, usługa, 1 szt.), okres abonamentu jako `OkresFa` (P_6_Od/P_6_Do),
  stawka z należności 23/8/5/0% (0% = „0 KR”) albo „zw” z podstawą `SEKTORCMS_SELLER_VAT_EXEMPTION` (wtedy plany muszą mieć VAT 0%).
  Opłacona: „zapłacono” z datą i formą płatności; nieopłacona: termin i rachunek sprzedawcy.
- XML buduje DTO biblioteki (`FakturaBuilder`), potem sprawdza go schemat FA(3) dołączony do biblioteki.
- `KsefSender` (komenda `sektorcms:ksef` co 15 minut, przycisk w panelu): sesja interaktywna → `sent` → numer KSeF
  i UPO (`accepted`) albo `rejected` z opisem błędu. Odrzuconą fakturę („Wyślij ponownie”, `--retry`) buduje od nowa
  z aktualnymi danymi klienta, z tym samym numerem i dzisiejszą datą wystawienia.
- Panel: „Faktury i KSeF” (ustawienia, filtry, XML, UPO, wysyłka), kolumna „Faktura” w Płatnościach, ostrzeżenie na pulpicie.
- „Wyślij teraz” w panelu i `--invoice` czekają do 10 s na numer KSeF (zwykle jest po 2–3 s); przebieg harmonogramu
  po wysłaniu czeka 5 s i od razu odbiera wyniki.
- Do potwierdzenia z księgowością: okres usługi w `OkresFa`, numeracja, faktura dopiero po opłaceniu.

### Środowisko testowe KSeF

- Sprawdzone 20.12.2026 na `api-test.ksef.mf.gov.pl` (prawdziwe połączenie, `KsefClientGateway`): faktura opłacona
  z NIP nabywcy i faktura do zapłaty bez NIP przyjęte (numer KSeF i UPO z „Ministerstwo Finansów – środowisko testowe (TE)”),
  ten sam dokument wysłany drugi raz odrzucony kodem 440 „Duplikat faktury”.
- Test bez tokenu: KSeF test przyjmuje samopodpisane certyfikaty. `php artisan sektorcms:ksef-test-certificate [--nip=]`
  tworzy pieczęć (`organizationIdentifier` = `VATPL-<NIP>`, RSA 2048) w `storage/app/private/ksef-test/<NIP>.p12`
  i plik `<NIP>.env` z ustawieniami do `.env` (NIP sprzedawcy musi być ten sam). Działa tylko przy `SEKTORCMS_KSEF_MODE=test`.
- Dane na środowisku testowym widzą wszyscy integratorzy: tylko losowe NIP-y i fikcyjne dane, bez prawdziwych faktur.

## Komendy

| Komenda | Co robi |
|---|---|
| `sektorcms:admin-create <email> [imię] [--password=] [--generate]` | konto w panelu albo nowe hasło |
| `sektorcms:tenant-create <nazwa> "<Organizacja>" [--plan= --customer= --admin-email= --admin-name= --admin-password= --welcome --demo --domain= --database= --db-host= …]` | zakłada instalację |
| `sektorcms:tenants [--archived]` | lista |
| `sektorcms:tenant-domain <nazwa> [domena] [--remove]` | dopina, zmienia albo odpina domenę |
| `sektorcms:inspect [nazwa] [--no-domains]` | sprawdza bazy, migracje, zużycie i domeny |
| `sektorcms:billing [--date=]` | przegląd rozliczeń |
| `sektorcms:ksef [--invoice=] [--retry]` | wysyła faktury do KSeF, pobiera numery KSeF i UPO |
| `sektorcms:ksef-test-certificate [--nip=]` | certyfikat do testowego KSeF (tylko tryb `test`) |
| `sektorcms:each "<polecenie>" [--tenant=] [--all]` | polecenie CMS w każdej działającej instalacji (błąd jednej nie zatrzymuje reszty) |
| `sektorcms:tenant-purge <nazwa> [--force]` | trwale usuwa instalację z archiwum (baza, pliki, rekord) |

Harmonogram (`routes/console.php`): w trybie tenantów polecenia CMS idą przez `sektorcms:each`, `sektorcms:billing` o 6:00,
`sektorcms:inspect` co godzinę, `sektorcms:ksef` co 15 minut (gdy `SEKTORCMS_KSEF=true`). `license:check` i kopie `backup:run` są wyłączone (kopie baz robi serwer).

## Wdrożenie na serwerze

```
SEKTORCMS_TENANCY=true
SEKTORCMS_CENTRAL_DOMAIN=app.sektorcms.pl
DB_CONNECTION=tenant
CACHE_STORE=database
SESSION_DRIVER=database
LANDLORD_DB_DATABASE=sektorcms_landlord   # + LANDLORD_DB_* / TENANT_DB_*, gdy inne niż DB_*

SEKTORCMS_INVOICES=true
SEKTORCMS_SELLER_NIP=…
SEKTORCMS_SELLER_NAME="…"
SEKTORCMS_SELLER_ADDRESS_LINE1="ul. … 1"
SEKTORCMS_SELLER_ADDRESS_LINE2="00-000 Miasto"
SEKTORCMS_SELLER_EMAIL=… / SEKTORCMS_SELLER_BANK_ACCOUNT=… / SEKTORCMS_INVOICE_PLACE=…
SEKTORCMS_SELLER_VAT_EXEMPTION="art. 113 ust. 1 ustawy o VAT"   # tylko gdy sprzedawca nie jest czynnym podatnikiem VAT
SEKTORCMS_KSEF=true
SEKTORCMS_KSEF_MODE=test        # test → demo → production
SEKTORCMS_KSEF_TOKEN=…          # albo SEKTORCMS_KSEF_CERTIFICATE=/ścieżka/do.p12 + SEKTORCMS_KSEF_CERTIFICATE_PASSPHRASE
```

```
php84 artisan migrate --database=landlord --path=database/migrations/landlord --force
php84 artisan sektorcms:admin-create <email> "Imię Nazwisko"
php84 artisan sektorcms:each "migrate --force"      # po każdej aktualizacji kodu
php84 artisan route:cache && php84 artisan view:clear
```

Serwer WWW: `app.sektorcms.pl` i każda własna domena wskazują na ten sam katalog `public/`, każda z certyfikatem HTTPS.
Cron: `schedule:run` co minutę.

## Lokalnie (MacBook)

- `.env` worktree: `SEKTORCMS_TENANCY=true`, `SEKTORCMS_CENTRAL_DOMAIN=app.sektorcms.pl`,
  `SEKTORCMS_CENTRAL_URL=http://app.sektorcms.pl:8820`, `LANDLORD_DB_DRIVER=sqlite` (`storage/app/sektorcms-landlord.sqlite`),
  `TENANT_DB_DRIVER=sqlite` (bazy w `storage/app/tenant-databases`), `QUEUE_CONNECTION=sync`, poczta do logu.
  `APP_URL` zostaje `http://localhost:8811` (od niego zależą testy CMS). Faktury i wysyłka do testowego KSeF włączone:
  sprzedawca „SektorCMS Test”, NIP 4562127618, certyfikat z `sektorcms:ksef-test-certificate`. Wyłączenie: `SEKTORCMS_KSEF=false`.
- `/etc/hosts`: `127.0.0.1 app.sektorcms.pl` (tylko ten Mac). Serwer: konfiguracja `sektorcms` w `.claude/launch.json`
  w feer-web (`php artisan serve --port=8820` z `PHP_CLI_SERVER_WORKERS=4`; sprawdzanie domeny odpytuje ten sam serwer).
- Testowe instalacje: `fundacja-testowa` (plan „Pełny”, przykładowe treści), `stowarzyszenie-b` (plan „Bezpłatny”,
  domena `stowarzyszenie-b.localhost`).
- Testy: `phpunit.xml` wymusza `SEKTORCMS_TENANCY=false`; testy SektorCMS włączają tryb same
  (`SektorCmsTenancyTest`, `SektorCmsPanelTest`, `SektorCmsInvoicesTest`).

## Do zrobienia

- Faktury korygujące, PDF faktury z kodem QR (biblioteka to umie) i e-mail z fakturą do klienta.
- Biblioteka KSeF 2.x po przejściu Socialite i SFTP na phpseclib 4.
- Limity planu są tylko raportowane, nie blokują.
- Przypomnienia e-mail o końcu próby i o płatności.
- Kolejka: dziś `queue:work` po kolei w każdej instalacji; przy wielu instalacjach kolejka w bazie centralnej z jobami
  świadomymi instalacji (spatie).
- Baza bloga (`blog`, osobny SQLite) wspólna dla instalacji; do rozdzielenia.
- Przykładowe treści (`DemoSeeder`) to treści FEER i działają tylko poza produkcją; potrzebny neutralny zestaw.
- Logowanie do panelu przez Logto; samodzielna rejestracja organizacji (cennik, płatność online).
- Przeniesienie istniejących instalacji (zrzut bazy i plików do nowej instalacji).
