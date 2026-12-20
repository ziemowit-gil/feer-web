<?php

namespace App\SaaS\Models;

use App\Multitenancy\Tenant;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Multitenancy\Models\Concerns\UsesLandlordConnection;

/** Należność za okres abonamentu instalacji (kwoty w groszach). Opłacenie przedłuża instalację (App\SaaS\Billing). */
class Payment extends Model
{
    use UsesLandlordConnection;

    public const STATUSES = ['pending' => 'Do zapłaty', 'paid' => 'Opłacona', 'cancelled' => 'Anulowana'];

    public const METHODS = ['przelew' => 'Przelew', 'online' => 'Płatność online', 'gotowka' => 'Gotówka', 'inna' => 'Inna'];

    protected $table = 'saas_payments';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'period_from' => 'date',
            'period_to' => 'date',
            'due_on' => 'date',
            'paid_at' => 'datetime',
            'amount_net' => 'integer',
            'amount_gross' => 'integer',
            'vat_rate' => 'integer',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function isOverdue(): bool
    {
        return $this->status === 'pending' && $this->due_on !== null && $this->due_on->lt(today());
    }

    public function statusLabel(): string
    {
        return $this->isOverdue() ? 'Po terminie' : (self::STATUSES[$this->status] ?? $this->status);
    }

    public function dotClass(): string
    {
        return match (true) {
            $this->isOverdue() => 'dot-danger',
            $this->status === 'paid' => 'dot-ok',
            $this->status === 'pending' => 'dot-warn',
            default => 'dot-muted',
        };
    }

    public function periodLabel(): string
    {
        if (! $this->period_from || ! $this->period_to) {
            return '—';
        }

        return $this->period_from->format('d.m.Y').' – '.$this->period_to->format('d.m.Y');
    }

    public static function nextNumber(CarbonInterface $date): string
    {
        $base = config('sektorcms.billing.number_prefix', 'SCMS').'/'.$date->format('Y/m').'/';
        $count = static::query()->where('number', 'like', $base.'%')->count();

        do {
            $number = $base.str_pad((string) ++$count, 4, '0', STR_PAD_LEFT);
        } while (static::query()->where('number', $number)->exists());

        return $number;
    }
}
