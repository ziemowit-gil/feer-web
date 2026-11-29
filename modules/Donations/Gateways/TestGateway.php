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
 * Bramka testowa (tryb testowy modułu): żadnych pieniędzy ani zewnętrznych usług. Płatność przechodzi
 * przez symulator na naszej stronie (sukces / odrzucenie), BLIK Level 0: kod 777123 = sukces, inny = odmowa,
 * obciążenia cykliczne zawsze się udają. Wpłaty mają is_test i nie liczą się do zbiórek.
 */
final class TestGateway extends AbstractGateway
{
    public const BLIK_OK = '777123';

    public function code(): string
    {
        return 'test';
    }

    public function supports(string $capability): bool
    {
        return in_array($capability, ['recurring', 'blik_level0'], true);
    }

    public function createPayment(Payment $payment, array $context): InitResult
    {
        if (! empty($context['blik_code'])) {
            return $context['blik_code'] === self::BLIK_OK
                ? new InitResult('completed', null, 'TEST-' . $payment->session_id, raw: ['test' => 'blik ok'], method: 'blik')
                : InitResult::failed('Tryb testowy: kod BLIK odrzucony (poprawny kod testowy to ' . self::BLIK_OK . ').');
        }

        return new InitResult('pending', route('donations.test.show', $payment->uuid), 'TEST-' . $payment->session_id, raw: ['test' => 'simulator']);
    }

    public function parseWebhook(Request $request): WebhookResult
    {
        throw new InvalidSignatureException('Bramka testowa nie przyjmuje powiadomień z zewnątrz.');
    }

    public function confirm(Payment $payment, WebhookResult $result): bool
    {
        return true;
    }

    public function chargeRecurring(Subscription $subscription, Payment $payment, array $context): InitResult
    {
        return new InitResult('completed', null, 'TEST-' . $payment->session_id, raw: ['test' => 'recurring'], method: 'card');
    }

    public function fetchStatus(Payment $payment): ?string
    {
        return null;
    }

    public function testConnection(): ConnectionResult
    {
        return new ConnectionResult(true, 'Bramka testowa działa (bez połączenia z operatorem).');
    }

    /** Dane „karty” zapisywane przy testowej wpłacie cyklicznej. */
    public static function card(Payment $payment): array
    {
        return ['token' => 'TEST-' . $payment->uuid, 'brand' => 'TEST', 'last4' => '4242', 'expires' => now()->addYears(2)->format('Y-m')];
    }
}
