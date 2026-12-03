<?php

declare(strict_types=1);

namespace Modules\Bip\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Bip\Support\BipActivation;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gdy BIP podmiotu nie jest uruchomiony w panelu usługi weCMS, każda strona BIP (publiczna i w panelu)
 * pokazuje „Moduł BIP nieaktywny”. Dotyczy tras bip.* i admin.bip* oraz strony głównej witryny BIP
 * (HomeController oddaje ją BipController::index, który oznacza żądanie atrybutem `bip_home`).
 */
final class EnsureBipActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (BipActivation::isActive()) {
            return $next($request);
        }

        if ($this->isBipRoute($request)) {
            return $this->inactive($request);
        }

        $response = $next($request);

        return $request->attributes->get('bip_home') ? $this->inactive($request) : $response;
    }

    private function isBipRoute(Request $request): bool
    {
        $name = (string) $request->route()?->getName();

        return $name !== '' && (str_starts_with($name, 'bip.') || $name === 'bip' || str_starts_with($name, 'admin.bip'));
    }

    private function inactive(Request $request): Response
    {
        return response()->view('bip::inactive', ['inAdmin' => str_starts_with((string) $request->route()?->getName(), 'admin.')], 503);
    }
}
