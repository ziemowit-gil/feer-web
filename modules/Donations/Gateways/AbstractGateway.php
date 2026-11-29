<?php

declare(strict_types=1);

namespace Modules\Donations\Gateways;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Modules\Donations\Gateways\Contracts\PaymentGatewayInterface;
use Modules\Donations\Models\GatewayConfig;
use Modules\Donations\Models\Payment;
use Symfony\Component\HttpFoundation\Response;

abstract class AbstractGateway implements PaymentGatewayInterface
{
    public function __construct(protected readonly GatewayConfig $config) {}

    public function code(): string
    {
        return $this->config->code;
    }

    protected function http(): PendingRequest
    {
        return Http::timeout(20)->acceptJson()->withUserAgent('weCMS-Donations/1.0');
    }

    protected function cred(string $key): string
    {
        return $this->config->credential($key);
    }

    protected function base(): string
    {
        return rtrim($this->config->baseUrl(), '/');
    }

    protected function donorName(Payment $payment): array
    {
        return [(string) $payment->snapshot('first_name', ''), (string) $payment->snapshot('last_name', '')];
    }

    public function acknowledge(): Response
    {
        return response('OK', 200);
    }

    /** Porównanie podpisów odporne na ataki czasowe. */
    protected function same(string $expected, string $given): bool
    {
        return $given !== '' && hash_equals(strtolower($expected), strtolower($given));
    }
}
