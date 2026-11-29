<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

use Illuminate\Support\Facades\Log;
use Modules\Donations\Gateways\Data\InitResult;
use Modules\Donations\Gateways\GatewayFactory;
use Modules\Donations\Models\Payment;
use Modules\Donations\Models\Subscription;

/** Obciążenia cykliczne, ponawianie po porażce, anulowanie i zmiana kwoty. */
final class SubscriptionService
{
    public function __construct(
        private readonly GatewayFactory $gateways,
        private readonly PaymentService $payments,
        private readonly Notifier $notifier,
    ) {}

    /** Obciąża subskrypcje z terminem ≤ teraz. Zwraca [udane/oczekujące, nieudane]. */
    public function chargeDue(): array
    {
        $ok = 0;
        $failed = 0;
        Subscription::query()->with(['donor', 'campaign'])
            ->whereIn('status', ['active', 'past_due'])
            ->whereNotNull('card_token')
            ->where('next_charge_at', '<=', now())
            ->orderBy('next_charge_at')
            ->each(function (Subscription $sub) use (&$ok, &$failed): void {
                // Nie obciążaj drugi raz, jeśli poprzednie obciążenie jeszcze czeka na wynik.
                if ($sub->payments()->where('kind', 'renewal')->where('status', 'pending')->where('created_at', '>', now()->subDay())->exists()) {
                    return;
                }
                $this->charge($sub) ? $ok++ : $failed++;
            });

        return [$ok, $failed];
    }

    public function charge(Subscription $sub): bool
    {
        $donor = $sub->donor;
        $payment = Payment::query()->create([
            'campaign_id' => $sub->campaign_id,
            'donor_id' => $sub->donor_id,
            'subscription_id' => $sub->id,
            'gateway' => $sub->gateway,
            'amount' => $sub->amount,
            'currency' => $sub->currency,
            'frequency' => 'monthly',
            'kind' => 'renewal',
            'is_test' => $sub->gateway === 'test',
            'status' => 'pending',
            'method' => 'card',
            'locale' => $donor?->locale ?? 'pl',
            'donor_snapshot' => ['email' => $donor?->email, 'first_name' => $donor?->first_name, 'last_name' => $donor?->last_name],
        ]);
        $this->payments->log($payment, null, 'pending', 'system', null, 'Obciążenie cykliczne #' . ($sub->payments()->count()));

        try {
            $result = $this->gateways->make($sub->gateway)->chargeRecurring($sub, $payment, $this->payments->context($payment, $sub->campaign));
        } catch (\Throwable $e) {
            $result = InitResult::failed($e->getMessage());
        }
        $this->payments->afterInit($payment, $result);

        if ($result->status === 'failed') {
            $this->registerFailure($sub->fresh(), (string) $result->message);

            return false;
        }

        return true;
    }

    /** Ponawianie według donations.retry_schedule_days; po wyczerpaniu prób subskrypcja „zaległa”. */
    public function registerFailure(Subscription $sub, string $reason): void
    {
        $schedule = (array) config('donations.retry_schedule_days', [1, 3, 7]);
        $attempt = $sub->failed_attempts + 1;
        $nextDelay = $schedule[$attempt - 1] ?? null;

        $sub->forceFill([
            'failed_attempts' => $attempt,
            'last_failure' => mb_substr($reason, 0, 500),
            'status' => 'past_due',
            'next_charge_at' => $nextDelay !== null ? now()->addDays($nextDelay) : null,
        ])->save();

        Log::info('Donations: nieudane obciążenie cykliczne', ['subscription' => $sub->id, 'attempt' => $attempt, 'reason' => $reason]);
        $this->notifier->subscriptionMail($sub, $nextDelay !== null ? 'email.charge_failed' : 'email.charge_stopped', ['reason' => $reason]);
    }

    public function cancel(Subscription $sub, string $reason = 'Anulowano przez darczyńcę'): void
    {
        if (! $sub->isCancellable()) {
            return;
        }
        $sub->forceFill(['status' => 'cancelled', 'cancelled_at' => now(), 'next_charge_at' => null, 'cancel_reason' => $reason, 'card_token' => null])->save();
        $this->notifier->subscriptionMail($sub, 'email.cancelled');
    }

    public function changeAmount(Subscription $sub, int $amount): void
    {
        $sub->forceFill(['amount' => $amount])->save();
    }

    /** Karty wygasające w ciągu 30 dni — jedno przypomnienie na kartę. */
    public function notifyExpiring(): int
    {
        $count = 0;
        Subscription::query()->with(['donor', 'campaign'])->where('status', 'active')
            ->whereNotNull('card_expires_at')->whereNull('expiry_notified_at')
            ->where('card_expires_at', '<=', now()->addDays(30)->endOfDay())
            ->each(function (Subscription $sub) use (&$count): void {
                $this->notifier->subscriptionMail($sub, 'email.card_expiring');
                $sub->forceFill(['expiry_notified_at' => now()])->save();
                $count++;
            });

        return $count;
    }
}
