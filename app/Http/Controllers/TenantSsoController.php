<?php

namespace App\Http\Controllers;

use App\Multitenancy\Tenant;
use App\SaaS\TenantSso;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Wejście z panelu SektorCMS do panelu instalacji jednorazowym linkiem (bez hasła i bez drugiego składnika). */
class TenantSsoController extends Controller
{
    public function __invoke(Request $request, TenantSso $sso)
    {
        $tenant = config('sektorcms.tenancy') ? Tenant::current() : null;
        abort_unless($tenant, 404);

        $user = $sso->consume($tenant, (string) $request->query('t', ''));

        if (! $user) {
            return redirect()->route('login')->with('status', 'Link logowania wygasł albo był już użyty. Wygeneruj nowy w panelu SektorCMS.');
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('login_method', 'sektorcms_sso');

        return redirect()->to(url(trim((string) config('app.admin_prefix', 'admin'), '/')));
    }
}
