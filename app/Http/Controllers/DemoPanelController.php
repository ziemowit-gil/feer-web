<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Wejście do panelu demo bez hasła, na konto redaktora. Poza demem 404; konta administratora nie wpuszcza nigdy. */
class DemoPanelController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless(config('demo.enabled'), 404);

        $user = User::where('email', config('demo.email'))->first();
        abort_if(! $user || $user->isAdmin(), 404);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('login_method', 'demo');

        return redirect()->route('admin.dashboard');
    }
}
