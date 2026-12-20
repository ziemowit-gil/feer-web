<?php

namespace App\SaaS\Models;

use App\Multitenancy\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Spatie\Multitenancy\Models\Concerns\UsesLandlordConnection;

/** Komunikat z panelu SektorCMS pokazywany w panelach administracyjnych instalacji (np. prace serwisowe). */
class Announcement extends Model
{
    use UsesLandlordConnection;

    public const LEVELS = ['info' => 'Informacja', 'warning' => 'Ważne'];

    public const AUDIENCES = ['all' => 'Wszystkie instalacje', 'plans' => 'Instalacje w wybranych planach', 'tenants' => 'Wybrane instalacje'];

    protected $table = 'saas_announcements';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'audience_ids' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function isLive(): bool
    {
        return $this->is_active
            && ($this->starts_at === null || $this->starts_at->lte(now()))
            && ($this->ends_at === null || $this->ends_at->gte(now()));
    }

    public function appliesTo(Tenant $tenant): bool
    {
        $ids = array_map('intval', (array) $this->audience_ids);

        return match ($this->audience) {
            'plans' => $tenant->plan_id !== null && in_array((int) $tenant->plan_id, $ids, true),
            'tenants' => in_array((int) $tenant->getKey(), $ids, true),
            default => true,
        };
    }

    public function stateLabel(): array
    {
        return match (true) {
            ! $this->is_active => ['Wyłączony', 'dot-muted'],
            $this->starts_at !== null && $this->starts_at->gt(now()) => ['Zaplanowany', 'dot-warn'],
            $this->ends_at !== null && $this->ends_at->lt(now()) => ['Zakończony', 'dot-muted'],
            default => ['Widoczny', 'dot-ok'],
        };
    }

    /** @return Collection<int, self> */
    public static function forTenant(Tenant $tenant): Collection
    {
        return static::query()->where('is_active', true)->orderByDesc('id')->get()
            ->filter(fn (self $a) => $a->isLive() && $a->appliesTo($tenant))
            ->values();
    }

    /** @return Collection<int, self> */
    public static function forCurrentTenant(): Collection
    {
        try {
            $tenant = Tenant::current();

            return $tenant ? static::forTenant($tenant) : collect();
        } catch (\Throwable) {
            return collect();
        }
    }
}
