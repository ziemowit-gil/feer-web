<?php

namespace App\SaaS;

use App\Multitenancy\Tenant;
use App\SaaS\Ksef\InvoiceException;
use App\SaaS\Ksef\Invoicing;
use App\SaaS\Models\Activity;
use App\SaaS\Models\Payment;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use RuntimeException;

/** Rozliczenia abonamentów: należności za kolejne okresy, opłacenie i codzienny przegląd stanów instalacji. */
class Billing
{
    /** Powód, dla którego ostatnie opłacenie nie dało faktury (dla komunikatu w panelu). */
    public ?string $lastInvoiceError = null;

    public const NONPAYMENT = 'Brak płatności';

    public function issueNext(Tenant $tenant): Payment
    {
        $plan = $tenant->plan;

        if (! $plan || ! $plan->isPaid()) {
            throw new RuntimeException('Plan tej instalacji nie ma ceny, więc nie ma czego rozliczyć.');
        }

        $cycle = $tenant->billing_cycle === 'yearly' ? 'yearly' : 'monthly';
        $from = $this->nextPeriodStart($tenant);
        $to = $cycle === 'yearly' ? $from->copy()->addYear()->subDay() : $from->copy()->addMonth()->subDay();
        $net = $plan->price($cycle);

        $payment = Payment::query()->create([
            'tenant_id' => $tenant->getKey(),
            'customer_id' => $tenant->customer_id,
            'number' => Payment::nextNumber(today()),
            'description' => "SektorCMS, plan {$plan->name} ({$tenant->name})",
            'period_from' => $from,
            'period_to' => $to,
            'amount_net' => $net,
            'vat_rate' => $plan->vat_rate,
            'amount_gross' => Money::gross($net, $plan->vat_rate),
            'status' => 'pending',
            'due_on' => today()->addDays((int) config('sektorcms.billing.payment_due_days', 14)),
        ]);

        Activity::record('payment.issued', "Wystawiono należność {$payment->number} na ".Money::format($payment->amount_gross), $tenant);

        return $payment;
    }

    public function markPaid(Payment $payment, string $method = 'przelew', ?CarbonInterface $paidAt = null): void
    {
        if ($payment->status === 'paid') {
            return;
        }

        $payment->update(['status' => 'paid', 'paid_at' => $paidAt ?? now(), 'method' => $method]);

        $tenant = $payment->tenant;

        if ($tenant && $payment->period_to) {
            $attributes = [
                'paid_until' => $tenant->paid_until && $tenant->paid_until->gt($payment->period_to) ? $tenant->paid_until : $payment->period_to,
            ];

            $suspendedForNonpayment = $tenant->status === 'suspended' && $tenant->suspended_reason === self::NONPAYMENT;

            if (in_array($tenant->status, ['trial', 'past_due'], true) || $suspendedForNonpayment) {
                $attributes += ['status' => 'active', 'suspended_at' => null, 'suspended_reason' => null];
            }

            $tenant->update($attributes);
        }

        Activity::record('payment.paid', "Opłacono {$payment->number} (".Money::format($payment->amount_gross).')', $tenant);

        $this->lastInvoiceError = null;

        if (Invoicing::enabled()) {
            try {
                app(Invoicing::class)->issueFor($payment);
            } catch (InvoiceException $e) {
                $this->lastInvoiceError = $e->getMessage();
                Activity::record('invoice.failed', "Nie wystawiono faktury do {$payment->number}: ".mb_substr($e->getMessage(), 0, 150), $tenant);
            }
        }
    }

    public function cancel(Payment $payment): void
    {
        if ($payment->status !== 'pending') {
            return;
        }

        $payment->update(['status' => 'cancelled']);
        Activity::record('payment.cancelled', "Anulowano należność {$payment->number}", $payment->tenant);
    }

    public function suspend(Tenant $tenant, string $reason): void
    {
        $tenant->update(['status' => 'suspended', 'suspended_at' => now(), 'suspended_reason' => $reason]);
        Activity::record('tenant.suspended', "Wstrzymano instalację {$tenant->slug}: {$reason}", $tenant);
    }

    /** Przywraca instalację; przy zaległości bez przedłużenia „opłacona do” przegląd nocny wstrzyma ją znowu. */
    public function resume(Tenant $tenant): void
    {
        $status = match (true) {
            $tenant->paid_until !== null && $tenant->paid_until->gte(today()) => 'active',
            $tenant->trial_ends_at !== null && $tenant->trial_ends_at->gte(today()) => 'trial',
            $tenant->plan?->isPaid() ?? false => 'past_due',
            default => 'active',
        };

        $tenant->update(['status' => $status, 'suspended_at' => null, 'suspended_reason' => null]);
        Activity::record('tenant.resumed', "Przywrócono instalację {$tenant->slug}", $tenant);
    }

    /**
     * Codzienny przegląd: koniec okresów próbnych, zaległości, wstrzymanie po okresie karencji.
     *
     * @return array{trial_ended: int, past_due: int, suspended: int}
     */
    public function run(?CarbonInterface $today = null): array
    {
        $today = Carbon::instance($today ?? today())->startOfDay();
        $grace = (int) config('sektorcms.billing.grace_days', 14);
        $stats = ['trial_ended' => 0, 'past_due' => 0, 'suspended' => 0];

        Tenant::query()->notArchived()->with('plan')->whereIn('status', ['trial', 'active', 'past_due'])->orderBy('id')
            ->each(function (Tenant $tenant) use ($today, $grace, &$stats) {
                $paidPlan = $tenant->plan?->isPaid() ?? false;

                if ($tenant->status === 'trial') {
                    if ($tenant->trial_ends_at && $tenant->trial_ends_at->lt($today)) {
                        $tenant->update(['status' => $paidPlan ? 'past_due' : 'active']);
                        $stats['trial_ended']++;
                        Activity::record('tenant.trial_ended', "Koniec okresu próbnego {$tenant->slug}", $tenant);

                        if ($paidPlan && ! $tenant->payments()->where('status', 'pending')->exists()) {
                            $this->issueNext($tenant);
                        }
                    }

                    return;
                }

                if ($tenant->status === 'active') {
                    if ($paidPlan && $tenant->paid_until && $tenant->paid_until->lt($today)) {
                        $tenant->update(['status' => 'past_due']);
                        $stats['past_due']++;
                        Activity::record('tenant.past_due', "Zaległa płatność {$tenant->slug}", $tenant);

                        if (! $tenant->payments()->where('status', 'pending')->exists()) {
                            $this->issueNext($tenant);
                        }
                    }

                    return;
                }

                $since = $tenant->paid_until ?? $tenant->trial_ends_at;

                if ($since && $since->copy()->addDays($grace)->lt($today)) {
                    $this->suspend($tenant, self::NONPAYMENT);
                    $stats['suspended']++;
                }
            });

        return $stats;
    }

    private function nextPeriodStart(Tenant $tenant): Carbon
    {
        $lastTo = $tenant->payments()->where('status', '!=', 'cancelled')->max('period_to');

        $candidates = array_filter([
            $lastTo ? Carbon::parse($lastTo)->addDay() : null,
            $tenant->paid_until?->copy()->addDay(),
            $tenant->trial_ends_at && in_array($tenant->status, ['trial', 'past_due'], true) && $tenant->paid_until === null
                ? $tenant->trial_ends_at->copy()->addDay() : null,
        ]);

        return Carbon::instance($candidates ? max($candidates) : today())->startOfDay();
    }
}
