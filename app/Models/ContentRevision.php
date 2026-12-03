<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Migawka wersji treści zapisana przy każdej istotnej zmianie.
 * Rewizje są niezmienne — mają tylko created_at.
 */
class ContentRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['revisionable_type', 'revisionable_id', 'user_id', 'reason', 'data'];

    protected $casts = ['data' => 'array'];

    public function revisionable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
