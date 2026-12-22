<?php

declare(strict_types=1);

namespace Modules\Ready4IT_Meetupy\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

/** Zapis uczestnika. Uczestnik zarządza nim przez podpisany link z wiadomości, bez konta. */
class MeetupRegistration extends Model
{
    use HasUuids;

    protected $table = 'r4_meetup_registrations';

    public const CONFIRMED = 'confirmed';

    public const WAITING = 'waitlist';

    public const CANCELLED = 'cancelled';

    public const STATUSES = [self::CONFIRMED => 'Potwierdzony', self::WAITING => 'Lista rezerwowa', self::CANCELLED => 'Wypisany'];

    protected $fillable = ['meetup_id', 'name', 'email', 'affiliation', 'is_minor', 'needs', 'status', 'consented_at', 'attended_at'];

    protected $casts = ['is_minor' => 'boolean', 'consented_at' => 'datetime', 'attended_at' => 'datetime'];

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function meetup(): BelongsTo
    {
        return $this->belongsTo(Meetup::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function manageUrl(): string
    {
        return URL::signedRoute('meetupy.manage', ['registration' => $this->uuid]);
    }
}
