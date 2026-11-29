<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use App\Models\User;
use Modules\Donations\Models\UserAccess;
use Modules\Donations\Services\ModuleAccess;
use Modules\Donations\Services\Settings;

class SettingsController extends AdminController
{
    public function edit(): View
    {
        return view('donations::admin.settings', [
            'settings' => Settings::all(),
            'licenseState' => $this->license->state(),
            'host' => $this->license->host(),
            'features' => $this->license->features(),
            'isAdmin' => (bool) auth()->user()?->isAdmin(),
            'users' => auth()->user()?->isAdmin()
                ? User::query()->where('role', '!=', User::ROLE_ADMIN)->orderBy('name')->get(['id', 'name', 'email', 'role'])
                : collect(),
            'granted' => UserAccess::query()->pluck('user_id')->all(),
        ]);
    }

    /** Dostęp do modułu dla wybranych użytkowników (niezależnie od roli). */
    public function access(Request $request): RedirectResponse
    {
        $data = $request->validate(['users' => ['nullable', 'array'], 'users.*' => ['integer', 'exists:users,id']]);
        $ids = User::query()->whereIn('id', $data['users'] ?? [])->where('role', '!=', User::ROLE_ADMIN)->pluck('id')->all();
        ModuleAccess::sync($ids, $request->user());

        return back()->with('status', 'Dostęp zapisany: ' . count($ids) . ' ' . (count($ids) === 1 ? 'osoba' : 'osób') . ' poza administratorami.');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'license_key' => ['nullable', 'string', 'max:2000'],
            'org_name' => ['nullable', 'string', 'max:200'],
            'org_address' => ['nullable', 'string', 'max:500'],
            'org_krs' => ['nullable', 'string', 'max:20'],
            'org_nip' => ['nullable', 'string', 'max:20'],
            'org_email' => ['nullable', 'email', 'max:190'],
            'notify_email' => ['nullable', 'email', 'max:190'],
            'webhook_url' => ['nullable', 'url:https', 'max:500'],
        ]);
        $keyChanged = trim((string) ($data['license_key'] ?? '')) !== (string) Settings::get('license_key');

        Settings::setMany([
            'license_key' => trim((string) ($data['license_key'] ?? '')),
            'org_name' => $data['org_name'] ?? '',
            'org_address' => $data['org_address'] ?? '',
            'org_krs' => $data['org_krs'] ?? '',
            'org_nip' => $data['org_nip'] ?? '',
            'org_email' => $data['org_email'] ?? '',
            'notify_email' => $data['notify_email'] ?? '',
            'pdf_enabled' => $request->boolean('pdf_enabled'),
            'webhook_enabled' => $request->boolean('webhook_enabled'),
            'webhook_url' => $data['webhook_url'] ?? '',
            'webhook_secret' => Settings::get('webhook_secret') ?: Str::random(40),
        ]);
        if ($request->boolean('regenerate_secret')) {
            Settings::set('webhook_secret', Str::random(40));
        }
        if ($keyChanged) {
            $this->license->state(refresh: true);
        }

        return back()->with('status', 'Ustawienia zapisane.');
    }

    public function checkLicense(): RedirectResponse
    {
        $state = $this->license->state(refresh: true);

        return back()->with(in_array($state['status'], ['valid', 'grace'], true) ? 'status' : 'error', $state['message']);
    }
}
