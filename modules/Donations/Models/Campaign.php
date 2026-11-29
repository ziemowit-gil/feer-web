<?php

declare(strict_types=1);

namespace Modules\Donations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Donations\Concerns\HasTranslations;

class Campaign extends Model
{
    use HasTranslations;

    public const TYPES = ['general' => 'Zbiórka ogólna (statutowa)', 'goal' => 'Zbiórka celowa / cegiełka'];
    public const LAYOUTS = ['single' => 'Jeden ekran', 'wizard' => 'Kreator w 3 krokach'];
    public const STATUSES = ['draft' => 'Szkic', 'active' => 'Aktywna', 'ended' => 'Zakończona'];
    public const PAYMENT_MODES = [
        'online' => 'Płatność online w CMS (bramki)',
        'embed' => 'Widżet wplacam.ngo.pl osadzony na stronie',
        'external' => 'Przekierowanie do zewnętrznej zbiórki',
        'offline' => 'Tylko przelew tradycyjny / BLIK na telefon',
    ];

    protected $table = 'dn_campaigns';

    protected $guarded = ['id', 'raised_amount', 'donors_count'];

    protected $casts = [
        'title' => 'array', 'lead' => 'array', 'body' => 'array', 'thank_you' => 'array', 'image_alt' => 'array',
        'reward_description' => 'array', 'gateways' => 'array', 'bank_account_ids' => 'array', 'layout_config' => 'array',
        'starts_at' => 'datetime', 'ends_at' => 'datetime',
        'allow_one_time' => 'boolean', 'allow_recurring' => 'boolean', 'allow_custom_amount' => 'boolean',
        'offline_enabled' => 'boolean', 'ticker_enabled' => 'boolean', 'show_donors_count' => 'boolean', 'rewards_enabled' => 'boolean',
        'goal_amount' => 'integer', 'raised_amount' => 'integer', 'donors_count' => 'integer',
        'min_amount' => 'integer', 'max_amount' => 'integer', 'default_amount' => 'integer', 'reward_min_amount' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function impactTiers(): HasMany
    {
        return $this->hasMany(ImpactTier::class)->orderBy('sort')->orderBy('amount');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function externalContributions(): HasMany
    {
        return $this->hasMany(ExternalContribution::class)->latest('contributed_on');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /** Czy przyjmuje wpłaty teraz (aktywna, w terminie). */
    public function isOpen(): bool
    {
        return $this->status === 'active'
            && ($this->starts_at === null || $this->starts_at->isPast())
            && ($this->ends_at === null || $this->ends_at->isFuture());
    }

    public function isGoal(): bool
    {
        return $this->type === 'goal' && $this->goal_amount > 0;
    }

    public function progressPercent(): int
    {
        return $this->isGoal() ? (int) min(100, floor($this->raised_amount * 100 / max(1, $this->goal_amount))) : 0;
    }

    public function bankAccounts()
    {
        $ids = array_filter(array_map('intval', $this->bank_account_ids ?? []));

        return BankAccount::query()->where('is_active', true)
            ->when($ids, fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('sort')->get();
    }

    /** Przelicza licznik: wpłaty online zakończone + środki zewnętrzne. */
    public function recalculateTotals(): void
    {
        $online = $this->payments()->where('status', 'completed')->where('is_test', false);
        $external = $this->externalContributions();
        $this->forceFill([
            'raised_amount' => (int) (clone $online)->sum('amount') + (int) $external->sum('amount'),
            'donors_count' => (int) (clone $online)->distinct()->count('donor_id') + (int) $this->externalContributions()->sum('donors_count'),
        ])->saveQuietly();
    }
}
