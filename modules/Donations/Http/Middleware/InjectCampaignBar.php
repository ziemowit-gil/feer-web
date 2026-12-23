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
            $content = self::inject($content, self::place($request), $parts['bar']);
        }
        if ($parts['admin']) {
            $content = self::inject($content, 'top', $parts['admin']);
        }
        $response->setContent($content);

        return $response;
    }

    /** „Pod banerem” ma sens tylko na stronie głównej; na pozostałych stronach sekcja idzie na dół. */
    private static function place(Request $request): string
    {
        $position = CampaignBar::position();

        return $position === 'hero' && ! $request->routeIs('home') && $request->path() !== '/' ? 'bottom' : $position;
    }

    /** Miejsce tuż za pierwszą sekcją w <main> (z uwzględnieniem sekcji zagnieżdżonych) albo null. */
    private static function afterFirstSection(string $content): ?int
    {
        $main = stripos($content, '<main');
        if ($main === false || ! preg_match_all('~<(/?)section(?=[\s>])[^>]*>~i', $content, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER, $main)) {
            return null;
        }
        $depth = 0;
        foreach ($m as $tag) {
            $depth += $tag[1][0] === '/' ? -1 : 1;
            if ($depth <= 0) {
                return $depth === 0 ? $tag[0][1] + strlen($tag[0][0]) : null;
            }
        }

        return null;
    }

    /** Wstawia HTML za pierwszym <main>, przed ostatnim </main> albo przed </body> (bez regexów na całej stronie). */
    private static function inject(string $content, string $position, string $html): string
    {
        if ($position === 'hero' && ($p = self::afterFirstSection($content)) !== null) {
            $at = $p;
        } elseif (in_array($position, ['top', 'hero'], true) && preg_match('~<main(?=[\s>])[^>]*>~i', $content, $m, PREG_OFFSET_CAPTURE)) {
            $at = $m[0][1] + strlen($m[0][0]);
        } elseif ($position === 'bottom' && ($p = strripos($content, '</main>')) !== false) {
            $at = $p;
        } elseif (($p = strripos($content, '</body>')) !== false) {
            $at = $p;
        } else {
            return $content;
        }

        return substr($content, 0, $at) . $html . substr($content, $at);
    }
}
