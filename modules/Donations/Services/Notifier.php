<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Modules\Donations\Mail\DonationMail;
use Modules\Donations\Models\Donor;
use Modules\Donations\Models\Payment;
use Modules\Donations\Models\Subscription;

/** Maile do darczyńców — treści w całości z panelu (Teksty → grupa „email”). */
final class Notifier
{
    public function __construct(private readonly DonationLicenseService $license, private readonly ReceiptPdf $pdf) {}

    public function placeholders(Payment $payment): array
    {
        $locale = $payment->locale ?: 'pl';

        return [
            'name' => $payment->snapshot('first_name') ?: Texts::get('email.donor_fallback', [], $locale),
            'amount' => Money::format($payment->amount, $payment->currency),
            'campaign' => $payment->campaign?->tr('title', $locale) ?? '',
            'date' => ($payment->paid_at ?? now())->format('d.m.Y'),
            'frequency' => Texts::get($payment->frequency === 'monthly' ? 'form.monthly' : 'form.one_time', [], $locale),
            'manage_url' => route('donations.manage.request'),
            'org_name' => (string) Settings::get('org_name', config('app.name')),
        ];
    }

    public function thankYou(Payment $payment): void
    {
        if ($payment->receipt_sent_at || ! $payment->snapshot('email')) {
            return;
        }
        $locale = $payment->locale ?: 'pl';
        $vars = $this->placeholders($payment);
        $key = $payment->kind === 'renewal' ? 'email.renewal' : 'email.thanks';
        $mail = new DonationMail(Texts::get($key . '_subject', $vars, $locale), Texts::get($key . '_body', $vars, $locale), $locale);

        if ($this->license->allowsForDonors('pdf') && Settings::get('pdf_enabled')) {
            try {
                $mail->attachData($this->pdf->render($payment), $this->pdf->filename($payment), ['mime' => 'application/pdf']);
            } catch (\Throwable $e) {
                Log::warning('Donations: PDF potwierdzenia nieudany', ['payment' => $payment->id, 'error' => $e->getMessage()]);
            }
        }

        try {
            Mail::to($payment->snapshot('email'))->send($mail);
            $payment->forceFill(['receipt_sent_at' => now()])->saveQuietly();
        } catch (\Throwable $e) {
            Log::warning('Donations: mail z podziękowaniem nieudany', ['payment' => $payment->id, 'error' => $e->getMessage()]);
        }

        if ($to = Settings::get('notify_email')) {
            rescue(fn () => Mail::to($to)->send(new DonationMail(
                'Nowa wpłata: ' . $vars['amount'] . ' — ' . $vars['campaign'],
                "Wpłata {$vars['amount']} ({$vars['frequency']}) na „{$vars['campaign']}”.\nSzczegóły w panelu: " . route('admin.donations_module.payments.show', $payment),
                'pl',
            )), null, false);
        }
    }

    public function manageLink(Donor $donor): void
    {
        $url = URL::temporarySignedRoute('donations.manage', now()->addMinutes((int) config('donations.manage_link_minutes', 120)), ['donor' => $donor->id]);
        $vars = ['url' => $url, 'org_name' => (string) Settings::get('org_name', config('app.name')), 'minutes' => (int) config('donations.manage_link_minutes', 120)];
        Mail::to($donor->email)->send(new DonationMail(Texts::get('email.manage_subject', $vars, $donor->locale), Texts::get('email.manage_body', $vars, $donor->locale), $donor->locale));
    }

    public function subscriptionMail(Subscription $sub, string $key, array $extra = []): void
    {
        $donor = $sub->donor;
        if (! $donor) {
            return;
        }
        $vars = $extra + [
            'name' => $donor->first_name ?: Texts::get('email.donor_fallback', [], $donor->locale),
            'amount' => Money::format($sub->amount, $sub->currency),
            'campaign' => $sub->campaign?->tr('title', $donor->locale) ?? '',
            'card' => trim(($sub->card_brand ?? '') . ' •••• ' . ($sub->card_last4 ?? '')),
            'expires' => $sub->card_expires_at?->format('m/Y') ?? '',
            'manage_url' => route('donations.manage.request'),
            'org_name' => (string) Settings::get('org_name', config('app.name')),
        ];
        rescue(fn () => Mail::to($donor->email)->send(new DonationMail(
            Texts::get($key . '_subject', $vars, $donor->locale), Texts::get($key . '_body', $vars, $donor->locale), $donor->locale,
        )), null, false);
    }
}
