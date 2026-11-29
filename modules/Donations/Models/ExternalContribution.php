<?php

declare(strict_types=1);

namespace Modules\Donations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExternalContribution extends Model
{
    public const SOURCES = ['wplacam' => 'wplacam.ngo.pl', 'pomagam' => 'Pomagam.pl', 'offline' => 'Przelew tradycyjny', 'other' => 'Inne'];

    protected $table = 'dn_external_contributions';

    protected $guarded = ['id'];

    protected $casts = ['contributed_on' => 'date', 'amount' => 'integer', 'donors_count' => 'integer'];

    protected static function booted(): void
    {
        $refresh = fn (self $c) => $c->campaign?->recalculateTotals();
        static::saved($refresh);
        static::deleted($refresh);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}
