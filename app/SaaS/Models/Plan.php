<?php

namespace App\SaaS\Models;

use App\Multitenancy\Tenant;
use App\SaaS\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Multitenancy\Models\Concerns\UsesLandlordConnection;

/**
 * Plan abonamentu: edycja SektorCMS (free/pro), opcjonalnie zawężona lista funkcji płatnych, ceny netto w groszach,
 * okres próbny i limity. Edycję instalacji z planu czyta App\Support\Edition.
 */
class Plan extends Model
{
    use UsesLandlordConnection;

    public const EDITIONS = ['free' => 'Bezpłatna', 'pro' => 'Płatna (pełna)'];

    public const CYCLES = ['monthly' => 'Miesięcznie', 'yearly' => 'Rocznie'];

    protected $table = 'saas_plans';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'is_public' => 'boolean',
            'is_active' => 'boolean',
            'price_monthly' => 'integer',
            'price_yearly' => 'integer',
            'vat_rate' => 'integer',
            'trial_days' => 'integer',
        ];
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function price(string $cycle): int
    {
        return $cycle === 'yearly' ? $this->price_yearly : $this->price_monthly;
    }

    public function monthlyEquivalent(string $cycle): int
    {
        return $cycle === 'yearly' ? (int) round($this->price_yearly / 12) : $this->price_monthly;
    }

    public function isPaid(): bool
    {
        return $this->price_monthly > 0 || $this->price_yearly > 0;
    }

    public function editionLabel(): string
    {
        return self::EDITIONS[$this->edition] ?? $this->edition;
    }

    /** Funkcje płatne dostępne w planie; null = wszystkie z edycji. */
    public function featureList(): ?array
    {
        return $this->edition === 'pro' && ! empty($this->features) ? array_values($this->features) : null;
    }

    public function priceSummary(): string
    {
        if (! $this->isPaid()) {
            return 'bez opłat';
        }

        return Money::format($this->price_monthly).' / mies. · '.Money::format($this->price_yearly).' / rok netto';
    }

    public function limitsSummary(): string
    {
        $parts = [
            $this->limit_storage_mb ? Money::bytes($this->limit_storage_mb * 1024 * 1024).' plików' : 'pliki bez limitu',
            $this->limit_users ? $this->limit_users.' kont' : 'konta bez limitu',
            $this->limit_sites ? $this->limit_sites.' witryn' : 'witryny bez limitu',
        ];

        return implode(' · ', $parts);
    }
}
