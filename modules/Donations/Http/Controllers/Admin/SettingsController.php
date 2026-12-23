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
            'panelOverride' => $this->license->panelOverrideAllowed(),
            'users' => auth()->user()?->isAdmin()
                ? User::query()->where('role', '!=', User::ROLE_ADMIN)->orderBy('name')->get(['id', 'name', 'email', 'role'])
                : collect(),
            'granted' => \Illuminate\Support\Facades\Schema::hasColumn('dn_user_access', 'role')
                ? UserAccess::query()->pluck('role', 'user_id')->all()
                : UserAccess::query()->pluck('user_id')->mapWithKeys(fn ($id) => [$id => 'manager'])->all(),
            'siteTemplate' => \Modules\Donations\Services\Themes::siteTemplate(),
            'campaigns' => \Modules\Donations\Models\Campaign::query()->where('status', '!=', 'draft')->latest()->get(['id', 'title', 'status']),
        ]);
    }

    /** Plan i data ważności ustawiane ręcznie (tylko gdy DONATIONS_LICENSE_PANEL=true). */
    public function plan(Request $request): RedirectResponse
    {
        abort_unless($this->license->panelOverrideAllowed(), 403, 'Ręczne ustawianie planu jest wyłączone na tej instalacji (DONATIONS_LICENSE_PANEL).');
        $data = $request->validate([
            'manual_plan' => ['nullable', 'in:basic,pro'],
            'manual_expires_at' => ['nullable', 'date_format:Y-m-d'],
            'manual_note' => ['nullable', 'string', 'max:160'],
        ]);
        Settings::setMany([
            'manual_plan' => $data['manual_plan'] ?? '',
            'manual_expires_at' => filled($data['manual_plan'] ?? null) ? ($data['manual_expires_at'] ?? null) : null,
            'manual_note' => $data['manual_note'] ?? '',
        ]);
        $state = $this->license->state(refresh: true);

        return back()->with('status', 'Plan licencji zapisany. Stan: ' . $state['message']);
    }

    /** Pasek zbiórki: zapis z panelu na stronie głównej. */
    public function bar(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bar_position' => ['required', 'in:' . implode(',', array_keys(\Modules\Donations\Support\CampaignBar::POSITIONS))],
            'bar_scope' => ['required', 'in:' . implode(',', array_keys(\Modules\Donations\Support\CampaignBar::SCOPES))],
            'bar_campaign_id' => ['nullable', 'integer', 'exists:dn_campaigns,id'],
        ]);
        Settings::setMany([
            'bar_enabled' => $request->boolean('bar_enabled'),
            'bar_position' => $data['bar_position'],
            'bar_scope' => $data['bar_scope'],
            'bar_campaign_id' => $data['bar_campaign_id'] ?? null,
        ]);

        return redirect()->to(url()->previous() ?: url('/'))->with('dn_bar_status', 'Ustawienia paska zbiórki zapisane.');
    }

    /** Usuwa wpłaty i wpłaty cykliczne z testowego dostawcy płatności. */
    public function purgeTest(): RedirectResponse
    {
        $payments = \Modules\Donations\Models\Payment::query()->where('is_test', true)->count();
        \Modules\Donations\Models\Payment::query()->where('is_test', true)->delete();
        $subs = \Modules\Donations\Models\Subscription::query()->where('gateway', 'test')->count();
        \Modules\Donations\Models\Subscription::query()->where('gateway', 'test')->delete();
        \Modules\Donations\Models\Campaign::query()->each(fn ($c) => $c->recalculateTotals());

        return back()->with('status', "Usunięto dane testowe: {$payments} wpłat i {$subs} wpłat cyklicznych.");
    }

    /** Dostęp do modułu dla wybranych użytkowników (niezależnie od roli). */
    public function access(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'roles' => ['nullable', 'array'],
            'roles.*' => ['nullable', 'in:' . implode(',', array_keys(ModuleAccess::ROLES))],
        ]);
        $requested = array_filter((array) ($data['roles'] ?? []), fn ($r) => filled($r));
        $allowed = User::query()->whereIn('id', array_map('intval', array_keys($requested)))->where('role', '!=', User::ROLE_ADMIN)->pluck('id')->all();
        $assign = array_intersect_key($requested, array_flip($allowed));
        ModuleAccess::sync($assign, $request->user());
        $n = count($assign);

        return back()->with('status', 'Role zapisane: ' . $n . ' ' . ($n === 1 ? 'osoba' : ($n >= 2 && $n <= 4 ? 'osoby' : 'osób')) . ' z dostępem do modułu (poza administratorami).');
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
            'support_campaign_id' => ['nullable', function ($attr, $value, $fail) {
                if ($value !== 'off' && ! \Modules\Donations\Models\Campaign::query()->whereKey((int) $value)->exists()) {
                    $fail('Wybierz kampanię z listy.');
                }
            }],
            'theme' => ['nullable', 'in:' . implode(',', array_keys(\Modules\Donations\Services\Themes::choices()))],
            'theme_color' => ['nullable', 'required_if:theme,custom', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme_radius' => ['nullable', 'in:0,.375rem,.5rem,.75rem,1rem'],
            'layout_default' => ['nullable', 'string', 'max:2000'],
            'bar_position' => ['nullable', 'in:' . implode(',', array_keys(\Modules\Donations\Support\CampaignBar::POSITIONS))],
            'bar_scope' => ['nullable', 'in:home,all'],
            'bar_campaign_id' => ['nullable', 'integer', 'exists:dn_campaigns,id'],
        ], [
            'theme_color.required_if' => 'Przy motywie „Własny kolor” podaj kolor, np. #1752BF.',
            'theme_color.regex' => 'Kolor podaj w zapisie #RRGGBB, np. #1752BF.',
        ]);
        if (filled($data['theme_color'] ?? null) && \Modules\Donations\Services\Themes::contrast($data['theme_color'], '#FFFFFF') < 4.5) {
            return back()->withInput()->withErrors(['theme_color' => sprintf(
                'Kolor %s ma za mały kontrast z białym tekstem (%.1f:1, potrzeba co najmniej 4,5:1). Wybierz ciemniejszy odcień.',
                $data['theme_color'], \Modules\Donations\Services\Themes::contrast($data['theme_color'], '#FFFFFF'))]);
        }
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
            'support_campaign_id' => $data['support_campaign_id'] ?? null,
            'theme' => $data['theme'] ?? 'auto',
            'theme_color' => strtoupper((string) ($data['theme_color'] ?? '')),
            'theme_radius' => $data['theme_radius'] ?? '.5rem',
            'only_polish' => $request->boolean('only_polish'),
            'bar_enabled' => $request->boolean('bar_enabled'),
            'bar_position' => $data['bar_position'] ?? 'top',
            'bar_scope' => $data['bar_scope'] ?? 'home',
            'bar_campaign_id' => $data['bar_campaign_id'] ?? null,
        ]);
        if (\Modules\Donations\Services\Layouts::builderEnabled() && filled($data['layout_default'] ?? null)) {
            Settings::set('layout_default', \Modules\Donations\Services\Layouts::normalize($data['layout_default']));
        }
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
