<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Panel SektorCMS istnieje tylko w trybie wielu instalacji, na domenie centralnej (MountTenant ustawia tryb). */
class EnsureSaasPanel
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('sektorcms.tenancy') && $request->attributes->get(MountTenant::LANDLORD), 404);

        return $next($request);
    }
}
