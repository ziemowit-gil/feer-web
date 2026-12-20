# SektorCMS w wersji z wieloma instalacjami (tenantami)

Gałąź `sektorcms-tenant`, folder `~/webev-projects/sektorcms-tenant` (git worktree). Ta wersja ma zastąpić osobne
instalacje SektorCMS udostępniane organizacjom. Oparta na [spatie/laravel-multitenancy v4](https://spatie.be/docs/laravel-multitenancy/v4/introduction)
(model „osobna baza na instalację”).

## Adresy

- `https://app.sektorcms.pl/<nazwa>` — każda instalacja; aplikacja jest „zamontowana” pod prefiksem jak w podkatalogu
  (router widzi `/aktualnosci`, `url()`/`route()` dają `app.sektorcms.pl/<nazwa>/aktualnosci`).
- Własna domena (opcjonalna): `sektorcms:tenant-domain <nazwa> <domena>`. Finder najpierw sprawdza domenę, potem ścieżkę.
  Po dopięciu domeny stary adres ze ścieżką przekierowuje 301 na domenę (`SEKTORCMS_REDIRECT_PATH_TO_DOMAIN`).
- `app.sektorcms.pl/` bez nazwy — strona centralna (na razie zwykły tekst), nieznana nazwa — 404.

## Elementy

| Co | Gdzie |
|---|---|
| Ustawienia | `config/sektorcms.php`, `config/multitenancy.php` |
| Model instalacji | `App\Multitenancy\Tenant` (tabela `tenants` w bazie `landlord`: name, slug, domain, database, is_active, settings) |
| Rozpoznanie | `App\Multitenancy\DomainOrPathTenantFinder` |
| Montowanie pod prefiksem, 301 na domenę | `App\Http\Middleware\MountTenant` (pierwszy w stosie globalnym) |
| Przełączanie | `PrefixCacheTask`, `SwitchTenantDatabaseTask`, `App\Multitenancy\Tasks\SwitchTenantFilesAndSessionTask` (pliki w `storage/app/tenants/<nazwa>` i `storage/app/public/tenants/<nazwa>`, osobne ciasteczko sesji ze ścieżką `/<nazwa>`) |
| Komendy | `sektorcms:tenant-create`, `sektorcms:tenant-domain`, `sektorcms:tenants` |
| Test | `tests/Feature/SektorCmsTenancyTest.php` |

Subwitryny w ramach instalacji (`ResolveCurrentSite`) działają pod drugim segmentem: `app.sektorcms.pl/<instalacja>/<witryna>/…`.

## Uruchomienie

```
SEKTORCMS_TENANCY=true
DB_CONNECTION=tenant
LANDLORD_DB_DATABASE=sektorcms_landlord   # + TENANT_DB_* / LANDLORD_DB_* gdy inne niż DB_*
```

```
php artisan migrate --database=landlord --path=database/migrations/landlord
php artisan sektorcms:tenant-create fundacja-x "Fundacja X" [--domain=fundacjax.pl]
php artisan tenants:artisan "migrate --database=tenant --force"   # migracje we wszystkich instalacjach
```

Własna domena: rekord DNS (CNAME na `app.sektorcms.pl`) i certyfikat HTTPS dla domeny po stronie serwera.

## Do zrobienia

- Panel centralny (zakładanie instalacji, domeny, wyłączanie) zamiast samych komend.
- Kreator `/install` i `storage/app/installed.lock` — w trybie tenantów instalację zakłada komenda; kreator do wyłączenia.
- Baza bloga (`blog`, osobny SQLite) i inne dodatkowe połączenia — per instalacja.
- Harmonogram i kolejka: zadania `schedule` uruchamiać per instalacja (`tenants:artisan`), joby są domyślnie tenant-aware.
- Licencje/wersje (`App\Support\Edition`) — z rekordu instalacji zamiast z pliku/ustawień.
- Migracja istniejących instalacji (zrzut bazy + plików do nowej instalacji).
