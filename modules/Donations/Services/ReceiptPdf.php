<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Modules\Donations\Models\Payment;

/** Potwierdzenie darowizny w PDF z szablonu HTML edytowanego w panelu (Teksty → pdf.template). */
final class ReceiptPdf
{
    public function html(Payment $payment): string
    {
        $locale = $payment->locale ?: 'pl';
        $e = fn ($v) => e((string) $v);
        $vars = [
            'org_name' => $e(Settings::get('org_name', config('app.name'))),
            'org_address' => nl2br($e(Settings::get('org_address'))),
            'org_krs' => $e(Settings::get('org_krs')),
            'org_nip' => $e(Settings::get('org_nip')),
            'donor_name' => $e(trim(($payment->snapshot('first_name') ?? '') . ' ' . ($payment->snapshot('last_name') ?? '')) ?: $payment->snapshot('company')),
            'donor_email' => $e($payment->snapshot('email')),
            'donor_address' => nl2br($e($payment->snapshot('address'))),
            'amount' => $e(Money::format($payment->amount, $payment->currency)),
            'date' => $e(($payment->paid_at ?? now())->format('d.m.Y')),
            'campaign' => $e($payment->campaign?->tr('title', $locale)),
            'number' => $e($payment->session_id),
            'method' => $e($payment->method ?: $payment->gateway),
        ];
        $body = Texts::get('pdf.template', [], $locale);
        foreach ($vars as $k => $v) {
            $body = str_replace(':' . $k, $v, $body);
        }

        return view('donations::pdf.receipt', ['body' => $body, 'locale' => $locale])->render();
    }

    public function render(Payment $payment): string
    {
        return Pdf::loadHTML($this->html($payment))->setPaper('a4')->output();
    }

    public function filename(Payment $payment): string
    {
        return 'potwierdzenie-darowizny-' . $payment->session_id . '.pdf';
    }
}
