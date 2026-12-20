<?php

namespace App\Multitenancy;

use Illuminate\Http\Request;
use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\TenantFinder\TenantFinder;

/**
 * Najpierw własna domena instalacji, potem pierwszy segment ścieżki na domenie centralnej (app.sektorcms.pl/<slug>).
 * Sposób dopasowania zapisuje w atrybucie żądania `tenant_matched_by` (domain | path).
 */
class DomainOrPathTenantFinder extends TenantFinder
{
    public const MATCHED_BY = 'tenant_matched_by';

    public function findForRequest(Request $request): ?IsTenant
    {
        $host = strtolower($request->getHost());

        if ($host !== config('sektorcms.central_domain')) {
            $tenant = Tenant::query()->notArchived()->where('domain', $host)->first();
            $request->attributes->set(self::MATCHED_BY, $tenant ? 'domain' : null);

            return $tenant;
        }

        $slug = Tenant::normalizeSlug(explode('/', ltrim($request->getPathInfo(), '/'), 2)[0]);

        if ($slug === '' || ! Tenant::isValidSlug($slug)) {
            return null;
        }

        $tenant = Tenant::query()->notArchived()->where('slug', $slug)->first();
        $request->attributes->set(self::MATCHED_BY, $tenant ? 'path' : null);

        return $tenant;
    }
}
