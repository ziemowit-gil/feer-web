<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Demo ogólnodostępne (config/demo.php): przepuszcza odczyt, odrzuca każdy zapis. */
class DemoReadOnly
{
    public const MESSAGE = 'To jest demo SektorCMS. Możesz wszystko obejrzeć i wypróbować edytor, ale zmiany się nie zapisują.';

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('demo.enabled') || $request->isMethodSafe() || $request->is(...config('demo.allow', []))) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => false, 'message' => self::MESSAGE], 403);
        }

        return response()->view('demo.readonly', ['message' => self::MESSAGE, 'back' => $this->back($request)], 403);
    }

    private function back(Request $request): string
    {
        $referer = (string) $request->headers->get('referer');

        return str_starts_with($referer, $request->getSchemeAndHttpHost().'/') ? $referer : url('/');
    }
}
