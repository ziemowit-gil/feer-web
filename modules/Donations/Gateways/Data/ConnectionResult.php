<?php

declare(strict_types=1);

namespace Modules\Donations\Gateways\Data;

final readonly class ConnectionResult
{
    public function __construct(public bool $ok, public string $message) {}
}
