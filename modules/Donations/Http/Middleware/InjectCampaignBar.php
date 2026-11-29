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

        $parts = rescue(fn () => CampaignBar::parts($request), ['bar' => null, 'admin' => null], false);
        if (! $parts['bar'] && ! $parts['admin']) {
            return $response;
        }

        $content = (string) $response->getContent();
        if ($parts['bar']) {
            $content = self::inject($content, CampaignBar::position(), $parts['bar']);
        }
        if ($parts['admin']) {
            $content = self::inject($content, 'top', $parts['admin']);
        }
        $response->setContent($content);

        return $response;
    }

    private static function inject(string $content, string $position, string $html): string
    {
        $patched = match ($position) {
            'top' => preg_replace('~(<main\b[^>]*>)~i', '$1' . str_replace(['\\', '$'], ['\\\\', '\\$'], $html), $content, 1),
            'bottom' => preg_replace('~(</main>)~i', str_replace(['\\', '$'], ['\\\\', '\\$'], $html) . '$1', $content, 1),
            default => preg_replace('~(</body>)~i', str_replace(['\\', '$'], ['\\\\', '\\$'], $html) . '$1', $content, 1),
        };

        return is_string($patched) ? $patched : $content;
    }
}
