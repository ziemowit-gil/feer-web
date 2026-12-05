<?php

declare(strict_types=1);

namespace Modules\WecmsHub\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Modules\WecmsHub\Support\HubSso;
use Modules\WecmsHub\Support\HubState;

/** Wejście do panelu z usługi weCMS bez hasła (link jednorazowy, ważny minutę). */
class SsoController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_if(HubState::selfAdmin(), 403, 'Ta witryna jest w samodzielnej administracji. Usługa weCMS nie ma dostępu do panelu.');

        $data = HubSso::verify((string) $request->query('t', ''), $request->getHost());
        abort_if($data === null || $data['act'] !== '', 403, 'Link logowania z usługi weCMS jest nieprawidłowy albo wygasł. Kliknij przycisk w usłudze jeszcze raz.');

        $user = HubSso::adminFor($data['email']);
        abort_if($user === null, 403, 'W tej instalacji nie ma aktywnego konta administratora.');

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put('login_method', 'wecms-hub');
        $request->session()->forget('login.2fa.user_id');

        Log::info('weCMS: logowanie administratora z usługi', ['user_id' => $user->id, 'przez' => $data['by'], 'ip' => $request->ip()]);

        return redirect()->route('dashboard');
    }
}
