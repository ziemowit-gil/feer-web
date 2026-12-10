<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VolunteerAd extends Model
{
    use \App\Models\Concerns\HasSzoForm;
    use \App\Models\Concerns\RedirectsOldSlug;
    use \App\Models\Concerns\LogsActivity;
    use \App\Models\Concerns\HasExpiry;

    /** Tryb działań wolontariatu (pytanie 3: gdzie/jak). */
    public const MODES = [
        'stacjonarnie' => 'Stacjonarnie',
        'zdalnie' => 'Zdalnie',
        'hybrydowo' => 'Hybrydowo',
    ];

    protected $fillable = [
        'title', 'slug', 'lead',
        'q_beneficiaries', 'q_tasks', 'q_mode', 'q_location', 'q_schedule',
        'q_time_commitment', 'q_benefits', 'q_how_to_apply',
        'application_url', 'application_cta_label', 'szo_form_slug', 'form_definition_id', 'meeting_url', 'meeting_cta_label', 'contact_name', 'contact_email',
        'audience', 'is_published', 'closes_at', 'order', 'archived_at', 'expiry_action',
    ];

    protected $casts = [
        'q_tasks' => 'array',
        'q_benefits' => 'array',
        'is_published' => 'boolean',
        'closes_at' => 'date',
        'archived_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** Opublikowane i nieprzeterminowane — widoczne dla odwiedzających. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->notExpired()
            ->orderBy('order')
            ->latest('id');
    }

    /** Czytelna etykieta trybu. */
    public function modeLabel(): string
    {
        return self::MODES[$this->q_mode] ?? $this->q_mode;
    }

    /**
     * Dokąd prowadzi przycisk „Zgłoś się": formularz z SZO na tej stronie,
     * zewnętrzny formularz, a gdy go nie podano — e-mail kontaktowy oferty.
     */
    public function applyHref(): ?string
    {
        if ($this->isClosed()) {
            return null;
        }
        if ($this->szoForm()) {
            return '#zgloszenie';
        }

        if (filled($this->application_url)) {
            return $this->application_url;
        }

        return filled($this->contact_email) ? 'mailto:'.$this->contact_email : null;
    }

    /** Czy termin zgłoszeń już minął (do oznaczenia w panelu). */
    public function isClosed(): bool
    {
        // Termin obowiązuje do końca dnia (Europe/Warsaw) — tak samo jak na listach (HasExpiry).
        return $this->isExpired();
    }

    public function expiryColumn(): string
    {
        return 'closes_at';
    }

    public function expiryNoticeSubject(): string
    {
        return 'ten nabór wolontariuszy zakończył się';
    }

    /** Publiczny adres — cel przekierowania 301 ze starego adresu po zmianie sluga (RedirectsOldSlug). */
    public function redirectTargetUrl(): ?string
    {
        return \Illuminate\Support\Facades\Route::has('volunteer.show') ? route('volunteer.show', $this) : null;
    }
}
