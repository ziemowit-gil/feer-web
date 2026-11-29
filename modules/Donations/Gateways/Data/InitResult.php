<?php

declare(strict_types=1);

namespace Modules\Donations\Gateways\Data;

final readonly class InitResult
{
    public function __construct(
        public string $status,            // pending|completed|failed
        public ?string $redirectUrl = null,
        public ?string $externalId = null,
        public ?string $message = null,
        public array $raw = [],
        public ?string $method = null,
    ) {}

    public static function failed(string $message, array $raw = []): self
    {
        return new self('failed', message: $message, raw: $raw);
    }
}
