<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Donations\Services\ModuleAccess;
use Symfony\Component\HttpFoundation\Response;

/** Dostęp do panelu modułu; z parametrem sprawdza uprawnienie roli, np. `EnsureDonationsAccess:payments.export`. */
class EnsureDonationsAccess
{
    public function handle(Request $request, Closure $next, ?string $ability = null): Response
    {
        $user = $request->user();
        abort_unless(ModuleAccess::allows($user), 403, 'Nie masz dostępu do modułu Darowizny i zbiórki. Dostęp nadaje administrator.');
        if ($ability !== null) {
            abort_unless(ModuleAccess::can($user, $ability), 403, 'Twoja rola w module (' . ModuleAccess::roleLabel(ModuleAccess::role($user)) . ') nie obejmuje tej części. Zmienić rolę może administrator.');
        }

        return $next($request);
    }
}
