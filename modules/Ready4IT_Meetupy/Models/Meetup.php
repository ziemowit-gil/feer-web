<?php

declare(strict_types=1);

namespace Modules\Ready4IT_Meetupy\Models;

use App\Models\Event;
use App\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Dane meetupu dopięte do wydarzenia (termin, miejsce i opis zostają w wydarzeniu). */
class Meetup extends Model
{
    protected $table = 'r4_meetups';

    public const LEVELS = ['all' => 'Dla każdego', 'start' => 'Początkujący', 'mid' => 'Średnio zaawansowany', 'pro' => 'Zaawansowany'];

    public const LANGUAGES = ['pl' => 'Polski', 'en' => 'Angielski', 'pl_en' => 'Polski i angielski'];

    protected $fillable = [
        'event_id', 'project_id', 'edition', 'host_name', 'host_url', 'level', 'language', 'directions', 'to_bring', 'minors_info',
        'live_url', 'recording_url', 'materials_url', 'signup_enabled', 'seats', 'waitlist', 'opens_at', 'closes_at',
    ];

    protected $casts = [
        'edition' => 'integer', 'seats' => 'integer', 'signup_enabled' => 'boolean', 'waitlist' => 'boolean',
        'opens_at' => 'datetime', 'closes_at' => 'datetime',
    ];

    protected $attributes = ['language' => 'pl', 'waitlist' => true, 'signup_enabled' => false];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function talks(): HasMany
    {
        return $this->hasMany(MeetupTalk::class)->orderBy('order')->orderBy('id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(MeetupRegistration::class);
    }

    public function takenSeats(): int
    {
        return $this->registrations()->where('status', MeetupRegistration::CONFIRMED)->count();
    }

    /** Wolne miejsca; null = bez limitu. */
    public function freeSeats(): ?int
    {
        return $this->seats === null ? null : max(0, $this->seats - $this->takenSeats());
    }

    /**
     * Stan zapisów: off (zapisy poza modułem), soon, open, waitlist (komplet, działa lista rezerwowa), full, closed.
     */
    public function signupState(): string
    {
        if (! $this->signup_enabled || ! $this->event) {
            return 'off';
        }
        // Bez daty zamknięcia zapisy trwają do rozpoczęcia spotkania.
        if ($this->event->isPast() || ($this->closes_at ?? $this->event->starts_at)->isPast()) {
            return 'closed';
        }
        if ($this->opens_at?->isFuture()) {
            return 'soon';
        }
        if ($this->freeSeats() === 0) {
            return $this->waitlist ? 'waitlist' : 'full';
        }

        return 'open';
    }

    public function acceptsSignups(): bool
    {
        return in_array($this->signupState(), ['open', 'waitlist'], true);
    }

    public function stateLabel(): ?string
    {
        return [
            'soon' => 'Zapisy od '.$this->opens_at?->locale('pl')->isoFormat('D MMMM, HH:mm'),
            'open' => 'Zapisy trwają',
            'waitlist' => 'Komplet, działa lista rezerwowa',
            'full' => 'Komplet miejsc',
            'closed' => 'Zapisy zamknięte',
        ][$this->signupState()] ?? null;
    }
}
