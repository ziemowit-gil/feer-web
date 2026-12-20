<?php

namespace App\Http\Middleware;

use App\Multitenancy\DomainOrPathTenantFinder;
use App\Multitenancy\Tenant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * SektorCMS w trybie wielu instalacji: ustala instalację (własna domena albo app.sektorcms.pl/<slug>)
 * i przy adresie ze ścieżką montuje aplikację pod prefiksem jak w podkatalogu — router widzi /aktualnosci,
 * a url()/route() generują app.sektorcms.pl/<slug>/aktualnosci. Musi działać przed routerem (stos globalny).
 */
class MountTenant
{
    private static string|false|null $originalRoot = false;

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('sektorcms.tenancy')) {
            return $next($request);
        }

        $tenant = Tenant::current();

        if (! $tenant) {
            $tenant = app(DomainOrPathTenantFinder::class)->findForRequest($request);
            $tenant?->makeCurrent();
        }

        if (! $tenant) {
            return $this->noTenant($request);
        }

        if (! $tenant->is_active) {
            abort(503, 'Ta instalacja SektorCMS jest wyłączona.');
        }

        $matchedBy = $request->attributes->get(DomainOrPathTenantFinder::MATCHED_BY)
            ?? (strtolower($request->getHost()) === $tenant->domain ? 'domain' : 'path');

        if ($matchedBy === 'domain') {
            return $next($request);
        }

        $rest = substr($request->getPathInfo(), strlen('/'.$tenant->slug));

        if ($tenant->domain && config('sektorcms.redirect_path_to_domain')) {
            $query = $request->getQueryString();

            return redirect()->away('https://'.$tenant->domain.($rest === '' ? '/' : $rest).($query ? '?'.$query : ''), 301);
        }

        return $next($this->mount($request, $tenant->slug));
    }

    private function noTenant(Request $request): Response
    {
        if (strtolower($request->getHost()) === config('sektorcms.central_domain') && in_array($request->getPathInfo(), ['/', '/up'], true)) {
            return response('SektorCMS', 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        abort(404);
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
    }
}
