<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use App\Multitenancy\DomainOrPathTenantFinder;
use App\Multitenancy\Tenant;
use App\SaaS\DomainVerifier;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * SektorCMS w trybie wielu instalacji (pierwszy w stosie globalnym, przed routerem):
 *  - app.sektorcms.pl/panel… → panel SektorCMS na bazie centralnej (tryb „landlord”, bez instalacji);
 *  - własna domena instalacji → instalacja bez zmian w adresach;
 *  - app.sektorcms.pl/<slug>/… → instalacja zamontowana pod prefiksem jak w podkatalogu (router widzi /aktualnosci,
 *    url()/route() dają app.sektorcms.pl/<slug>/aktualnosci); przy zweryfikowanej domenie 301 na domenę.
 */
class MountTenant
{
    public const LANDLORD = 'sektorcms_landlord';

    private static string|false|null $originalRoot = false;

    /** @var array<string, mixed>|null */
    private static ?array $landlordRestore = null;

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('sektorcms.tenancy')) {
            return $next($request);
        }

        $host = strtolower($request->getHost());
        $isCentral = $host === config('sektorcms.central_domain');
        $segment = explode('/', ltrim($request->getPathInfo(), '/'), 2)[0];

        if ($isCentral && (strtolower($segment) === self::panelPath() || $request->getPathInfo() === '/up')) {
            return $next($this->enterLandlord($request));
        }

        $tenant = Tenant::current();

        if (! $tenant) {
            $tenant = app(DomainOrPathTenantFinder::class)->findForRequest($request);
            $tenant?->makeCurrent();
        }

        if (! $tenant) {
            return $isCentral && $segment === ''
                ? $this->page('landing', 200)
                : $this->page('unavailable', 404, ['title' => 'Nie ma takiej strony', 'text' => 'Pod tym adresem nie działa żadna strona SektorCMS. Sprawdź, czy adres jest poprawny.']);
        }

        // Sprawdzenie własnej domeny (DomainVerifier): odpowiadamy także wtedy, gdy instalacja jest wstrzymana.
        if ($request->getPathInfo() === DomainVerifier::PROBE_PATH && $tenant->domain !== null && $host === $tenant->domain) {
            return response((string) $tenant->domain_verification_token, 200, [
                'Content-Type' => 'text/plain; charset=UTF-8',
                'Cache-Control' => 'no-store',
                'X-Robots-Tag' => 'noindex',
            ]);
        }

        if (! $tenant->isAccessible()) {
            return $this->page('unavailable', 503, [
                'title' => 'Strona jest chwilowo niedostępna',
                'text' => 'Strona '.$tenant->name.' jest wstrzymana. Jeśli zarządzasz tą stroną, skontaktuj się z obsługą SektorCMS.',
            ]);
        }

        $matchedBy = $request->attributes->get(DomainOrPathTenantFinder::MATCHED_BY)
            ?? ($host === $tenant->domain ? 'domain' : 'path');

        if ($matchedBy === 'domain') {
            return $this->blockInstaller($request) ?? $next($request);
        }

        $rest = substr($request->getPathInfo(), strlen('/'.$segment));
        $query = $request->getQueryString();
        $suffix = ($rest === '' ? '/' : $rest).($query ? '?'.$query : '');

        if ($tenant->hasVerifiedDomain() && config('sektorcms.redirect_path_to_domain')) {
            return redirect()->away($tenant->domainUrl().$suffix, 301);
        }

        if ($segment !== $tenant->slug) {
            return redirect()->away($request->getSchemeAndHttpHost().'/'.$tenant->slug.$suffix, 301);
        }

        $mounted = $this->mount($request, $tenant->slug);

        return $this->blockInstaller($mounted) ?? $next($mounted);
    }

    public static function panelPath(): string
    {
        return strtolower(trim((string) config('sektorcms.panel_path', 'panel'), '/'));
    }

    public static function inLandlordMode(): bool
    {
        return (bool) app('request')->attributes->get(self::LANDLORD);
    }

    /** W panelu nie ma ustawień witryny; widoki i kod CMS dostają pusty obiekt zamiast zapytania do bazy. */
    public static function bindLandlordSiteSettings(): void
    {
        app()->instance(SiteSetting::CURRENT_SITE_BINDING, (new SiteSetting)->forceFill(['site_name' => 'SektorCMS']));
    }

    private function enterLandlord(Request $request): Request
    {
        $request->attributes->set(self::LANDLORD, true);
        Tenant::forgetCurrent();

        self::$landlordRestore = [
            'database.default' => config('database.default'),
            'session.driver' => config('session.driver'),
            'session.cookie' => config('session.cookie'),
            'session.path' => config('session.path'),
            'cache.default' => config('cache.default'),
        ];

        config([
            'database.default' => config('multitenancy.landlord_database_connection_name') ?: 'landlord',
            'session.cookie' => 'sektorcms_panel_session',
            'session.path' => '/'.self::panelPath(),
        ]);

        // Sesja i pamięć podręczna w bazie mają tabele tylko w bazach instalacji.
        if (config('session.driver') === 'database') {
            config(['session.driver' => 'file']);
        }

        if (config('cache.default') === 'database') {
            config(['cache.default' => 'file']);
        }

        self::bindLandlordSiteSettings();

        return $request;
    }

    private function mount(Request $request, string $prefix): Request
    {
        self::$originalRoot = \Closure::bind(fn () => $this->forcedRoot, app('url'), \Illuminate\Routing\UrlGenerator::class)();
        $root = $request->getSchemeAndHttpHost();

        $server = $request->server->all();
        $server['SCRIPT_NAME'] = '/'.$prefix.'/index.php';
        $server['PHP_SELF'] = '/'.$prefix.'/index.php';
        $server['SCRIPT_FILENAME'] = public_path('index.php');

        if (rtrim($request->getPathInfo(), '/') === '/'.$prefix) {
            $query = $request->getQueryString();
            $server['REQUEST_URI'] = '/'.$prefix.'/'.($query ? '?'.$query : '');
        }

        $mounted = $request->duplicate(null, null, null, null, null, $server);
        $mounted->attributes->set('tenant_slug', $prefix);

        app()->instance('request', $mounted);
        URL::forceRootUrl($root.'/'.$prefix);
        URL::useAssetOrigin($root);

        return $mounted;
    }

    private function blockInstaller(Request $request): ?Response
    {
        return $request->is('install', 'install/*')
            ? $this->page('unavailable', 404, ['title' => 'Nie ma takiej strony', 'text' => 'Nowe strony SektorCMS zakłada się w panelu SektorCMS.'])
            : null;
    }

    private function page(string $view, int $status, array $data = []): Response
    {
        return response()->view('sektorcms.'.$view, $data, $status);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (self::$originalRoot !== false) {
            URL::forceRootUrl(self::$originalRoot);
            URL::useAssetOrigin(null);
            self::$originalRoot = false;
        }

        if (config('sektorcms.tenancy') && app()->runningUnitTests()) {
            Tenant::forgetCurrent();
        }

        if (self::$landlordRestore !== null) {
            config(self::$landlordRestore);
            self::$landlordRestore = null;
            app()->forgetInstance(SiteSetting::CURRENT_SITE_BINDING);
        }
    }
}
