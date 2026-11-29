<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Controllers\Public;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\Donations\Gateways\GatewayFactory;
use Modules\Donations\Http\Requests\DonationRequest;
use Modules\Donations\Models\Campaign;
use Modules\Donations\Models\Payment;
use Modules\Donations\Services\DonationLicenseService;
use Modules\Donations\Services\Locale;
use Modules\Donations\Services\Money;
use Modules\Donations\Services\PaymentService;
use Modules\Donations\Services\Settings;
use Modules\Donations\Services\Texts;

class DonationController extends Controller
{
    public function __construct(
        private readonly GatewayFactory $gateways,
        private readonly DonationLicenseService $license,
        private readonly PaymentService $payments,
    ) {}

    public function show(Request $request, Campaign $campaign): View
    {
        return $this->page($request, $campaign);
    }

    /** Strona kampanii; $baseUrl = adres, pod którym ją pokazujemy (np. /wsparcie zamiast /wesprzyj/{slug}). */
    public function page(Request $request, Campaign $campaign, ?string $baseUrl = null): View
    {
        \Modules\Donations\Support\ModuleBlocks::$current = $campaign;
        $data = $this->pageData($request, $campaign, $baseUrl);
        abort_if($campaign->status === 'draft' && ! $data['preview'], 404);
        Locale::remember($request->query('lang'));
        $data['dnLayout'] = \Modules\Donations\Services\Layouts::resolve($campaign);
        $data['dnMaster'] = \Modules\Donations\Services\Layouts::master($data['dnLayout']);

        return view(\Modules\Donations\Services\Layouts::view('campaign'), $data);
    }

    /** Dane strony zbiórki — też dla bloków modułu na innych stronach (Support\ModuleBlocks). */
    public function pageData(Request $request, Campaign $campaign, ?string $baseUrl = null, bool $withBlocks = true): array
    {
        $preview = $request->boolean('podglad') && $request->user()?->isAdmin();

        $gateways = $this->gateways->enabled();
        if ($campaign->gateways) {
            $gateways = array_intersect_key($gateways, array_flip([...$campaign->gateways, 'test']));
        }

        $ticker = $campaign->ticker_enabled && $this->license->allowsForDonors('ticker')
            ? $campaign->payments()->where('status', 'completed')->where('is_test', false)->where('show_in_ticker', true)->latest('paid_at')->limit($campaign->ticker_limit ?: 5)->get(['amount', 'currency', 'ticker_name', 'is_anonymous', 'paid_at'])
            : collect();

        $features = [
            'recurring' => $campaign->allow_recurring && $this->license->allowsForDonors('recurring'),
            'wizard' => $campaign->layout === 'wizard' && $this->license->allowsForDonors('multistep'),
            'impact' => $this->license->allowsForDonors('impact'),
            'blik' => (isset($gateways['tpay']) && $this->license->allowsForDonors('blik_level0')) || isset($gateways['test']),
            'embed' => $this->license->allowsForDonors('embed'),
        ];

        $recurringGateways = collect(array_keys($gateways))->filter(fn ($code) => $this->gateways->make($code)->supports('recurring'))->values()->all();

        return [
            'campaign' => $campaign->load('impactTiers'),
            'gateways' => $gateways,
            'recurringGateways' => $recurringGateways,
            'bankAccounts' => $campaign->offline_enabled || $campaign->payment_mode === 'offline' ? $campaign->bankAccounts() : collect(),
            'ticker' => $ticker,
            'features' => $features,
            'locale' => Locale::current(),
            'orgName' => Settings::orgName(),
            'preview' => $preview,
            // Bloki modułu liczą dane bez treści strony (inaczej blok w treści renderowałby treść w nieskończoność).
            'blocksHtml' => $withBlocks ? \Modules\Donations\Services\ContentPages::html('campaign:' . $campaign->id) : null,
            'baseUrl' => $baseUrl ?? route('donations.show', $campaign),
            'testMode' => isset($gateways['test']),
        ];
    }

    public function store(DonationRequest $request, Campaign $campaign): RedirectResponse|JsonResponse
    {
        if (! $campaign->isOpen() || $campaign->payment_mode !== 'online' || ! $this->license->acceptsDonations()) {
            return $this->fail($request, $campaign, Texts::get('form.closed'));
        }

        [$payment, $result] = $this->payments->start($campaign, $request->validated(), (string) $request->ip());

        if ($result->status === 'failed') {
            return $this->fail($request, $campaign, Texts::get('validation.gateway_error'));
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => $payment->status,
                'redirect' => $result->redirectUrl,
                'poll' => route('donations.status', $payment->uuid),
                'thanks' => route('donations.return', $payment->uuid),
            ]);
        }

        return $result->redirectUrl ? redirect()->away($result->redirectUrl) : redirect()->route('donations.return', $payment->uuid);
    }

    private function fail(Request $request, Campaign $campaign, string $message): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['status' => 'failed', 'message' => $message], 422)
            : redirect()->route('donations.show', $campaign)->withInput()->with('dn_error', $message);
    }

    /** Status do odpytywania (BLIK Level 0). Gdy powiadomienie jeszcze nie dotarło, pytamy operatora. */
    public function status(string $uuid): JsonResponse
    {
        $payment = Payment::query()->where('uuid', $uuid)->firstOrFail();
        $this->refreshFromGateway($payment);

        return response()->json(['status' => $payment->status, 'thanks' => route('donations.return', $payment->uuid)]);
    }

    public function return(string $uuid): View
    {
        $payment = Payment::query()->with('campaign')->where('uuid', $uuid)->firstOrFail();
        $this->refreshFromGateway($payment);
        \Modules\Donations\Support\ModuleBlocks::$payment = $payment;

        return view(\Modules\Donations\Services\Layouts::view('thanks'), [
            'payment' => $payment,
            'campaign' => $payment->campaign,
            'amount' => Money::format($payment->amount, $payment->currency),
            'locale' => Locale::current(),
        ]);
    }

    private function refreshFromGateway(Payment $payment): void
    {
        if ($payment->status !== 'pending' || ! $payment->external_id || $payment->created_at->diffInSeconds(now()) < 3) {
            return;
        }
        $status = rescue(fn () => $this->gateways->make($payment->gateway)->fetchStatus($payment), null, false);
        // „Opłacona” tylko gdy operator nie wymaga osobnego potwierdzenia — P24 zawsze przez webhook + verify.
        if ($status && $status !== 'pending' && $payment->gateway !== 'p24') {
            $this->payments->transition($payment, $status, 'gateway', ['polled' => $status]);
            $payment->refresh();
        }
    }
}
