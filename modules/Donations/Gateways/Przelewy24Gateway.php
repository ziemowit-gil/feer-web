<?php

declare(strict_types=1);

namespace Modules\Donations\Gateways;

use Illuminate\Http\Request;
use Modules\Donations\Gateways\Data\ConnectionResult;
use Modules\Donations\Gateways\Data\InitResult;
use Modules\Donations\Gateways\Data\WebhookResult;
use Modules\Donations\Models\Payment;
use Modules\Donations\Models\Subscription;

/**
 * Przelewy24 REST API v1: /transaction/register, powiadomienie (urlStatus) z podpisem SHA-384,
 * obowiązkowe /transaction/verify. Płatności cykliczne: po pierwszej wpłacie kartą /card/info
 * zwraca refId, kolejne obciążenia przez /card/charge na nowo zarejestrowanej transakcji.
 */
final class Przelewy24Gateway extends AbstractGateway
{
    public function supports(string $capability): bool
    {
        return in_array($capability, ['recurring', 'refunds'], true);
    }

    public static function sign(array $fields): string
    {
        return hash('sha384', json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function api(): \Illuminate\Http\Client\PendingRequest
    {
        return $this->http()->withBasicAuth($this->cred('pos_id') ?: $this->cred('merchant_id'), $this->cred('api_key'));
    }

    private function register(Payment $payment, array $context, array $extra = []): array
    {
        $merchant = (int) $this->cred('merchant_id');
        $payload = array_merge([
            'merchantId' => $merchant,
            'posId' => (int) ($this->cred('pos_id') ?: $merchant),
            'sessionId' => $payment->session_id,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'description' => mb_substr((string) ($context['description'] ?? 'Darowizna'), 0, 1024),
            'email' => (string) $payment->snapshot('email'),
            'client' => trim(implode(' ', $this->donorName($payment))) ?: null,
            'country' => 'PL',
            'language' => in_array($payment->locale, ['pl', 'en', 'uk'], true) ? $payment->locale : 'pl',
            'urlReturn' => $context['return_url'],
            'urlStatus' => $context['notify_url'],
            'sign' => self::sign([
                'sessionId' => $payment->session_id, 'merchantId' => $merchant, 'amount' => $payment->amount,
                'currency' => $payment->currency, 'crc' => $this->cred('crc'),
            ]),
        ], $extra);

        $res = $this->api()->post($this->base() . '/api/v1/transaction/register', array_filter($payload, fn ($v) => $v !== null));

        return [(string) $res->json('data.token'), (array) $res->json(), $res->status()];
    }

    public function createPayment(Payment $payment, array $context): InitResult
    {
        [$token, $json, $http] = $this->register($payment, $context, ! empty($context['recurring']) ? ['methodRefId' => null, 'channel' => 1] : []);
        if ($token === '') {
            return InitResult::failed('Przelewy24: ' . ($json['error'] ?? 'HTTP ' . $http), $json);
        }

        return new InitResult('pending', $this->base() . '/trnRequest/' . $token, null, raw: $json);
    }

    public function parseWebhook(Request $request): WebhookResult
    {
        $data = (array) ($request->json()->all() ?: $request->all());
        $expected = self::sign([
            'merchantId' => (int) ($data['merchantId'] ?? 0),
            'posId' => (int) ($data['posId'] ?? 0),
            'sessionId' => (string) ($data['sessionId'] ?? ''),
            'amount' => (int) ($data['amount'] ?? 0),
            'originAmount' => (int) ($data['originAmount'] ?? 0),
            'currency' => (string) ($data['currency'] ?? ''),
            'orderId' => (int) ($data['orderId'] ?? 0),
            'methodId' => (int) ($data['methodId'] ?? 0),
            'statement' => (string) ($data['statement'] ?? ''),
            'crc' => $this->cred('crc'),
        ]);
        if ($this->cred('crc') === '' || ! $this->same($expected, (string) ($data['sign'] ?? ''))) {
            throw new InvalidSignatureException('Przelewy24: nieprawidłowa suma kontrolna SHA-384.');
        }
        if ((int) ($data['merchantId'] ?? 0) !== (int) $this->cred('merchant_id')) {
            throw new InvalidSignatureException('Przelewy24: powiadomienie dla innego sprzedawcy.');
        }

        // Status „opłacona” nadajemy dopiero po udanym /transaction/verify (confirm()).
        return new WebhookResult(
            eventKey: ($data['orderId'] ?? '') . ':' . ($data['sessionId'] ?? ''),
            sessionId: $data['sessionId'] ?? null,
            externalId: isset($data['orderId']) ? (string) $data['orderId'] : null,
            status: 'completed',
            amount: (int) ($data['amount'] ?? 0),
            currency: $data['currency'] ?? null,
            method: isset($data['methodId']) ? 'p24:' . $data['methodId'] : null,
            raw: $data,
        );
    }

    public function confirm(Payment $payment, WebhookResult $result): bool
    {
        $merchant = (int) $this->cred('merchant_id');
        $res = $this->api()->put($this->base() . '/api/v1/transaction/verify', [
            'merchantId' => $merchant,
            'posId' => (int) ($this->cred('pos_id') ?: $merchant),
            'sessionId' => $payment->session_id,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'orderId' => (int) $result->externalId,
            'sign' => self::sign([
                'sessionId' => $payment->session_id, 'orderId' => (int) $result->externalId,
                'amount' => $payment->amount, 'currency' => $payment->currency, 'crc' => $this->cred('crc'),
            ]),
        ]);

        return $res->successful() && $res->json('data.status') === 'success';
    }

    /** refId karty po pierwszej wpłacie (do płatności cyklicznych). */
    public function cardInfo(string $orderId): ?array
    {
        $res = $this->api()->get($this->base() . '/api/v1/card/info/' . $orderId);
        if (! $res->successful()) {
            return null;
        }

        return [
            'token' => $res->json('data.refId'),
            'brand' => $res->json('data.cardType'),
            'last4' => substr((string) $res->json('data.mask'), -4) ?: null,
            'expires' => ($d = (string) $res->json('data.cardDate')) && strlen($d) === 6 ? substr($d, 2, 4) . '-' . substr($d, 0, 2) : null,
        ];
    }

    public function chargeRecurring(Subscription $subscription, Payment $payment, array $context): InitResult
    {
        [$token, $json, $http] = $this->register($payment, $context, ['methodRefId' => (string) $subscription->card_token]);
        if ($token === '') {
            return InitResult::failed('Przelewy24: ' . ($json['error'] ?? 'HTTP ' . $http), $json);
        }
        $res = $this->api()->post($this->base() . '/api/v1/card/charge', ['token' => $token]);
        if (! $res->successful()) {
            return InitResult::failed('Przelewy24: obciążenie karty odrzucone (' . ($res->json('error') ?? $res->status()) . ').', (array) $res->json());
        }

        // Wynik przyjdzie powiadomieniem (urlStatus) — do tego czasu „oczekuje”.
        return new InitResult('pending', null, isset($res->json()['data']['orderId']) ? (string) $res->json('data.orderId') : null, raw: (array) $res->json(), method: 'card');
    }

    public function fetchStatus(Payment $payment): ?string
    {
        return null;
    }

    public function testConnection(): ConnectionResult
    {
        if ($this->cred('merchant_id') === '' || $this->cred('api_key') === '') {
            return new ConnectionResult(false, 'Uzupełnij ID sprzedawcy, CRC i klucz do raportów.');
        }
        try {
            $res = $this->api()->get($this->base() . '/api/v1/testAccess');
        } catch (\Throwable $e) {
            return new ConnectionResult(false, 'Przelewy24: ' . $e->getMessage());
        }

        return $res->successful() && $res->json('data') === true
            ? new ConnectionResult(true, 'Przelewy24 (' . $this->config->mode . '): dostęp do API poprawny.')
            : new ConnectionResult(false, 'Przelewy24: odmowa dostępu (HTTP ' . $res->status() . '). Sprawdź posId i klucz do raportów.');
    }
}
