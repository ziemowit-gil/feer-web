<?php

declare(strict_types=1);

namespace Modules\Donations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Payment extends Model
{
    public const STATUSES = ['pending' => 'Oczekuje', 'completed' => 'Opłacona', 'failed' => 'Nieudana', 'refunded' => 'Zwrócona', 'cancelled' => 'Anulowana'];

    /** Dozwolone przejścia statusów — webhook nie cofnie opłaconej wpłaty do „oczekuje”. */
    public const TRANSITIONS = [
        'pending' => ['completed', 'failed', 'cancelled'],
        'failed' => ['completed'],
        'cancelled' => ['completed'],
        'completed' => ['refunded'],
        'refunded' => [],
    ];

    protected $table = 'dn_payments';

    protected $guarded = ['id'];

    protected $casts = [
        'consents' => 'array', 'shipping' => 'array', 'donor_snapshot' => 'array', 'meta' => 'array',
        'is_anonymous' => 'boolean', 'show_in_ticker' => 'boolean', 'is_test' => 'boolean', 'amount' => 'integer',
        'paid_at' => 'datetime', 'refunded_at' => 'datetime', 'receipt_sent_at' => 'datetime', 'webhook_sent_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $p): void {
            $p->uuid ??= (string) Str::uuid();
            $p->session_id ??= 'DN-' . strtoupper(Str::random(20));
        });
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(PaymentEvent::class)->orderBy('id');
    }

    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    public function snapshot(string $key, mixed $default = null): mixed
    {
        return data_get($this->donor_snapshot, $key, $default);
    }
}
