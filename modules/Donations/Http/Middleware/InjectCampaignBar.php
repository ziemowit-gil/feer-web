<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Donations\Support\CampaignBar;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Pasek zbiórki na stronie głównej (albo na wszystkich stronach) w miejscu wybranym w Ustawieniach modułu.
 * Wstawiany do gotowego HTML-a, więc działa z każdym szablonem witryny bez zmian w jego widokach.
 */
class InjectCampaignBar
{
    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        $response = $next($request);

        if (! $response instanceof Response || ! $request->isMethod('GET') || $response->getStatusCode() !== 200
            || $request->routeIs('admin.*', 'donations.*', 'login', 'register') || $request->is('admin*', 'api/*')
            || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }

        $html = rescue(fn () => CampaignBar::html($request), null, false);
        if (! $html) {
            return $response;
        }

        $content = (string) $response->getContent();
        $position = CampaignBar::position();
        $patched = match ($position) {
            'top' => preg_replace('~(<main\b[^>]*>)~i', '$1' . $html, $content, 1, $n),
            'bottom' => preg_replace('~(</main>)~i', $html . '$1', $content, 1, $n),
            default => preg_replace('~(</body>)~i', $html . '$1', $content, 1, $n),
        };
        if (($n ?? 0) > 0 && is_string($patched)) {
            $response->setContent($patched);
        }

        return $response;
    }
}
