<?php

namespace App\Http\Controllers\SaaS;

use App\Http\Controllers\Controller;
use App\Multitenancy\Tenant;
use App\SaaS\Models\Activity;
use App\SaaS\Models\Customer;
use App\SaaS\Models\Payment;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $tenants = Tenant::query()->notArchived()->with(['plan', 'customer'])->orderBy('name')->get();

        $counts = collect(Tenant::STATUSES)->map(fn ($label, $status) => $tenants->where('status', $status)->count());

        $mrr = $tenants->whereIn('status', ['active', 'past_due'])
            ->sum(fn (Tenant $tenant) => $tenant->plan?->monthlyEquivalent($tenant->billing_cycle) ?? 0);

        $pending = Payment::query()->where('status', 'pending')->with('tenant')->orderBy('due_on')->get();

        $attention = $tenants->map(fn (Tenant $tenant) => ['tenant' => $tenant, 'issues' => $tenant->issues()])
            ->filter(fn (array $row) => $row['issues'] !== [])
            ->values();

        return view('saas.dashboard', [
            'tenantsCount' => $tenants->count(),
            'counts' => $counts,
            'mrr' => (int) $mrr,
            'pending' => $pending,
            'attention' => $attention,
            'invoicesAttention' => \App\SaaS\Models\Invoice::query()->whereIn('ksef_status', ['error', 'rejected'])->count(),
            'customers' => Customer::query()->count(),
            'activities' => Activity::query()->with(['tenant', 'user'])->latest('id')->limit(15)->get(),
        ]);
    }
}
