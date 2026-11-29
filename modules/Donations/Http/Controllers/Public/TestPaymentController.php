<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Controllers\Public;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\Donations\Gateways\TestGateway;
use Modules\Donations\Models\Payment;
use Modules\Donations\Services\Locale;
use Modules\Donations\Services\Money;
use Modules\Donations\Services\PaymentService;

/** Symulator płatności bramki testowej: zamiast operatora darczyńca wybiera „zapłać” albo „odrzuć”. */
class TestPaymentController extends Controller
{
    private function payment(string $uuid): Payment
    {
        $payment = Payment::query()->with('campaign')->where('uuid', $uuid)->where('gateway', 'test')->firstOrFail();
        abort_unless($payment->status === 'pending', 410);

        return $payment;
    }

    public function show(string $uuid): View
    {
        $payment = $this->payment($uuid);

        return view('donations::public.test-simulator', [
            'payment' => $payment,
            'amount' => Money::format($payment->amount, $payment->currency),
            'locale' => Locale::current(),
        ]);
    }

    public function decide(Request $request, string $uuid, PaymentService $payments): RedirectResponse
    {
        $payment = $this->payment($uuid);
        $ok = $request->input('outcome') === 'success';
        $payments->transition($payment, $ok ? 'completed' : 'failed', 'test', ['outcome' => $ok ? 'success' : 'failure'],
            'Symulator bramki testowej: ' . ($ok ? 'opłacona' : 'odrzucona'), $ok && $payment->subscription_id ? TestGateway::card($payment) : null);

        return redirect()->route('donations.return', $payment->uuid);
    }
}
