<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Donations\Gateways\GatewayFactory;
use Modules\Donations\Models\BankAccount;
use Modules\Donations\Models\Campaign;
use Modules\Donations\Services\Money;

class CampaignController extends AdminController
{
    private const TRANSLATED = ['title', 'lead', 'body', 'thank_you', 'reward_description', 'image_alt'];

    public function index(): View
    {
        return view('donations::admin.campaigns.index', [
            'campaigns' => Campaign::query()->withCount(['payments as completed_count' => fn ($q) => $q->where('status', 'completed')])->latest()->paginate(25),
            'canManage' => $this->license->canManage() && \Modules\Donations\Services\ModuleAccess::can(auth()->user(), 'campaigns.manage'),
        ]);
    }

    public function create(): View
    {
        $this->ensureCanManage();
        $campaign = new Campaign([
            'status' => 'draft', 'type' => 'general', 'layout' => 'single', 'payment_mode' => 'online', 'currency' => 'PLN',
            'allow_one_time' => true, 'min_amount' => 500, 'max_amount' => 10000000, 'allow_custom_amount' => true,
            'default_frequency' => 'one_time', 'ticker_limit' => 5, 'show_donors_count' => true,
        ]);

        return $this->form($campaign);
    }

    public function edit(Campaign $campaign): View
    {
        return $this->form($campaign->load(['impactTiers', 'externalContributions']));
    }

