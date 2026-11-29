<?php

declare(strict_types=1);

namespace Modules\Donations\Gateways\Contracts;

use Illuminate\Http\Request;
use Modules\Donations\Gateways\Data\ConnectionResult;
use Modules\Donations\Gateways\Data\InitResult;
use Modules\Donations\Gateways\Data\WebhookResult;
use Modules\Donations\Models\Payment;
use Modules\Donations\Models\Subscription;

/**
 * Adapter operatora płatności. Kwoty w groszach, waluta ISO. Implementacje nie zapisują nic
 * w bazie — robi to PaymentService/WebhookProcessor, więc każdą bramkę da się testować w izolacji.
 */
interface PaymentGatewayInterface
{
    public function code(): string;

    /** Funkcje operatora: recurring, blik_level0, refunds. */
    public function supports(string $capability): bool;

    /**
     * Rejestruje transakcję. $context: return_url, notify_url, customer_ip, description,
     * blik_code (BLIK Level 0), recurring (true = pierwsza wpłata cykliczna z zapisaniem karty).
     */
    public function createPayment(Payment $payment, array $context): InitResult;

    /** Sprawdza podpis i odczytuje powiadomienie. Rzuca InvalidSignatureException. */
    public function parseWebhook(Request $request): WebhookResult;

    /** Potwierdzenie transakcji u operatora po powiadomieniu (P24: /transaction/verify). */
    public function confirm(Payment $payment, WebhookResult $result): bool;

    /** Obciążenie zapisanej karty (płatność cykliczna). */
    public function chargeRecurring(Subscription $subscription, Payment $payment, array $context): InitResult;

    /** Aktualny status u operatora (np. odpytywanie BLIK Level 0) albo null, gdy nieznany. */
    public function fetchStatus(Payment $payment): ?string;

    public function testConnection(): ConnectionResult;

    /** Odpowiedź HTTP, której oczekuje operator po przyjęciu powiadomienia. */
    public function acknowledge(): \Symfony\Component\HttpFoundation\Response;
}
