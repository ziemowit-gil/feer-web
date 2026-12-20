<?php

namespace App\Http\Controllers\SaaS;

use App\Http\Controllers\Controller;
use App\SaaS\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function show()
    {
        if (Auth::guard('landlord')->check()) {
            return redirect()->route('saas.dashboard');
        }

        return view('saas.auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $guard = Auth::guard('landlord');

        if (! $guard->attempt(['email' => $data['email'], 'password' => $data['password'], 'is_active' => true], $request->boolean('remember'))) {
            Activity::record('auth.failed', 'Nieudane logowanie: '.$data['email']);

            return back()->withErrors(['email' => 'Nieprawidłowy e-mail lub hasło.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $guard->user()->forceFill(['last_login_at' => now()])->save();
        Activity::record('auth.login', 'Logowanie do panelu');

        return redirect()->intended(route('saas.dashboard'));
    }

    public function logout(Request $request)
    {
        Activity::record('auth.logout', 'Wylogowanie z panelu');
        Auth::guard('landlord')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('saas.login');
    }
}
