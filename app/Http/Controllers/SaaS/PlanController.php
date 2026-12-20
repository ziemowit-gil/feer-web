<?php

namespace App\Http\Controllers\SaaS;

use App\Http\Controllers\Controller;
use App\SaaS\Models\Activity;
use App\SaaS\Models\Plan;
use App\SaaS\Money;
use App\Support\Edition;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlanController extends Controller
{
    public function index()
    {
        return view('saas.plans.index', ['plans' => Plan::query()->withCount('tenants')->orderBy('sort')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('saas.plans.form', ['plan' => new Plan(['edition' => 'pro', 'vat_rate' => 23, 'is_public' => true, 'is_active' => true]), 'features' => self::features()]);
    }

    public function store(Request $request)
    {
        $plan = Plan::query()->create($this->validated($request, null));
        Activity::record('plan.created', "Dodano plan {$plan->name}");

        return redirect()->route('saas.plans.index')->with('status', 'Dodano plan.');
    }

    public function edit(Plan $plan)
    {
        return view('saas.plans.form', ['plan' => $plan, 'features' => self::features()]);
    }

    public function update(Request $request, Plan $plan)
    {
        $plan->update($this->validated($request, $plan));
        Activity::record('plan.updated', "Zmieniono plan {$plan->name}");

        return redirect()->route('saas.plans.index')->with('status', 'Zapisano plan.');
    }

    /** Funkcje płatne, które plan może włączać (bez rozwiązań tylko dla FEER). @return array<string, string> */
    public static function features(): array
    {
        return array_filter(
            (array) config('editions.features', []),
            fn (string $key) => ! Edition::isFeerOnly($key),
            ARRAY_FILTER_USE_KEY,
        );
    }

    private function validated(Request $request, ?Plan $plan): array
    {
        $money = function (string $attribute, mixed $value, \Closure $fail) {
            if (Money::parse((string) $value) === null) {
                $fail('Podaj kwotę, np. 49,00.');
            }
        };

        $data = $request->validate([
            'key' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9_-]+$/', Rule::unique(Plan::class, 'key')->ignore($plan?->id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'edition' => ['required', Rule::in(array_keys(Plan::EDITIONS))],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', Rule::in(array_keys(self::features()))],
            'price_monthly' => ['nullable', 'string', 'max:20', $money],
            'price_yearly' => ['nullable', 'string', 'max:20', $money],
            'vat_rate' => ['required', 'integer', 'between:0,100'],
            'trial_days' => ['required', 'integer', 'between:0,365'],
            'limit_storage_mb' => ['nullable', 'integer', 'min:1'],
            'limit_users' => ['nullable', 'integer', 'min:1'],
            'limit_sites' => ['nullable', 'integer', 'min:1'],
            'sort' => ['nullable', 'integer', 'between:-1000,1000'],
        ]);

        $data['price_monthly'] = Money::parse($data['price_monthly'] ?? '') ?? 0;
        $data['price_yearly'] = Money::parse($data['price_yearly'] ?? '') ?? 0;
        $data['features'] = $data['edition'] === 'pro' && ! empty($data['features']) ? array_values($data['features']) : null;
        $data['is_public'] = $request->boolean('is_public');
        $data['is_active'] = $request->boolean('is_active');
        $data['sort'] = (int) ($data['sort'] ?? 0);

        return $data;
    }
}
