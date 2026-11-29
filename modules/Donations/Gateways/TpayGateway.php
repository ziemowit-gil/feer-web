<?php

declare(strict_types=1);

namespace Modules\Donations\Gateways;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Modules\Donations\Gateways\Data\ConnectionResult;
use Modules\Donations\Gateways\Data\InitResult;
use Modules\Donations\Gateways\Data\WebhookResult;
use Modules\Donations\Models\Payment;
use Modules\Donations\Models\Subscription;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tpay OpenAPI: OAuth (/oauth/auth), POST /transactions. BLIK Level 0 = transakcja z
 * pay.groupId=150 i blikPaymentData.blikToken (kod wpisany na naszej stronie), potem
 * odpytywanie statusu. Powiadomienia (form-urlencoded) podpisane JWS w nagłówku X-JWS-Signature
 * (RS256, certyfikat z x5u podpisany głównym certyfikatem Tpay) + dodatkowo md5sum.
 */
final class TpayGateway extends AbstractGateway
{
    public const BLIK_GROUP = 150;
    public const CARD_GROUP = 103;

    public const STATUS_MAP = [
        'correct' => 'completed', 'paid' => 'completed', 'success' => 'completed',
        'pending' => 'pending', 'error' => 'failed', 'refund' => 'refunded', 'chargeback' => 'refunded',
    ];

    public function supports(string $capability): bool
    {
        return in_array($capability, ['recurring', 'blik_level0', 'refunds'], true);
    }

    private function token(): string
    {
        $cacheKey = 'donations.tpay.token.' . $this->config->mode . '.' . md5($this->cred('client_id'));

        return Cache::remember($cacheKey, now()->addMinutes(100), function (): string {
            $res = $this->http()->asForm()->post($this->base() . '/oauth/auth', [
                'client_id' => $this->cred('client_id'),
                'client_secret' => $this->cred('client_secret'),
            ]);
            if (! $res->successful() || ! $res->json('access_token')) {
                throw new GatewayException('Tpay: autoryzacja nieudana (HTTP ' . $res->status() . ').');
            }

            return (string) $res->json('access_token');
        });
    }

    private function transactionPayload(Payment $payment, array $context): array
    {
        [$first, $last] = $this->donorName($payment);

        return [
            'amount' => (float) number_format($payment->amount / 100, 2, '.', ''),
            'currency' => $payment->currency,
            'description' => mb_substr((string) ($context['description'] ?? 'Darowizna'), 0, 128),
            'hiddenDescription' => $payment->session_id,
            'lang' => in_array($payment->locale, ['pl', 'en', 'uk'], true) ? $payment->locale : 'pl',
            'payer' => array_filter([
                'email' => $payment->snapshot('email'),
                'name' => trim($first . ' ' . $last) ?: $payment->snapshot('email'),
                'ip' => $context['customer_ip'] ?? null,
            ]),
            'callbacks' => [
                'payerUrls' => ['success' => $context['return_url'], 'error' => $context['return_url']],
                'notification' => ['url' => $context['notify_url']],
            ],
        ];
    }

    public function createPayment(Payment $payment, array $context): InitResult
    {
        $payload = $this->transactionPayload($payment, $context);
        if (! empty($context['blik_code'])) {
            $payload['pay'] = ['groupId' => self::BLIK_GROUP, 'blikPaymentData' => ['blikToken' => (string) $context['blik_code']]];
        } elseif (! empty($context['recurring'])) {
            $payload['pay'] = ['groupId' => self::CARD_GROUP, 'cardPaymentData' => ['save' => true]];
        }

        return $this->send($payload, ! empty($context['blik_code']) ? 'blik' : null);
    }

    private function send(array $payload, ?string $method = null): InitResult
    {
        try {
            $res = $this->http()->withToken($this->token())->post($this->base() . '/transactions', $payload);
        } catch (GatewayException $e) {
            return InitResult::failed($e->getMessage());
        }
        $json = (array) $res->json();
        if (($json['result'] ?? null) !== 'success') {
            $err = data_get($json, 'errors.0.errorMessage') ?: data_get($json, 'payments.errors.0.errorMessage') ?: 'HTTP ' . $res->status();

            return InitResult::failed('Tpay: ' . $err, $json);
        }
        $paymentStatus = strtolower((string) (data_get($json, 'payments.status') ?: $json['status'] ?? 'pending'));
        $status = self::STATUS_MAP[$paymentStatus] ?? 'pending';
        if (data_get($json, 'payments.errors.0')) {
            $status = 'failed';
        }

        return new InitResult(
            status: $status,
            redirectUrl: $method === 'blik' ? null : ($json['transactionPaymentUrl'] ?? null),
            externalId: $json['transactionId'] ?? null,
            message: data_get($json, 'payments.errors.0.errorMessage'),
            raw: $json,
            method: $method,
        );
    }

