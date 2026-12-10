<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Trasy Route::cmsAjax() przyjmują tylko żądania skryptu wecms-ajax.js (nagłówek X-WECMS-Request: 1). Odpowiedź
 * nie trafia do pamięci podręcznej przeglądarki ani pośredników (zawiera dane z sesji panelu).
 */
class EnsureCmsAjaxRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->header('X-WECMS-Request') !== '1') {
            return response()->json(['ok' => false, 'message' => 'To nie jest żądanie AJAX SektorCMS.', 'errors' => (object) [], 'flash' => []], 400);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Vary', 'X-WECMS-Request', false);

        return $response;
    }
}
