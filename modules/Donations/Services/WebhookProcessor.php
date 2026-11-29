<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Donations\Gateways\GatewayFactory;
use Modules\Donations\Gateways\InvalidSignatureException;
use Modules\Donations\Gateways\Przelewy24Gateway;
use Modules\Donations\Models\Payment;
use Modules\Donations\Models\WebhookEvent;
use Symfony\Component\HttpFoundation\Response;

/**
 * Powiadomienia operatorów (IPN). Idempotencja na trzech poziomach:
 *  1. unikalny (gateway, event_key) w dn_webhook_events — to samo zdarzenie przetwarzamy raz,
 *  2. Cache::lock na (gateway, transakcja) — równoległe powiadomienia czekają na siebie,
 *  3. unikalny (gateway, external_id) w dn_payments + dozwolone przejścia statusów — opłacona wpłata
 *     nie zostanie zaksięgowana drugi raz (podziękowanie, licznik, webhook wychodzący tylko raz).
 */
final class WebhookProcessor
{
    public function __construct(
        private readonly GatewayFactory $gateways,
        private readonly PaymentService $payments,
    ) {}

    public function handle(string $code, Request $request): Response
    {
        $gateway = $this->gateways->make($code);
        $headers = collect($request->headers->all())->only(['openpayu-signature', 'x-openpayu-signature', 'x-jws-signature', 'content-type', 'user-agent'])->all();

        try {
            $result = $gateway->parseWebhook($request);
        } catch (InvalidSignatureException $e) {
            WebhookEvent::query()->create([
                'gateway' => $code, 'event_key' => 'invalid:' . Str::uuid(), 'signature_valid' => false,
                'payload' => $request->getContent(), 'headers' => $headers, 'error' => mb_substr($e->getMessage(), 0, 500),
            ]);
            Log::warning('Donations: odrzucone powiadomienie', ['gateway' => $code, 'error' => $e->getMessage()]);

            return response('Invalid signature', 400);
        }

        $lockKey = 'donations:webhook:' . $code . ':' . ($result->externalId ?? $result->sessionId ?? $result->eventKey);
        try {
            return Cache::lock($lockKey, (int) config('donations.webhook_lock_seconds', 15))
                ->block(10, fn () => $this->process($code, $gateway, $result, $request, $headers));
        } catch (LockTimeoutException) {
            return response('Busy, retry', 503); // operator ponowi powiadomienie
        }
    }

    private function process(string $code, $gateway, $result, Request $request, array $headers): Response
    {
        try {
            $event = WebhookEvent::query()->firstOrCreate(
                ['gateway' => $code, 'event_key' => mb_substr($result->eventKey, 0, 190)],
                ['external_id' => $result->externalId, 'signature_valid' => true, 'payload' => $request->getContent(), 'headers' => $headers],
            );
        } catch (UniqueConstraintViolationException) {
            return $gateway->acknowledge();
        }

        if ($event->processed_at) {
            return $gateway->acknowledge(); // duplikat — już zaksięgowane
        }

        $payment = Payment::query()
            ->when($result->sessionId, fn ($q) => $q->where('session_id', $result->sessionId))
            ->when(! $result->sessionId && $result->externalId, fn ($q) => $q->where('gateway', $code)->where('external_id', $result->externalId))
            ->where('gateway', $code)
            ->first();

        if (! $payment) {
            $event->forceFill(['error' => 'Nie znaleziono wpłaty dla tego powiadomienia.'])->save();

            return response('Unknown transaction', 404);
        }
        $event->forceFill(['payment_id' => $payment->id])->save();

        if ($result->amount !== null && $result->status === 'completed' && $result->amount !== $payment->amount) {
            $event->forceFill(['error' => "Kwota {$result->amount} ≠ {$payment->amount}."])->save();
            $this->payments->log($payment, $payment->status, $payment->status, 'webhook', $result->raw, 'Odrzucono: niezgodna kwota.');

            return response('Amount mismatch', 400);
        }

        if ($result->externalId && ! $payment->external_id) {
            try {
                $payment->forceFill(['external_id' => $result->externalId])->save();
            } catch (UniqueConstraintViolationException) {
                $event->forceFill(['error' => 'Ten identyfikator transakcji jest już przypisany do innej wpłaty.'])->save();

                return response('Duplicate transaction', 409);
            }
        }
        if ($result->method && ! $payment->method) {
            $payment->forceFill(['method' => $result->method])->save();
        }

        $card = $result->card;
        if ($result->status === 'completed' && $payment->status !== 'completed') {
            if (! $gateway->confirm($payment, $result)) {
                $event->forceFill(['error' => 'Operator nie potwierdził transakcji (verify).'])->save();
                $this->payments->log($payment, $payment->status, $payment->status, 'webhook', $result->raw, 'Weryfikacja u operatora nieudana.');

                return response('Verification failed', 400);
            }
            if (! $card && $gateway instanceof Przelewy24Gateway && $payment->subscription_id && $result->externalId) {
                $card = rescue(fn () => $gateway->cardInfo($result->externalId), null, false);
            }
        }

        $changed = $this->payments->transition($payment, $result->status, 'webhook', $result->raw, null, $card);
        if (! $changed && $result->status !== $payment->status) {
            $this->payments->log($payment, $payment->status, $payment->status, 'webhook', $result->raw, "Pominięto przejście {$payment->status} → {$result->status}.");
        }

        $event->forceFill(['processed_at' => now()])->save();

        return $gateway->acknowledge();
    }
}
