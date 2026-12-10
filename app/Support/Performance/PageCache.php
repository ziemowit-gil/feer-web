<?php

namespace App\Support\Performance;

use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Full-page cache wyrenderowanego HTML dla gości. Decyduje, czy żądanie i odpowiedź nadają się do zapisu,
 * buduje klucz (host + ścieżka + znormalizowane zapytanie) i trzyma wpis w TaggedCache w grupach
 * pages i site:{id}, więc CacheInvalidator czyści wszystkie strony witryny jednym ruchem.
 *
 * Token CSRF w zapisanym HTML zamieniamy na znacznik i przy każdym trafieniu wstawiamy token bieżącej sesji,
 * dzięki czemu formularze (np. zapis do newslettera w stopce) działają także na stronach z cache.
 */
class PageCache
{
    public const CSRF_PLACEHOLDER = '__FPC_CSRF_TOKEN__';

    public function __construct(private TaggedCache $cache)
    {
    }

    public function enabled(): bool
    {
        return (bool) config('performance.page_cache.enabled');
    }

    public function requestIsCacheable(Request $request): bool
    {
        if (! $this->enabled() || ! $request->isMethodCacheable() || $request->user() !== null) {
            return false;
        }

        if ($request->headers->has('X-Livewire') || $request->ajax()) {
            return false;
        }

        $except = (array) config('performance.page_cache.except', []);
        if ($except && $request->is(...$except)) {
            return false;
        }

        if (count($this->normalizedQuery($request)) > (int) config('performance.page_cache.max_query_params', 2)) {
            return false;
        }

        return ! $this->sessionIsPersonal($request);
    }

    public function responseIsCacheable(Request $request, Response $response): bool
    {
        if ($response->getStatusCode() !== 200
            || $response instanceof StreamedResponse
            || $response instanceof BinaryFileResponse
            || ! str_contains(strtolower((string) $response->headers->get('Content-Type')), 'text/html')
            || $response->headers->has('X-No-Page-Cache')
            || $response->headers->has('Content-Disposition')) {
            return false;
        }

        // Kontroler sam zakazał cache (np. podglądy, strony z danymi osobowymi).
        $cacheControl = strtolower((string) $response->headers->get('Cache-Control'));
        if (str_contains($cacheControl, 'no-store') || str_contains($cacheControl, 'private, max-age')) {
            return false;
        }

        // Ciasteczka inne niż sesja i XSRF oznaczają odpowiedź zależną od odwiedzającego.
        foreach ($response->headers->getCookies() as $cookie) {
            if (! in_array($cookie->getName(), [config('session.cookie'), 'XSRF-TOKEN'], true)) {
                return false;
            }
        }

        $html = $response->getContent();
        if (! is_string($html) || $html === '' || strlen($html) > (int) config('performance.page_cache.max_bytes')) {
            return false;
        }

        foreach ((array) config('performance.page_cache.skip_markers', []) as $marker) {
            if ($marker !== '' && str_contains($html, $marker)) {
                return false;
            }
        }

        // Sesja mogła dostać komunikat albo koszyk w trakcie żądania.
        return ! $this->sessionIsPersonal($request);
    }

    /** @return array{html: string, etag: string, time: int, type: string}|null */
    public function get(Request $request): ?array
    {
        $entry = $this->cache->get($this->tags(), $this->key($request));

        return is_array($entry) && isset($entry['html'], $entry['etag'], $entry['time']) ? $entry : null;
    }

    /** @return array{html: string, etag: string, time: int, type: string} */
    public function put(Request $request, Response $response): array
    {
        $html = (string) $response->getContent();
        $token = $request->hasSession() ? (string) $request->session()->token() : '';
        if ($token !== '') {
            $html = str_replace($token, self::CSRF_PLACEHOLDER, $html);
        }

        $entry = [
            'html' => $html,
            'etag' => substr(sha1($html), 0, 20),
            'time' => time(),
            'type' => (string) $response->headers->get('Content-Type', 'text/html; charset=UTF-8'),
        ];
        $this->cache->put($this->tags(), $this->key($request), $entry, (int) config('performance.page_cache.ttl', 1800));

        return $entry;
    }

    /** Odpowiedź z wpisu: token sesji wstawiony z powrotem, nagłówki walidacji (ETag, Last-Modified). */
    public function toResponse(Request $request, array $entry): Response
    {
        $token = $request->hasSession() ? (string) $request->session()->token() : '';
        $html = str_replace(self::CSRF_PLACEHOLDER, $token, $entry['html']);

        $response = new Response($html, 200, ['Content-Type' => $entry['type']]);

        return $this->withHttpCacheHeaders($request, $response, $entry['etag'], $entry['time'], 'HIT');
    }

    /**
     * ETag zależy od treści i od tokenu sesji: przeglądarka z inną sesją nie dostanie 304 ze starym tokenem.
     * Cache-Control: private, no-cache — HTML ma token sesji, więc CDN i serwery pośrednie nie mogą go trzymać;
     * przeglądarka i tak oszczędza transfer dzięki 304.
     */
    public function withHttpCacheHeaders(Request $request, Response $response, string $contentHash, int $time, string $state): Response
    {
        $token = $request->hasSession() ? (string) $request->session()->token() : '';

        $response->setEtag(substr(sha1($contentHash.'|'.$token), 0, 24), true);
        $response->setLastModified((new \DateTimeImmutable)->setTimestamp($time));
        $response->headers->set('Cache-Control', 'private, no-cache');
        $response->headers->set('X-Page-Cache', $state);
        $response->isNotModified($request);

        return $response;
    }

    public function key(Request $request): string
    {
        $query = $this->normalizedQuery($request);
        ksort($query);

        return 'page:'.sha1(implode('|', [
            $request->getScheme(),
            strtolower($request->getHost()),
            $request->getBaseUrl().$request->getPathInfo(),
            http_build_query($query),
        ]));
    }

    /** @return list<string> */
    public function tags(?int $siteId = null): array
    {
        return ['pages', 'site:'.($siteId ?? $this->currentSiteId())];
    }

    /** @return array<string, mixed> */
    private function normalizedQuery(Request $request): array
    {
        return array_diff_key($request->query->all(), array_flip((array) config('performance.page_cache.ignored_query', [])));
    }

    private function sessionIsPersonal(Request $request): bool
    {
        if (! $request->hasSession()) {
            return false;
        }

        $session = $request->session();
        if ($session->get('_flash.old') || $session->get('_flash.new') || $session->has('errors') || $session->has('_old_input')) {
            return true;
        }

        foreach ((array) config('performance.page_cache.personal_session_keys', []) as $key) {
            if (! empty($session->get($key))) {
                return true;
            }
        }

        return false;
    }

    private function currentSiteId(): int
    {
        try {
            return (int) (SiteSetting::current()->id ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }
}
