<?php

declare(strict_types=1);

namespace Modules\Donations\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Modules\Donations\Gateways\Data\ConnectionResult;
use Modules\Donations\Gateways\Data\InitResult;
use Modules\Donations\Gateways\Data\WebhookResult;
use Modules\Donations\Models\Payment;
use Modules\Donations\Models\Subscription;

/**
 * PayU REST API v2.1: OAuth client_credentials, POST /api/v2_1/orders, powiadomienia z nagłówkiem
 * OpenPayu-Signature (MD5 / SHA256 z treści + drugiego klucza). Płatności cykliczne: pierwsza
 * wpłata z recurring=FIRST zapisuje kartę (token TOKC_ w powiadomieniu), kolejne recurring=STANDARD.
 */
final class PayUGateway extends AbstractGateway
{
    public const STATUS_MAP = [
        'COMPLETED' => 'completed', 'CANCELED' => 'cancelled', 'REJECTED' => 'failed',
        'PENDING' => 'pending', 'NEW' => 'pending', 'WAITING_FOR_CONFIRMATION' => 'pending',
    ];

    public function supports(string $capability): bool
    {
        return in_array($capability, ['recurring', 'refunds'], true);
    }

    private function token(): string
    {
        $cacheKey = 'donations.payu.token.' . $this->config->mode . '.' . md5($this->cred('client_id'));

        return Cache::remember($cacheKey, now()->addMinutes(50), function (): string {
            $res = $this->http()->asForm()->post($this->base() . '/pl/standard/user/oauth/authorize', [
                'grant_type' => 'client_credentials',
                'client_id' => $this->cred('client_id'),
                'client_secret' => $this->cred('client_secret'),
            ]);
            if (! $res->successful() || ! $res->json('access_token')) {
                throw new GatewayException('PayU: autoryzacja OAuth nieudana (HTTP ' . $res->status() . ').');
            }

            return (string) $res->json('access_token');
        });
    }

    private function orderPayload(Payment $payment, array $context): array
    {
        [$first, $last] = $this->donorName($payment);

        return [
            'notifyUrl' => $context['notify_url'],
            'continueUrl' => $context['return_url'],
            'customerIp' => $context['customer_ip'] ?? '127.0.0.1',
            'merchantPosId' => $this->cred('pos_id'),
            'description' => mb_substr((string) ($context['description'] ?? 'Darowizna'), 0, 100),
            'currencyCode' => $payment->currency,
            'totalAmount' => (string) $payment->amount,
            'extOrderId' => $payment->session_id,
            'buyer' => array_filter([
                'email' => $payment->snapshot('email'),
                'firstName' => $first ?: null,
                'lastName' => $last ?: null,
                'language' => $payment->locale === 'uk' ? 'uk' : $payment->locale,
            ]),
            'products' => [['name' => mb_substr((string) ($context['description'] ?? 'Darowizna'), 0, 100), 'unitPrice' => (string) $payment->amount, 'quantity' => '1']],
        ];
    }

    public function createPayment(Payment $payment, array $context): InitResult
    {
        $payload = $this->orderPayload($payment, $context);
        if (! empty($context['recurring'])) {
            $payload['recurring'] = 'FIRST';
            if (! empty($context['card_token'])) { // token TOK_ z widżetu kart PayU
                $payload['payMethods'] = ['payMethod' => ['type' => 'CARD_TOKEN', 'value' => $context['card_token']]];
            }
        }

        return $this->sendOrder($payload);
    }

    private function sendOrder(array $payload): InitResult
    {
        try {
            $res = $this->http()->withToken($this->token())->withoutRedirecting()->post($this->base() . '/api/v2_1/orders', $payload);
        } catch (GatewayException $e) {
            return InitResult::failed($e->getMessage());
        }
        $json = (array) $res->json();
        $code = data_get($json, 'status.statusCode');
        if (! in_array($code, ['SUCCESS', 'WARNING_CONTINUE_3DS', 'WARNING_CONTINUE_CVV'], true)) {
            return InitResult::failed('PayU: ' . (data_get($json, 'status.statusDesc') ?: $code ?: 'HTTP ' . $res->status()), $json);
        }

        return new InitResult(
            status: isset($json['redirectUri']) ? 'pending' : 'pending',
            redirectUrl: $json['redirectUri'] ?? null,
            externalId: $json['orderId'] ?? null,
            raw: $json,
        );
    }

