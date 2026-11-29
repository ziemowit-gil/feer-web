<?php

declare(strict_types=1);

namespace Modules\Donations\Models;

use Illuminate\Database\Eloquent\Model;

/** Konfiguracja operatora płatności: osobne dane sandbox i produkcyjne (szyfrowane). */
class GatewayConfig extends Model
{
    protected $table = 'dn_gateways';

    protected $guarded = ['id'];

    protected $hidden = ['credentials_sandbox', 'credentials_live'];

    protected $casts = [
        'is_enabled' => 'boolean', 'last_test_ok' => 'boolean', 'last_test_at' => 'datetime',
        'credentials_sandbox' => 'encrypted:array', 'credentials_live' => 'encrypted:array', 'methods' => 'array',
    ];

    public static function for(string $code): self
    {
        return static::firstOrCreate(['code' => $code], ['mode' => 'sandbox', 'is_enabled' => false]);
    }

    public function isSandbox(): bool
    {
        return $this->mode !== 'live';
    }

    /** Dane dostępowe dla bieżącego trybu. */
    public function credentials(): array
    {
        return (array) ($this->isSandbox() ? $this->credentials_sandbox : $this->credentials_live);
    }

    public function credential(string $key): string
    {
        return (string) ($this->credentials()[$key] ?? '');
    }

    public function baseUrl(): string
    {
        return (string) config('donations.gateways.' . $this->code . '.' . ($this->isSandbox() ? 'sandbox_url' : 'live_url'));
    }

    public function label(): string
    {
        return (string) config('donations.gateways.' . $this->code . '.label', $this->code);
    }
}