    private function form(Campaign $campaign): View
    {
        return view('donations::admin.campaigns.form', [
            'campaign' => $campaign,
            'features' => $this->license->features(),
            'canManage' => $this->license->canManage() && \Modules\Donations\Services\ModuleAccess::can(auth()->user(), 'campaigns.manage'),
            'canContributions' => \Modules\Donations\Services\ModuleAccess::can(auth()->user(), 'contributions.manage'),
            'gatewayCodes' => array_values(array_diff(array_keys(GatewayFactory::MAP), ['test'])),
            'bankAccounts' => BankAccount::query()->orderBy('sort')->get(),
            'locales' => config('donations.locales'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureCanManage();
        $campaign = new Campaign();
        $this->save($request, $campaign);

        return redirect()->route('admin.donations_module.campaigns.edit', $campaign)->with('status', 'Kampania zapisana.');
    }

    public function update(Request $request, Campaign $campaign): RedirectResponse
    {
        $this->ensureCanManage();
        $this->save($request, $campaign);

        return redirect()->route('admin.donations_module.campaigns.edit', $campaign)->with('status', 'Zmiany zapisane.');
    }

    public function destroy(Campaign $campaign): RedirectResponse
    {
        $this->ensureCanManage();
        if ($campaign->payments()->exists()) {
            $campaign->update(['status' => 'ended']);

            return redirect()->route('admin.donations_module.campaigns.index')->with('status', 'Kampania ma wpłaty, więc nie można jej usunąć — oznaczono ją jako zakończoną.');
        }
        \Modules\Donations\Services\ContentPages::forgetCampaign($campaign);
        $campaign->delete();

        return redirect()->route('admin.donations_module.campaigns.index')->with('status', 'Kampania usunięta.');
    }

    /** Edytor na żywo: zapis jednego pola tekstowego w języku strony (tytuł, wstęp, opis). */
    public function live(Request $request, Campaign $campaign): \Illuminate\Http\JsonResponse
    {
        $this->ensureCanManage();
        $data = $request->validate([
            'field' => ['required', 'in:title,lead,body'],
            'locale' => ['required', Rule::in(array_keys(config('donations.locales')))],
            'value' => ['nullable', 'string', 'max:20000'],
        ]);
        $value = trim(str_replace("\r", '', (string) ($data['value'] ?? '')));
        if ($data['field'] === 'title' && $value === '' && $data['locale'] === 'pl') {
            return response()->json(['message' => 'Tytuł po polsku nie może być pusty.'], 422);
        }
        $values = (array) ($campaign->{$data['field']} ?? []);
        if ($value === '') {
            unset($values[$data['locale']]);
        } else {
            $values[$data['locale']] = $data['field'] === 'title' ? mb_substr($value, 0, 200) : $value;
        }
        $campaign->forceFill([$data['field'] => $values ?: null])->save();

        return response()->json(['ok' => true, 'message' => 'Zapisano.']);
    }

    /** Edytor na żywo: kolejność i ukrycie sekcji (kreator układów, PRO). */
    public function liveLayout(Request $request, Campaign $campaign): \Illuminate\Http\JsonResponse
    {
        $this->ensureCanManage();
        if (! \Modules\Donations\Services\Layouts::builderEnabled()) {
            return response()->json(['message' => 'Zmiana układu jest w planie PRO.'], 403);
        }
        $data = $request->validate(['layout' => ['required', 'array']]);
        $layout = \Modules\Donations\Services\Layouts::normalize($data['layout']);
        $campaign->forceFill(['layout_config' => $layout])->save();

        return response()->json(['ok' => true, 'message' => 'Układ zapisany.', 'layout' => $layout]);
    }

    private function save(Request $request, Campaign $campaign): void
    {
        $data = $request->validate([
            'title.pl' => ['required', 'string', 'max:200'],
            'title.*' => ['nullable', 'string', 'max:200'],
            'lead.*' => ['nullable', 'string', 'max:500'],
            'body.*' => ['nullable', 'string', 'max:20000'],
            'thank_you.*' => ['nullable', 'string', 'max:2000'],
            'reward_description.*' => ['nullable', 'string', 'max:1000'],
            'image_alt.*' => ['nullable', 'string', 'max:250'],
            'slug' => ['nullable', 'string', 'max:120', 'alpha_dash', Rule::notIn(['moje-wplaty', 'platnosc']), Rule::unique('dn_campaigns', 'slug')->ignore($campaign->id)],
            'status' => ['required', Rule::in(array_keys(Campaign::STATUSES))],
            'type' => ['required', Rule::in(array_keys(Campaign::TYPES))],
            'layout' => ['required', Rule::in(array_keys(Campaign::LAYOUTS))],
            'theme' => ['nullable', Rule::in(array_diff(array_keys(\Modules\Donations\Services\Themes::choices()), ['auto']))],
            'payment_mode' => ['required', Rule::in(array_keys(Campaign::PAYMENT_MODES))],
            'currency' => ['required', Rule::in(config('donations.currencies'))],
            'goal_amount' => ['nullable', 'string', 'max:20'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'min_amount' => ['required', 'string', 'max:20'],
            'max_amount' => ['required', 'string', 'max:20'],
            'default_frequency' => ['required', 'in:one_time,monthly'],
            'gateways' => ['nullable', 'array'],
            'gateways.*' => [Rule::in(array_keys(GatewayFactory::MAP))],
            'bank_account_ids' => ['nullable', 'array'],
            'bank_account_ids.*' => ['integer'],
            'external_url' => ['nullable', 'url:https', 'max:500'],
            'embed_code' => ['nullable', 'string', 'max:5000'],
            'blik_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9 +]+$/'],
            'blik_phone_name' => ['nullable', 'string', 'max:120'],
            'ticker_limit' => ['nullable', 'integer', 'min:1', 'max:20'],
            'reward_min_amount' => ['nullable', 'string', 'max:20'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'tiers' => ['nullable', 'array', 'max:8'],
            'tiers.*.amount' => ['nullable', 'string', 'max:20'],
            'tiers.*.frequency' => ['nullable', 'in:any,one_time,monthly'],
            'tiers.*.description' => ['nullable', 'array'],
            'tiers.*.description.*' => ['nullable', 'string', 'max:300'],
            'tiers.*.icon' => ['nullable', 'string', 'max:60'],
            'tiers.*.image_url' => ['nullable', 'string', 'max:500'],
            'default_tier' => ['nullable', 'integer'],
            'layout_config' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach (self::TRANSLATED as $field) {
            $input = (array) $request->input($field, []);
            $kept = array_diff_key((array) ($campaign->{$field} ?? []), $input); // języki schowane w formularzu
            $campaign->{$field} = (Campaign::translationInput($input) + array_filter($kept, 'filled')) ?: null;
        }

        $allows = fn (string $f) => $this->license->allows($f);
        $layout = $data['layout'] === 'wizard' && ! $allows('multistep') ? 'single' : $data['layout'];
        $recurring = $request->boolean('allow_recurring') && $allows('recurring');
        $mode = $data['payment_mode'] === 'embed' && ! $allows('embed') ? 'online' : $data['payment_mode'];

        $campaign->fill([
            'slug' => ($data['slug'] ?? null) ?: ($campaign->slug ?: $this->uniqueSlug($data['title']['pl'])),
            'status' => $data['status'],
            'type' => $data['type'],
            'layout' => $layout,
            'payment_mode' => $mode,
            ...(\Illuminate\Support\Facades\Schema::hasColumn('dn_campaigns', 'theme') ? ['theme' => $data['theme'] ?? null] : []),
            // Kreator układów (PRO): bez planu zostaje dotychczasowy układ kampanii.
            ...(\Illuminate\Support\Facades\Schema::hasColumn('dn_campaigns', 'layout_config') && \Modules\Donations\Services\Layouts::builderEnabled()
                ? ['layout_config' => filled($data['layout_config'] ?? null) ? \Modules\Donations\Services\Layouts::normalize($data['layout_config']) : null] : []),
            'currency' => $data['currency'],
            'goal_amount' => $data['type'] === 'goal' && filled($data['goal_amount'] ?? null) ? Money::toMinor($data['goal_amount']) : null,
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'allow_one_time' => $request->boolean('allow_one_time') || ! $recurring,
            'allow_recurring' => $recurring,
            'default_frequency' => $recurring ? $data['default_frequency'] : 'one_time',
            'min_amount' => max(100, Money::toMinor($data['min_amount'])),
            'max_amount' => max(Money::toMinor($data['min_amount']), Money::toMinor($data['max_amount'])),
            'allow_custom_amount' => $request->boolean('allow_custom_amount'),
            'gateways' => array_values($data['gateways'] ?? []) ?: null,
            'external_url' => $data['external_url'] ?? null,
            'embed_code' => $data['embed_code'] ?? null,
            'offline_enabled' => $request->boolean('offline_enabled'),
            'bank_account_ids' => array_values(array_map('intval', $data['bank_account_ids'] ?? [])) ?: null,
            'blik_phone' => $data['blik_phone'] ?? null,
            'blik_phone_name' => $data['blik_phone_name'] ?? null,
            'ticker_enabled' => $request->boolean('ticker_enabled'),
            'ticker_limit' => (int) ($data['ticker_limit'] ?? 5),
            'show_donors_count' => $request->boolean('show_donors_count'),
            'rewards_enabled' => $request->boolean('rewards_enabled') && $data['type'] === 'goal',
            'reward_min_amount' => filled($data['reward_min_amount'] ?? null) ? Money::toMinor($data['reward_min_amount']) : null,
            'image_url' => $data['image_url'] ?? null,
        ]);
        $campaign->save();

        $campaign->impactTiers()->delete();
        $default = (int) $request->input('default_tier', -1);
        foreach (array_values($data['tiers'] ?? []) as $i => $tier) {
            $amount = Money::toMinor($tier['amount'] ?? '');
            if ($amount < 100) {
                continue;
            }
            $campaign->impactTiers()->create([
                'amount' => $amount,
                'frequency' => $tier['frequency'] ?? 'any',
                'description' => Campaign::translationInput($tier['description'] ?? []) ?: null,
                'icon' => $tier['icon'] ?? null,
                'image_url' => $tier['image_url'] ?? null,
                'is_default' => $i === $default,
                'sort' => $i,
            ]);
        }
        $campaign->update(['default_amount' => $campaign->impactTiers()->where('is_default', true)->value('amount')]);
        $campaign->recalculateTotals();
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'zbiorka';
        $slug = $base;
        for ($i = 2; Campaign::query()->where('slug', $slug)->exists(); $i++) {
            $slug = $base . '-' . $i;
        }

        return $slug;
    }
}
