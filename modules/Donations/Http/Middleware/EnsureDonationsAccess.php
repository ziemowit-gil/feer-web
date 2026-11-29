<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Donations\Services\ModuleAccess;
use Symfony\Component\HttpFoundation\Response;

class EnsureDonationsAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(ModuleAccess::allows($request->user()), 403, 'Nie masz dostępu do modułu Darowizny i zbiórki. Dostęp nadaje administrator.');

        return $next($request);
    }
}
