<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Podmienia host żądania na X-Forwarded-Host, gdy żądanie przyszło z naszego Workera Cloudflare (zgodny
 * X-Feer-Proxy-Key) i domena jest na liście config('forwarded.hosts'). Dzięki temu ResolveCurrentSite rozpoznaje
 * witrynę po domenie, a linki, przekierowania i ciasteczka dostają adres tej domeny. Bez klucza nagłówek jest ignorowany.
 */
class TrustedForwardedHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) config('forwarded.key');
        $given = (string) $request->headers->get('X-Feer-Proxy-Key', '');
        $host = strtolower(trim((string) $request->headers->get('X-Forwarded-Host', '')));

        if ($key !== '' && $given !== '' && hash_equals($key, $given) && in_array($host, config('forwarded.hosts', []), true)) {
            $request->headers->set('HOST', $host);
            $request->server->set('HTTP_HOST', $host);
            $request->server->set('SERVER_NAME', $host);
            $request->server->set('HTTPS', 'on');
            $request->server->set('SERVER_PORT', 443);
            $request->headers->set('X-Forwarded-Proto', 'https');
        }
        $request->headers->remove('X-Feer-Proxy-Key');

        return $next($request);
    }
}
