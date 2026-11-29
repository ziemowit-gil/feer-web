<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Controllers\Admin;

use Illuminate\View\View;
use Modules\Donations\Models\Campaign;
use Modules\Donations\Models\GatewayConfig;
use Modules\Donations\Models\Payment;
use Modules\Donations\Models\Subscription;

class DashboardController extends AdminController
{
    public function index(): View
    {
        $monthStart = now()->startOfMonth();
        $completed = Payment::query()->where('status', 'completed')->where('is_test', false);

        return view('donations::admin.dashboard', [
            'licenseState' => $this->license->state(),
            'features' => $this->license->features(),
            'stats' => [
                'month_sum' => (int) (clone $completed)->where('paid_at', '>=', $monthStart)->sum('amount'),
                'month_count' => (clone $completed)->where('paid_at', '>=', $monthStart)->count(),
                'total_sum' => (int) (clone $completed)->sum('amount'),
                'active_subs' => Subscription::query()->where('status', 'active')->count(),
                'mrr' => (int) Subscription::query()->where('status', 'active')->sum('amount'),
                'past_due' => Subscription::query()->where('status', 'past_due')->count(),
                'pending' => Payment::query()->where('status', 'pending')->where('created_at', '<', now()->subHour())->count(),
            ],
            'campaigns' => Campaign::query()->orderByRaw("case status when 'active' then 0 when 'draft' then 1 else 2 end")->latest()->limit(8)->get(),
            'recent' => Payment::query()->with('campaign')->latest('id')->limit(10)->get(),
            'gateways' => GatewayConfig::query()->get()->keyBy('code'),
        ]);
    }
}
