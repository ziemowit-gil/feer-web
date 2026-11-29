<?php

declare(strict_types=1);

namespace Modules\Donations\Gateways\Data;

final readonly class WebhookResult
{
    public function __construct(
        public string $eventKey,           // unikalny klucz zdarzenia (idempotencja)
        public ?string $sessionId,         // nasz session_id
        public ?string $externalId,        // id transakcji u operatora
        public string $status,             // pending|completed|failed|refunded|cancelled
        public ?int $amount = null,
        public ?string $currency = null,
        public ?string $method = null,
        public ?array $card = null,        // ['token','brand','last4','expires'(Y-m)]
        public array $raw = [],
    ) {}
}