    public function parseWebhook(Request $request): WebhookResult
    {
        $body = $request->getContent();
        $header = (string) $request->header('OpenPayu-Signature', $request->header('X-OpenPayU-Signature', ''));
        $parts = [];
        foreach (explode(';', $header) as $pair) {
            [$k, $v] = array_pad(explode('=', $pair, 2), 2, '');
            $parts[trim($k)] = trim($v);
        }
        $algo = strtoupper($parts['algorithm'] ?? 'MD5');
        $expected = match ($algo) {
            'SHA256', 'SHA-256' => hash('sha256', $body . $this->cred('second_key')),
            'MD5' => md5($body . $this->cred('second_key')),
            default => throw new InvalidSignatureException('PayU: nieobsługiwany algorytm podpisu ' . $algo),
        };
        if ($this->cred('second_key') === '' || ! $this->same($expected, $parts['signature'] ?? '')) {
            throw new InvalidSignatureException('PayU: nieprawidłowy podpis OpenPayu-Signature.');
        }

        $data = json_decode($body, true) ?: [];
        $order = (array) ($data['order'] ?? []);
        if (isset($data['refund'])) {
            $refundStatus = data_get($data, 'refund.status');

            return new WebhookResult(
                eventKey: 'refund:' . data_get($data, 'refund.refundId', md5($body)) . ':' . $refundStatus,
                sessionId: $data['extOrderId'] ?? null,
                externalId: $data['orderId'] ?? null,
                status: $refundStatus === 'FINALIZED' ? 'refunded' : 'completed',
                raw: $data,
            );
        }
        $status = self::STATUS_MAP[$order['status'] ?? ''] ?? 'pending';
        $card = null;
        $payMethod = (array) ($data['payMethod'] ?? $order['payMethod'] ?? []);
        if (str_starts_with((string) ($payMethod['value'] ?? ''), 'TOKC_')) {
            $card = [
                'token' => $payMethod['value'],
                'brand' => data_get($payMethod, 'card.brand'),
                'last4' => substr((string) data_get($payMethod, 'card.number', ''), -4) ?: null,
                'expires' => data_get($payMethod, 'card.expirationYear') ? sprintf('%04d-%02d', data_get($payMethod, 'card.expirationYear'), data_get($payMethod, 'card.expirationMonth')) : null,
            ];
        }

        return new WebhookResult(
            eventKey: ($order['orderId'] ?? md5($body)) . ':' . ($order['status'] ?? 'UNKNOWN'),
            sessionId: $order['extOrderId'] ?? null,
            externalId: $order['orderId'] ?? null,
            status: $status,
            amount: isset($order['totalAmount']) ? (int) $order['totalAmount'] : null,
            currency: $order['currencyCode'] ?? null,
            method: strtolower((string) ($payMethod['type'] ?? '')) ?: null,
            card: $card,
            raw: $data,
        );
    }

    public function confirm(Payment $payment, WebhookResult $result): bool
    {
        return true; // PayU nie wymaga potwierdzenia (autoodbiór włączony w POS)
    }

    public function chargeRecurring(Subscription $subscription, Payment $payment, array $context): InitResult
    {
        $payload = $this->orderPayload($payment, $context);
        $payload['recurring'] = 'STANDARD';
        $payload['payMethods'] = ['payMethod' => ['type' => 'CARD_TOKEN', 'value' => (string) $subscription->card_token]];

        return $this->sendOrder($payload);
    }

    public function fetchStatus(Payment $payment): ?string
    {
        if (! $payment->external_id) {
            return null;
        }
        $res = $this->http()->withToken($this->token())->get($this->base() . '/api/v2_1/orders/' . $payment->external_id);

        return self::STATUS_MAP[(string) $res->json('orders.0.status')] ?? null;
    }

    public function testConnection(): ConnectionResult
    {
        if ($this->cred('pos_id') === '' || $this->cred('client_id') === '') {
            return new ConnectionResult(false, 'Uzupełnij POS ID, client_id i client_secret.');
        }
        try {
            Cache::forget('donations.payu.token.' . $this->config->mode . '.' . md5($this->cred('client_id')));
            $this->token();

            return new ConnectionResult(true, 'PayU (' . $this->config->mode . '): autoryzacja OAuth poprawna.');
        } catch (\Throwable $e) {
            return new ConnectionResult(false, $e->getMessage());
        }
    }
}
