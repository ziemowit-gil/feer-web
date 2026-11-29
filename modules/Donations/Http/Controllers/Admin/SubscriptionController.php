<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Donations\Models\Subscription;
use Modules\Donations\Services\SubscriptionService;

class SubscriptionController extends AdminController
{
    public function index(Request $request): View
    {
        $status = $request->query('status');

        return view('donations::admin.subscriptions.index', [
            'subscriptions' => Subscription::query()->with(['donor', 'campaign'])
                ->when(array_key_exists((string) $status, Subscription::STATUSES), fn ($q) => $q->where('status', $status))
                ->latest()->paginate(30)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function cancel(Request $request, Subscription $subscription, SubscriptionService $service): RedirectResponse
    {
        $service->cancel($subscription, 'Anulowano w panelu: ' . $request->user()->email);

        return back()->with('status', 'Wpłata cykliczna anulowana, darczyńca dostał e-mail.');
    }
}
