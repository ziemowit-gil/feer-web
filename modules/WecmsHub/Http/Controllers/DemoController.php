<?php

declare(strict_types=1);

namespace Modules\WecmsHub\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\WecmsHub\Support\DemoGate;

/** Wejście do wersji demo po wpisaniu loginu i hasła. */
class DemoController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:200'],
            'next' => ['nullable', 'string', 'max:2000'],
        ], [
            'login.required' => 'Wpisz login.',
            'password.required' => 'Wpisz hasło.',
        ]);

        $next = (string) ($data['next'] ?? '/');
        if (! str_starts_with($next, '/') || str_starts_with($next, '//')) {
            $next = '/';
        }

        if (! DemoGate::check($data['login'], $data['password'])) {
            return redirect($next)->withInput($request->only('login'))
                ->withErrors(['login' => 'Login albo hasło są nieprawidłowe.']);
        }

        $request->session()->regenerate();
        $request->session()->put(DemoGate::SESSION_KEY, DemoGate::fingerprint());

        return redirect($next);
    }
}
