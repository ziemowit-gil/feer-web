<?php

declare(strict_types=1);

namespace Modules\Donations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Subscription extends Model
{
    public const STATUSES = ['pending' => 'Oczekuje na 1. wpłatę', 'active' => 'Aktywna', 'past_due' => 'Zaległa (nieudane obciążenia)', 'cancelled' => 'Anulowana'];

    protected $table = 'dn_subscriptions';

    protected $guarded = ['id'];

    protected $hidden = ['card_token'];

    protected $casts = [
        'card_token' => 'encrypted', 'card_expires_at' => 'date', 'next_charge_at' => 'datetime',
        'expiry_notified_at' => 'datetime', 'started_at' => 'datetime', 'cancelled_at' => 'datetime',
        'amount' => 'integer', 'failed_attempts' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(fn (self $s) => $s->uuid ??= (string) Str::uuid());
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isCancellable(): bool
    {
        return in_array($this->status, ['pending', 'active', 'past_due'], true);
    }
}
