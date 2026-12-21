<?php

use App\Http\Middleware\EnsureCanManageSites;
use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsureSiteAvailable;
use App\Http\Middleware\EnsureTwoFactorSetup;
use App\Http\Middleware\EnsureUserCanAccessModule;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\HandleRedirects;
use App\Http\Middleware\MinifyHtmlResponse;
use App\Http\Middleware\ResolveAdminActiveSite;
use App\Http\Middleware\ResolveCurrentSite;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Newsletter: wypis one-click z klienta poczty (RFC 8058) i webhooki dostawców nie mają tokenu CSRF.
        $middleware->validateCsrfTokens(except: ['n/u/*', 'n/webhook/*', 'cookie-consent']);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'module' => EnsureModuleEnabled::class,
            'edition' => \App\Http\Middleware\EnsureEditionAllows::class,
            'module-access' => EnsureUserCanAccessModule::class,
            '2fa' => EnsureTwoFactorSetup::class,
            'can-manage-sites' => EnsureCanManageSites::class,
        ]);

        // Rozpoznanie witryny (domena albo prefiks ścieżki, patrz ResolveCurrentSite) musi zadziałać PRZED dopasowaniem
        // trasy, bo przy prefiksie podmienia żądanie (baseUrl), a także zanim ktokolwiek dotknie
        // SiteSetting::current(). Dlatego jest w stosie globalnym, tuż przed routerem.
        $middleware->append(ResolveCurrentSite::class);

        // Host z Workera Cloudflare (proxy dla domen witryn, np. materialy.feer.org.pl) — przed rozpoznaniem witryny.
        $middleware->prepend(\App\Http\Middleware\TrustedForwardedHost::class);

        // Grupę „web” uzupełniamy tutaj, a nie przez $router->pushMiddlewareToGroup() w providerach: gdy pakiet lub moduł
        // wywoła potem metodę kernela (np. appendMiddlewareToGroup), kernel nadpisuje grupy routera i takie wpisy znikają.
        $middleware->web(prepend: [
            // Krótkie adresy portali kategorii: {adres}.feer.org.pl → /portal/{adres}.
            \App\Http\Middleware\RedirectPortalSubdomain::class,
            HandleRedirects::class,
        ]);

        // Przełącznik aktywnej witryny w panelu admina (patrz
        // Admin\ActiveSiteController) — działa niezależnie od rozpoznawania
        // po domenie/ścieżce na froncie.
        $middleware->group('admin-site', [
            ResolveAdminActiveSite::class,
        ]);

        // ResolveAdminActiveSite (panel) musi znać aktywną witrynę (i przełączyć się
        // na witrynę rekordu z adresu) zanim SubstituteBindings odpyta modele przez forCurrentSite().
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: ResolveAdminActiveSite::class,
        );

        // Tryb konserwacji — dopięty na końcu grupy „web” (po starcie sesji, więc
        // rozpoznaje zalogowanych użytkowników panelu).
        $middleware->web(append: [
            // Ważność konta (od–do) i ograniczenia podczas przełączenia na cudze konto.
            \App\Http\Middleware\GuardAccountSession::class,
            // Zdjęcia HEIC/HEIF z formularzy → WebP przed walidacją.
            \App\Http\Middleware\ConvertHeicUploads::class,
            EnsureSiteAvailable::class,
            MinifyHtmlResponse::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'mcp/*'),
        );

        // Błędy HTTP (400, 403, 404, 419, 429, 500 itd.) w panelu administracyjnym
        // renderujemy w stylu strony frontowej (breadcrumbs + baner marki), zamiast
        // domyślnych widoków resources/views/errors/*.blade.php przeznaczonych dla
        // frontu bez kontekstu panelu.
        $exceptions->render(function (\Throwable $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            // Niezalogowany (przekierowanie do logowania), błędy walidacji (powrót do formularza) i gotowe odpowiedzi
            // obsługuje framework — także przy APP_DEBUG=false. Wcześniej trafiały niżej jako „nie-HTTP” i dawały 500.
            if ($e instanceof \Illuminate\Auth\AuthenticationException
                || $e instanceof \Illuminate\Validation\ValidationException
                || $e instanceof \Illuminate\Http\Exceptions\HttpResponseException) {
                return null;
            }

            $adminPrefix = config('app.admin_prefix', 'admin');

            if (! $request->is($adminPrefix, $adminPrefix.'/*')) {
                return null;
            }

            $isHttpException = $e instanceof HttpExceptionInterface;

            // Nieoczekiwane (nie-HTTP) wyjątki z APP_DEBUG=true zostawiamy debugerowi
            // (Ignition/Whoops) — tak jak przy standardowym zachowaniu frameworka.
            if (! $isHttpException && config('app.debug')) {
                return null;
            }

            $status = $isHttpException ? $e->getStatusCode() : 500;

            if ($status < 400) {
                return null;
            }

            try {
                return response()->view('errors.admin.default', [
                    'status' => $status,
                ], $status, $isHttpException ? $e->getHeaders() : []);
            } catch (\Throwable) {
                return null;
            }
        });
    })->create();
