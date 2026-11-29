<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Donations\Gateways\Data\InitResult;
use Modules\Donations\Gateways\GatewayFactory;
use Modules\Donations\Jobs\SendOutgoingWebhook;
use Modules\Donations\Models\Campaign;
use Modules\Donations\Models\Donor;
use Modules\Donations\Models\Payment;
use Modules\Donations\Models\PaymentEvent;
use Modules\Donations\Models\Subscription;

/** Zakładanie wpłat i jedyne miejsce zmiany ich statusu (z audytem i skutkami ubocznymi). */
final class PaymentService
{
    public function __construct(
        private readonly GatewayFactory $gateways,
        private readonly DonationLicenseService $license,
        private readonly Notifier $notifier,
    ) {}

    /**
     * @param array $data zwalidowane dane formularza (DonationRequest)
     * @return array{0: Payment, 1: InitResult}
     */
    public function start(Campaign $campaign, array $data, string $ip): array
    {
        $recurring = ($data['frequency'] ?? 'one_time') === 'monthly';

        $payment = DB::transaction(function () use ($campaign, $data, $recurring, $ip): Payment {
            $donor = Donor::query()->firstOrNew(['email' => mb_strtolower(trim($data['email']))]);
            $donor->fill(array_filter([
                'first_name' => $data['first_name'] ?? null,
                'last_name' => $data['last_name'] ?? null,
                'company' => $data['company'] ?? null,
                'phone' => $data['phone'] ?? null,
                'locale' => Locale::current(),
            ], fn ($v) => filled($v)))->save();

            $subscription = null;
            if ($recurring) {
                $subscription = Subscription::query()->create([
                    'donor_id' => $donor->id, 'campaign_id' => $campaign->id, 'gateway' => $data['gateway'],
                    'amount' => $data['amount'], 'currency' => $campaign->currency, 'status' => 'pending',
                ]);
            }

            $anonymous = (bool) ($data['anonymous'] ?? false);
            $showInTicker = $campaign->ticker_enabled && (bool) ($data['consent_ticker'] ?? false);

            return Payment::query()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'subscription_id' => $subscription?->id,
                'gateway' => $data['gateway'],
                'amount' => $data['amount'],
                'currency' => $campaign->currency,
                'frequency' => $recurring ? 'monthly' : 'one_time',
                'kind' => 'initial',
                'is_test' => $data['gateway'] === 'test',
                'status' => 'pending',
                'is_anonymous' => $anonymous,
                'show_in_ticker' => $showInTicker,
                'ticker_name' => $showInTicker && ! $anonymous ? mb_substr((string) ($data['first_name'] ?? ''), 0, 60) : null,
                'consents' => array_filter([
                    'terms' => (bool) ($data['consent_terms'] ?? false),
                    'ticker' => (bool) ($data['consent_ticker'] ?? false),
                    'marketing' => (bool) ($data['consent_marketing'] ?? false),
                    'at' => now()->toIso8601String(),
                    'texts_locale' => Locale::current(),
                ]),
                'shipping' => $campaign->rewards_enabled && ! empty($data['reward']) ? array_filter([
                    'name' => $data['ship_name'] ?? null, 'street' => $data['ship_street'] ?? null,
                    'postcode' => $data['ship_postcode'] ?? null, 'city' => $data['ship_city'] ?? null, 'country' => $data['ship_country'] ?? 'PL',
                ]) : null,
                'donor_snapshot' => [
                    'email' => $donor->email, 'first_name' => $data['first_name'] ?? null, 'last_name' => $data['last_name'] ?? null,
                    'company' => $data['company'] ?? null, 'address' => $data['address'] ?? null,
                ],
                'locale' => Locale::current(),
                'ip' => $ip,
                'meta' => array_filter(['tier_id' => $data['tier_id'] ?? null]),
            ]);
        });
        $this->log($payment, null, 'pending', 'system', null, 'Wpłata założona z formularza.');

        $gateway = $this->gateways->make($payment->gateway);
        $context = $this->context($payment, $campaign, $ip) + [
            'recurring' => $recurring,
            'blik_code' => $data['blik_code'] ?? null,
        ];
        try {
            $result = $gateway->createPayment($payment, $context);
        } catch (\Throwable $e) {
            Log::warning('Donations: rejestracja płatności nieudana', ['payment' => $payment->id, 'error' => $e->getMessage()]);
            $result = InitResult::failed($e->getMessage());
        }

        $this->afterInit($payment, $result);

        return [$payment->fresh(), $result];
    }

    public function context(Payment $payment, ?Campaign $campaign, string $ip = '127.0.0.1'): array
    {
        return [
            'return_url' => route('donations.return', $payment->uuid),
            'notify_url' => route('donations.webhook', $payment->gateway),
            'customer_ip' => $ip,
            'description' => Texts::get('payment.description', ['campaign' => $campaign?->tr('title', $payment->locale) ?? ''], $payment->locale),
        ];
    }

    /** Zapisuje wynik rejestracji u operatora. */
    public function afterInit(Payment $payment, InitResult $result): void
    {
        $updates = array_filter(['external_id' => $result->externalId, 'method' => $result->method]);
        if ($updates) {
            $payment->forceFill($updates)->save();
        }
        if ($result->status === 'failed') {
            $payment->forceFill(['failure_reason' => mb_substr((string) $result->message, 0, 500)])->save();
            $this->transition($payment, 'failed', 'gateway', $result->raw, $result->message);
        } elseif ($result->status === 'completed') {
            $this->transition($payment, 'completed', 'gateway', $result->raw);
        } else {
            $this->log($payment, 'pending', 'pending', 'gateway', $result->raw, 'Transakcja zarejestrowana u operatora.');
        }
    }

    /**
     * Zmienia status zgodnie z Payment::TRANSITIONS. Zwraca false, gdy przejście niedozwolone
     * (np. ponowne „opłacona”) — wtedy nic się nie dzieje, co daje idempotencję skutków ubocznych.
     */
    public function transition(Payment $payment, string $status, string $source, mixed $payload = null, ?string $note = null, ?array $card = null): bool
    {
        $changed = DB::transaction(function () use ($payment, $status, $source, $payload, $note): bool {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->first();
            if (! $locked || ! $locked->canTransitionTo($status)) {
                return false;
            }
            $from = $locked->status;
            $locked->forceFill(array_filter([
                'status' => $status,
                'paid_at' => $status === 'completed' ? now() : null,
                'refunded_at' => $status === 'refunded' ? now() : null,
            ]))->save();
            $this->log($locked, $from, $status, $source, $payload, $note);
            $payment->setRawAttributes($locked->getAttributes(), true);

            return true;
        });

        if ($card && $payment->subscription) {
            $this->storeCard($payment->subscription, $card);
        }
        if (! $changed) {
            return false;
        }

        $this->afterTransition($payment->fresh(['campaign', 'donor', 'subscription']), $status);

        return true;
    }

    private function afterTransition(Payment $payment, string $status): void
    {
        $payment->campaign?->recalculateTotals();
        $sub = $payment->subscription;

        if ($status === 'completed') {
            if ($sub) {
                $base = $payment->kind === 'renewal' ? ($sub->next_charge_at ?? now()) : now();
                $sub->forceFill([
                    'status' => 'active',
                    'started_at' => $sub->started_at ?? now(),
                    'failed_attempts' => 0,
                    'last_failure' => null,
                    'next_charge_at' => $base->copy()->addMonthNoOverflow(),
                ])->save();
            }
            $this->notifier->thankYou($payment);
            if (! $payment->is_test && $this->license->allows('outgoing_webhooks') && Settings::get('webhook_enabled') && Settings::get('webhook_url')) {
                SendOutgoingWebhook::dispatch($payment->id);
            }
        }

        if ($status === 'failed' && $sub && $payment->kind === 'initial') {
            $sub->forceFill(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => 'Pierwsza wpłata nieudana'])->save();
        }
    }

    public function storeCard(Subscription $sub, array $card): void
    {
        if (empty($card['token'])) {
            return;
        }
        $sub->forceFill([
            'card_token' => $card['token'],
            'card_brand' => $card['brand'] ?? $sub->card_brand,
            'card_last4' => $card['last4'] ?? $sub->card_last4,
            'card_expires_at' => ! empty($card['expires']) ? \Carbon\Carbon::createFromFormat('Y-m', $card['expires'])->endOfMonth() : $sub->card_expires_at,
            'expiry_notified_at' => null,
        ])->save();
    }

    public function log(Payment $payment, ?string $from, string $status, string $source, mixed $payload = null, ?string $note = null): void
    {
        PaymentEvent::query()->create([
            'payment_id' => $payment->id,
            'from_status' => $from,
            'status' => $status,
            'source' => $source,
            'payload' => $payload === null ? null : (is_string($payload) ? $payload : json_encode($payload, JSON_UNESCAPED_UNICODE)),
            'note' => $note ? mb_substr($note, 0, 500) : null,
            'created_at' => now(),
        ]);
    }
}
