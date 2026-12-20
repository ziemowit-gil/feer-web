<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SaasPanelAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('landlord');
        $user = $guard->user();

        if (! $user || ! $user->is_active) {
            if ($user) {
                $guard->logout();
            }

            return redirect()->guest(route('saas.login'));
        }

        Auth::shouldUse('landlord');

        return $next($request);
    }
}
