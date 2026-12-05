<?php

declare(strict_types=1);

namespace Modules\WecmsHub\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Edition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\WecmsHub\Support\HubClient;
use Modules\WecmsHub\Support\HubState;
use RuntimeException;

class HubController extends Controller
{
    public function index(): View
    {
        return view('wecms-hub::index', [
            'connected' => HubClient::connected(),
            'tokenFromEnv' => HubClient::tokenFromEnv(),
            'snapshot' => HubState::snapshot(),
            'syncedAt' => HubState::get('synced_at'),
            'error' => HubState::get('error'),
            'hubUrl' => HubClient::url(),
            'edition' => Edition::current(),
            'editionReason' => Edition::reason(),
            'selfAdmin' => HubState::selfAdmin(),
            'selfAdminAt' => HubState::get('self_admin_at'),
        ]);
    }

    public function connect(Request $request): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'regex:/^wch_[A-Za-z0-9]{40}$/']], [
            'token.regex' => 'To nie wygląda na token witryny (zaczyna się od „wch_”, 44 znaki).',
        ]);

        HubState::storeToken($data['token']);

        try {
            HubClient::sync();
        } catch (RuntimeException $e) {
            return redirect()->route('admin.wecms-hub.index')->with('error', 'Token zapisany, ale połączenie się nie udało: '.$e->getMessage());
        }

        return redirect()->route('admin.wecms-hub.index')->with('status', 'Połączono z usługą weCMS.');
    }

    public function disconnect(): RedirectResponse
    {
        HubState::forget();

        return redirect()->route('admin.wecms-hub.index')->with('status', 'Rozłączono. Klucze pobrane z usługi przestały być używane.');
    }

    /** Oddaj do samodzielnej administracji: usługa traci logowanie do panelu i zarządzanie kontami. */
    public function selfAdmin(): RedirectResponse
    {
        HubState::setSelfAdmin(true);
        $this->reportQuietly();

        return back()->with('status', 'Witryna jest w samodzielnej administracji. Usługa weCMS nie zaloguje się już do panelu ani nie zmieni kont.');
    }

    public function restoreAccess(): RedirectResponse
    {
        HubState::setSelfAdmin(false);
        $this->reportQuietly();

        return back()->with('status', 'Usługa weCMS znowu może logować się do panelu i zarządzać kontami demo.');
    }

    /** Raport do usługi po zmianie, bez komunikatu o błędzie (usługa dowie się przy następnej synchronizacji). */
    private function reportQuietly(): void
    {
        if (! HubClient::connected()) {
            return;
        }
        try {
            HubClient::sync();
        } catch (\Throwable) {
        }
    }

    public function sync(): RedirectResponse
    {
        try {
            HubClient::sync();
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Odświeżono stan licencji i płatności.');
    }

    public function order(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product' => ['nullable', 'string', 'max:50'],
            'subscription' => ['nullable', 'integer'],
        ]);

        try {
            $url = HubClient::order($data['product'] ?? null, isset($data['subscription']) ? (int) $data['subscription'] : null);
            HubClient::sync();
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->away($url);
    }
}
