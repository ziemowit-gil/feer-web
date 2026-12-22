<?php

declare(strict_types=1);

namespace Modules\WecmsHub\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\WecmsHub\Support\DemoGate;
use Symfony\Component\HttpFoundation\Response;

/** Wersja demo: bez wpisania loginu i hasła pokazuje stronę „To jest wersja demo”. Zalogowani w CMS przechodzą. */
class DemoGateMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Po terminie: „Demo straciło ważność” dla odwiedzających i kont demo; administratorzy CMS logują się dalej.
        if (DemoGate::expired() && ! $request->is('wecms-hub/*', 'up', 'login', 'logout', 'two-factor*', 'forgot-password', 'reset-password*')) {
            $user = $request->user();
            if ($user === null || str_starts_with((string) \Illuminate\Support\Str::after((string) $user->email, '@'), 'demo.')) {
                return response()
                    ->view('wecms-hub::demo-expired', ['siteName' => self::siteName()], 403)
                    ->header('X-Robots-Tag', 'noindex, nofollow')
                    ->header('Cache-Control', 'no-store');
            }
        }

        $fingerprint = DemoGate::fingerprint();
        if ($fingerprint === null
            || $request->is('wecms-hub/*', 'wersja-demo', 'up')
            || $request->user() !== null
            || hash_equals($fingerprint, (string) $request->session()->get(DemoGate::SESSION_KEY))) {
            return $next($request);
        }

        $read = in_array($request->method(), ['GET', 'HEAD'], true);
        $next = $read ? $request->getRequestUri() : '/';

        return response()
            ->view('wecms-hub::demo-gate', ['next' => $next, 'siteName' => self::siteName()], $read ? 200 : 403)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store');
    }

    private static function siteName(): string
    {
        try {
            return (string) (\App\Models\SiteSetting::current()->site_name ?? config('app.name'));
        } catch (\Throwable) {
            return (string) config('app.name');
        }
    }
}