    public function parseWebhook(Request $request): WebhookResult
    {
        $body = $request->getContent();
        $this->verifyJws($body, (string) $request->header('X-JWS-Signature', ''));

        parse_str($body, $data);
        if ($this->cred('security_code') !== '' && isset($data['md5sum'])) {
            $md5 = md5(($data['id'] ?? '') . ($data['tr_id'] ?? '') . ($data['tr_amount'] ?? '') . ($data['tr_crc'] ?? '') . $this->cred('security_code'));
            if (! $this->same($md5, (string) $data['md5sum'])) {
                throw new InvalidSignatureException('Tpay: nieprawidłowa suma md5sum.');
            }
        }

        $trStatus = strtoupper((string) ($data['tr_status'] ?? ''));
        $status = match ($trStatus) {
            'TRUE', 'PAID' => 'completed',
            'CHARGEBACK' => 'refunded',
            'FALSE' => 'failed',
            default => 'pending',
        };
        $card = null;
        if (! empty($data['card_token'])) {
            $exp = (string) ($data['token_expiry_date'] ?? ''); // MMYY
            $card = [
                'token' => $data['card_token'],
                'brand' => $data['card_brand'] ?? null,
                'last4' => $data['card_tail'] ?? null,
                'expires' => strlen($exp) === 4 ? '20' . substr($exp, 2, 2) . '-' . substr($exp, 0, 2) : null,
            ];
        }

        return new WebhookResult(
            eventKey: ($data['tr_id'] ?? md5($body)) . ':' . $trStatus,
            sessionId: $data['tr_crc'] ?? null,
            externalId: $data['tr_id'] ?? null,
            status: $status,
            amount: isset($data['tr_paid']) ? (int) round(((float) $data['tr_paid']) * 100) : null,
            currency: null,
            method: null,
            card: $card,
            raw: $data,
        );
    }

    /** Weryfikacja odłączonego podpisu JWS (RFC 7515, payload = treść powiadomienia). */
    public function verifyJws(string $body, string $jws): void
    {
        $parts = explode('.', $jws);
        if (count($parts) !== 3 || $parts[0] === '' || $parts[2] === '') {
            throw new InvalidSignatureException('Tpay: brak lub zły format nagłówka X-JWS-Signature.');
        }
        $header = json_decode((string) self::b64dec($parts[0]), true);
        $x5u = (string) ($header['x5u'] ?? '');
        if (($header['alg'] ?? '') !== 'RS256') {
            throw new InvalidSignatureException('Tpay: nieobsługiwany algorytm JWS.');
        }
        $allowed = (array) config('donations.gateways.tpay.jws_allowed_prefixes', []);
        if (! collect($allowed)->contains(fn ($p) => str_starts_with($x5u, $p))) {
            throw new InvalidSignatureException('Tpay: certyfikat JWS spoza domeny Tpay.');
        }

        $certPem = $this->fetchPem($x5u);
        $rootPem = $this->fetchPem((string) config('donations.gateways.tpay.jws_root_url'));
        $rootKey = openssl_pkey_get_public($rootPem);
        if (! $rootKey || openssl_x509_verify($certPem, $rootKey) !== 1) {
            throw new InvalidSignatureException('Tpay: certyfikat JWS nie jest podpisany przez Tpay.');
        }
        $signingInput = $parts[0] . '.' . rtrim(strtr(base64_encode($body), '+/', '-_'), '=');
        if (openssl_verify($signingInput, (string) self::b64dec($parts[2]), $certPem, OPENSSL_ALGO_SHA256) !== 1) {
            throw new InvalidSignatureException('Tpay: nieprawidłowy podpis JWS.');
        }
    }

    private function fetchPem(string $url): string
    {
        return Cache::remember('donations.tpay.pem.' . md5($url), now()->addDay(), function () use ($url): string {
            $res = Http::timeout(10)->get($url);
            if (! $res->successful()) {
                throw new InvalidSignatureException('Tpay: nie można pobrać certyfikatu ' . $url);
            }

            return $res->body();
        });
    }

    private static function b64dec(string $s): string|false
    {
        return base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
    }

    public function confirm(Payment $payment, WebhookResult $result): bool
    {
        return true;
    }

    public function chargeRecurring(Subscription $subscription, Payment $payment, array $context): InitResult
    {
        $payload = $this->transactionPayload($payment, $context);
        $payload['pay'] = ['groupId' => self::CARD_GROUP, 'cardPaymentData' => ['token' => (string) $subscription->card_token]];

        return $this->send($payload, 'card');
    }

    public function fetchStatus(Payment $payment): ?string
    {
        if (! $payment->external_id) {
            return null;
        }
        try {
            $res = $this->http()->withToken($this->token())->get($this->base() . '/transactions/' . $payment->external_id);
        } catch (\Throwable) {
            return null;
        }
        $status = strtolower((string) $res->json('status'));
        if ($status === 'pending' && data_get($res->json(), 'payments.errors.0')) {
            return 'failed';
        }

        return self::STATUS_MAP[$status] ?? null;
    }

    public function testConnection(): ConnectionResult
    {
        if ($this->cred('client_id') === '' || $this->cred('client_secret') === '') {
            return new ConnectionResult(false, 'Uzupełnij Client ID i Client secret z panelu Tpay (Open API).');
        }
        try {
            Cache::forget('donations.tpay.token.' . $this->config->mode . '.' . md5($this->cred('client_id')));
            $this->token();

            return new ConnectionResult(true, 'Tpay (' . $this->config->mode . '): autoryzacja poprawna.');
        } catch (\Throwable $e) {
            return new ConnectionResult(false, $e->getMessage());
        }
    }

    public function acknowledge(): Response
    {
        return response('TRUE', 200);
    }
}
