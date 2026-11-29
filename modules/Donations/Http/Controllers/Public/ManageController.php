<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Controllers\Public;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\Donations\Gateways\GatewayFactory;
use Modules\Donations\Models\Donor;
use Modules\Donations\Models\Payment;
use Modules\Donations\Models\Subscription;
use Modules\Donations\Services\Locale;
use Modules\Donations\Services\Money;
use Modules\Donations\Services\Notifier;
use Modules\Donations\Services\PaymentService;
use Modules\Donations\Services\SubscriptionService;
use Modules\Donations\Services\Texts;

/**
 * Samoobsługa darczyńcy: e-mail → jednorazowy, podpisany link (Signed URL ważny 2 h) → lista
 * wpłat cyklicznych: anulowanie, zmiana kwoty, zmiana karty. Po otwarciu linku dostęp do akcji
 * daje sesja (dn_manage) przypięta do darczyńcy i z tym samym terminem ważności.
 */
class ManageController extends Controller
{
    public function requestForm(Request $request): View
    {
        Locale::remember($request->query('lang'));

        return view(\Modules\Donations\Services\Layouts::view('manage-request'), ['locale' => Locale::current()]);
    }

    public function sendLink(Request $request, Notifier $notifier): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email:rfc', 'max:190']], ['email.*' => Texts::get('validation.email')]);
        $donor = Donor::query()->where('email', mb_strtolower(trim($data['email'])))->first();
        if ($donor && $donor->subscriptions()->whereIn('status', ['active', 'past_due', 'pending'])->exists()) {
            rescue(fn () => $notifier->manageLink($donor), null, false);
        }

        // Ta sama odpowiedź niezależnie od tego, czy adres jest w bazie (bez ujawniania darczyńców).
        return back()->with('dn_status', Texts::get('manage.sent'));
    }

    public function show(Request $request, Donor $donor): View
    {
        $request->session()->put('dn_manage', ['donor' => $donor->id, 'until' => now()->addMinutes((int) config('donations.manage_link_minutes', 120))->timestamp]);
        Locale::remember($request->query('lang') ?: $donor->locale);

        return $this->page($donor);
    }

    private function page(Donor $donor): View
    {
        return view(\Modules\Donations\Services\Layouts::view('manage'), [
            'donor' => $donor,
            'subscriptions' => $donor->subscriptions()->with('campaign')->latest()->get(),
            'locale' => Locale::current(),
        ]);
    }

    private function authorizeSubscription(Request $request, Subscription $subscription): void
    {
        $access = $request->session()->get('dn_manage');
        if (! $access || ($access['until'] ?? 0) < now()->timestamp || (int) $access['donor'] !== (int) $subscription->donor_id) {
            abort(403, Texts::get('manage.expired'));
        }
    }

    private function backToManage(Subscription $subscription, string $message): RedirectResponse
    {
        return redirect()->to(\Illuminate\Support\Facades\URL::temporarySignedRoute(
            'donations.manage', now()->addMinutes(30), ['donor' => $subscription->donor_id],
        ))->with('dn_status', $message);
    }

    public function cancel(Request $request, Subscription $subscription, SubscriptionService $service): RedirectResponse
    {
        $this->authorizeSubscription($request, $subscription);
        $service->cancel($subscription, 'Anulowano przez darczyńcę (samoobsługa)');

        return $this->backToManage($subscription, Texts::get('manage.cancelled'));
    }

    public function amount(Request $request, Subscription $subscription, SubscriptionService $service): RedirectResponse
    {
        $this->authorizeSubscription($request, $subscription);
        $campaign = $subscription->campaign;
        $min = $campaign?->min_amount ?? 500;
        $max = $campaign?->max_amount ?? 10000000;
        $amount = Money::toMinor($request->input('amount'));
        if ($amount < $min || $amount > $max) {
            return $this->backToManage($subscription, Texts::get($amount < $min ? 'validation.amount_min' : 'validation.amount_max', [
                'min' => Money::format($min, $subscription->currency), 'max' => Money::format($max, $subscription->currency),
            ]));
        }
        $service->changeAmount($subscription, $amount);

        return $this->backToManage($subscription, Texts::get('manage.changed'));
    }

    /** Nowa karta: pierwsza wpłata cykliczna (zapis karty) w bieżącej kwocie, token zastępuje stary. */
    public function card(Request $request, Subscription $subscription, PaymentService $payments, GatewayFactory $gateways): RedirectResponse
    {
        $this->authorizeSubscription($request, $subscription);
        abort_unless(in_array($subscription->status, ['active', 'past_due'], true), 404);
        $donor = $subscription->donor;

        $payment = Payment::query()->create([
            'campaign_id' => $subscription->campaign_id, 'donor_id' => $donor->id, 'subscription_id' => $subscription->id,
            'gateway' => $subscription->gateway, 'amount' => $subscription->amount, 'currency' => $subscription->currency,
            'frequency' => 'monthly', 'kind' => 'card_update', 'is_test' => $subscription->gateway === 'test', 'status' => 'pending', 'locale' => Locale::current(),
            'ip' => $request->ip(),
            'donor_snapshot' => ['email' => $donor->email, 'first_name' => $donor->first_name, 'last_name' => $donor->last_name],
        ]);
        $payments->log($payment, null, 'pending', 'system', null, 'Zmiana karty przez darczyńcę.');
        $result = rescue(fn () => $gateways->make($subscription->gateway)->createPayment($payment, $payments->context($payment, $subscription->campaign, (string) $request->ip()) + ['recurring' => true]),
            fn ($e) => \Modules\Donations\Gateways\Data\InitResult::failed($e->getMessage()), false);
        $payments->afterInit($payment, $result);

        if ($result->status === 'failed' || ! $result->redirectUrl) {
            return $this->backToManage($subscription, Texts::get('validation.gateway_error'));
        }

        return redirect()->away($result->redirectUrl);
    }
}
