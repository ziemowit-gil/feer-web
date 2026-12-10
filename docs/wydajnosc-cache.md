# Wydajność: cache i optymalizacja HTML

Konfiguracja: `config/performance.php`. Rejestracja: `App\Providers\PerformanceServiceProvider`.

## Przepływ żądania

```
HTTP GET → middleware globalne (Minify, TrustedForwardedHost, ResolveCurrentSite)
  → grupa web: sesja, CSRF, EnsureSiteAvailable, SubstituteBindings
  → FullPageCache ── gość, GET, bez komunikatów i koszyka w sesji?
        ├─ HIT  → HTML z cache + token CSRF bieżącej sesji, ETag/Last-Modified (304 przy zgodnym ETag)
        └─ MISS → OptimizeHtmlMedia (lazy, CDN) → kontroler → widoki
                      ├─ @cacheFragment (menu, stopka, widgety; TTL osobno)
                      └─ FragmentCache::data() / dotychczasowe Cache::remember (dane)
                  ← zapis HTML do cache, jeśli odpowiedź jest wspólna dla gości
  ← MinifyHtmlResponse (minifikacja HTML i CSS w HTML)
```

## Klasy

| Klasa | Rola |
|---|---|
| `Support\Performance\TaggedCache` | grupy kluczy (`pages`, `fragments`, `data`, `site:{id}`) przez numery generacji; działa na database/file/redis |
| `Support\Performance\PageCache` | decyzja, klucz (host + ścieżka + zapytanie bez utm/fbclid), zapis, nagłówki HTTP |
| `Http\Middleware\FullPageCache` | HIT / MISS / BYPASS (nagłówek `X-Page-Cache`) |
| `Support\Performance\FragmentCache` | `@cacheFragment('klucz', ttl) … @endCacheFragment`, `FragmentCache::data()` |
| `Support\Performance\CacheInvalidator` | zapis/usunięcie modeli z `invalidate_on` czyści grupę `site:{id}` (albo całą sieć) |
| `Support\Performance\CloudflarePurger` | purge po adresach (`cdnPurgeUrls()` w modelu) i purge_everything z panelu |
| `Support\Performance\HtmlMediaOptimizer` + `Http\Middleware\OptimizeHtmlMedia` | `loading="lazy"`, `decoding="async"` (bez pierwszych obrazów), adresy CDN |

Panel: /admin/cache, przycisk „Wyczyść strony tej witryny” i „Wyczyść cały cache” (z Cloudflare, gdy jest skonfigurowany).
Konsola: `php84 artisan perf:clear [--site=ID] [--cdn]`.

## Włączenie (.env)

```
PAGE_CACHE=true
PAGE_CACHE_TTL=1800
# CDN_URL=https://cdn.feer.org.pl
# CLOUDFLARE_PURGE=true
# CLOUDFLARE_ZONE_ID=...
# CLOUDFLARE_API_TOKEN=...   (uprawnienie Zone.Cache Purge)
```

Potem `php84 artisan config:cache`. Wyłączenie: `PAGE_CACHE=false` i `config:cache`.

## Pułapki

- HTML ma token CSRF sesji, więc `Cache-Control: private, no-cache` i CDN nie trzyma stron HTML (tylko zasoby statyczne).
  Cache HTML na brzegu wymagałby pobierania tokenu JS-em (np. z `/csrf`).
- Strony z formularzem antyspamowym (`form_check`) idą bez cache (wspólne zadanie i czas żetonu).
- Treść zależna od sesji lub ciasteczka: dopisz klucz sesji do `personal_session_keys` albo ustaw w odpowiedzi nagłówek `X-No-Page-Cache`.
- Nowy model treści wpływający na front dopisz do `invalidate_on`, inaczej zmiana będzie widoczna dopiero po TTL.
- Magazyn database: wpisy starych generacji zostają do wygaśnięcia TTL (`cache:prune-stale-tags` ich nie dotyczy); przy dużym ruchu lepszy Redis.
- Obrazy: WebP robią konwersje medialibrary (`webp`), `srcset` tylko kolekcja `files` biblioteki mediów (`withResponsiveImages`). AVIF i srcset w pozostałych modelach to następny krok.
