<?php

namespace App\Http\Middleware;

use App\Support\Performance\HtmlMediaOptimizer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Lazy loading obrazów i ramek oraz adresy CDN w odpowiedziach HTML frontu (HtmlMediaOptimizer).
 * Stoi wewnątrz FullPageCache, więc do cache trafia już poprawiony HTML. Panel admina pomijamy.
 */
class OptimizeHtmlMedia
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $admin = (string) config('app.admin_prefix', 'admin');
        if ($response instanceof StreamedResponse
            || $response instanceof BinaryFileResponse
            || $response->headers->has('X-No-Minify')
            || $response->headers->has('Content-Disposition')
            || ! str_contains(strtolower((string) $response->headers->get('Content-Type')), 'text/html')
            || $request->is($admin, $admin.'/*')) {
            return $response;
        }

        $html = $response->getContent();
        if (is_string($html) && $html !== '') {
            $response->setContent(HtmlMediaOptimizer::optimize($html, $request->getSchemeAndHttpHost()));
        }

        return $response;
    }
}
