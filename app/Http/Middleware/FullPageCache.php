<?php

namespace App\Http\Middleware;

use App\Support\Performance\PageCache;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Full-page cache dla gości (koniec grupy „web”, po sesji, CSRF i trybie konserwacji).
 * Trafienie zwraca zapisany HTML bez uruchamiania kontrolera; chybienie renderuje stronę i zapisuje ją,
 * jeśli PageCache uzna odpowiedź za wspólną dla wszystkich gości. Nagłówek X-Page-Cache: HIT / MISS / BYPASS.
 * Włączenie: PAGE_CACHE=true (config/performance.php).
 */
class FullPageCache
{
    public function __construct(private PageCache $pages)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->pages->requestIsCacheable($request)) {
            $response = $next($request);
            if ($this->pages->enabled()) {
                $response->headers->set('X-Page-Cache', 'BYPASS');
            }

            return $response;
        }

        if ($entry = $this->pages->get($request)) {
            return $this->pages->toResponse($request, $entry);
        }

        $response = $next($request);

        if (! $this->pages->responseIsCacheable($request, $response)) {
            $response->headers->set('X-Page-Cache', 'BYPASS');

            return $response;
        }

        $entry = $this->pages->put($request, $response);

        return $this->pages->withHttpCacheHeaders($request, $response, $entry['etag'], $entry['time'], 'MISS');
    }
}
