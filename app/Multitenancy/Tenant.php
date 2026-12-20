<?php

namespace App\Multitenancy;

use App\SaaS\Models\Customer;
use App\SaaS\Models\Payment;
use App\SaaS\Models\Plan;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Multitenancy\Models\Tenant as SpatieTenant;

/**
 * Instalacja SektorCMS (tenant). Rekord w bazie centralnej (landlord); treść instalacji w jej własnej bazie —
 * na serwerze domyślnym albo na własnym (db_host/db_port/db_username/db_password, hasło szyfrowane).
 *
 * @property string $name
 * @property string $slug      nazwa w adresie app.sektorcms.pl/<slug>
 * @property string|null $domain  własna domena (opcjonalna)
 * @property string $database
 * @property string $status    trial | active | past_due | suspended | cancelled
 */
class Tenant extends SpatieTenant
{
    public const STATUSES = [
        'trial' => 'Okres próbny',
        'active' => 'Aktywna',
        'past_due' => 'Zaległa płatność',
        'suspended' => 'Wstrzymana',
        'cancelled' => 'Zakończona',
    ];

    protected $table = 'tenants';

    protected $guarded = ['id'];

    protected $hidden = ['db_password'];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'usage' => 'array',
            'health' => 'array',
            'trial_ends_at' => 'date',
            'paid_until' => 'date',
            'suspended_at' => 'datetime',
            'archived_at' => 'datetime',
            'domain_verified_at' => 'datetime',
            'domain_checked_at' => 'datetime',
            'domain_check' => 'array',
            'inspected_at' => 'datetime',
            'db_password' => 'encrypted',
            'db_port' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public static function normalizeSlug(string $slug): string
    {
        return strtolower(trim($slug, " /\t\n"));
    }

    public static function normalizeDomain(?string $domain): ?string
    {
        $domain = strtolower(trim((string) $domain));
        $domain = preg_replace('#^https?://#', '', $domain);
        $domain = rtrim((string) strtok($domain, '/'), '.');

        return $domain === '' ? null : $domain;
    }

    public static function isValidSlug(string $slug): bool
    {
        return (bool) preg_match('/^[a-z0-9](?:[a-z0-9-]{0,48}[a-z0-9])?$/', $slug)
            && ! in_array($slug, config('sektorcms.reserved_slugs', []), true)
            && $slug !== trim((string) config('sektorcms.panel_path', 'panel'), '/');
    }

    public static function isValidDomain(string $domain): bool
    {
        return (bool) filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            && str_contains($domain, '.')
            && $domain !== config('sektorcms.central_domain');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /** Czy strona i panel instalacji są dostępne (zaległość w płatności jeszcze nie blokuje). */
    public function isAccessible(): bool
    {
        return ! $this->isArchived() && ! in_array($this->status, ['suspended', 'cancelled'], true);
    }

    public function statusLabel(): string
    {
        return $this->isArchived() ? 'W archiwum' : (self::STATUSES[$this->status] ?? $this->status);
    }

    public function dotClass(): string
    {
        return match (true) {
            $this->isArchived(), $this->status === 'cancelled' => 'dot-muted',
            $this->status === 'suspended' => 'dot-danger',
            $this->status === 'past_due' => 'dot-warn',
            default => 'dot-ok',
        };
    }

    public function hasVerifiedDomain(): bool
    {
        return $this->domain !== null && $this->domain_verified_at !== null;
    }

    /** Adres główny: własna domena, gdy już działa (patrz DomainVerifier), inaczej app.sektorcms.pl/<slug>. */
    public function url(): string
    {
        return $this->hasVerifiedDomain() ? (string) $this->domainUrl() : $this->pathUrl();
    }

    public function pathUrl(): string
    {
        return rtrim((string) config('sektorcms.central_url'), '/').'/'.$this->slug;
    }

    /** Adres pod własną domeną; schemat i port jak w adresie centralnym (na produkcji https bez portu). */
    public function domainUrl(): ?string
    {
        if (! $this->domain) {
            return null;
        }

        $central = parse_url((string) config('sektorcms.central_url')) ?: [];

        return ($central['scheme'] ?? 'https').'://'.$this->domain.(isset($central['port']) ? ':'.$central['port'] : '');
    }

    public function displayAddress(): string
    {
        return (string) preg_replace('#^https?://#', '', $this->url());
    }

    /** Stan własnej domeny do panelu. @return array{0: string, 1: string} opis i klasa kropki */
    public function domainState(): array
    {
        $check = (array) $this->domain_check;

        return match (true) {
            $this->domain === null => ['Brak własnej domeny', 'dot-muted'],
            $this->domain_verified_at !== null && ($check['ok'] ?? true) === false => ['Działa, ale ostatnie sprawdzenie się nie udało', 'dot-warn'],
            $this->domain_verified_at !== null => ['Działa, to główny adres', 'dot-ok'],
            $this->domain_checked_at === null => ['Jeszcze nie sprawdzona', 'dot-muted'],
            ! empty($check['http']) => ['Kieruje na SektorCMS, brak ważnego certyfikatu HTTPS', 'dot-warn'],
            default => ['Nie kieruje na SektorCMS', 'dot-danger'],
        };
    }

    public function adminUrl(): string
    {
        return $this->url().'/'.trim((string) config('app.admin_prefix', 'admin'), '/');
    }

    /** @return array{private: string, public: string} */
    public function storagePaths(): array
    {
        return [
            'private' => storage_path('app/tenants/'.$this->slug),
            'public' => storage_path('app/public/tenants/'.$this->slug),
        ];
    }

    public function ensureVerificationToken(): string
    {
        if (! $this->domain_verification_token) {
            $this->forceFill(['domain_verification_token' => Str::lower(Str::random(32))])->save();
        }

        return $this->domain_verification_token;
    }

    public function usesOwnDatabaseServer(): bool
    {
        return filled($this->db_host) || filled($this->db_username);
    }

    /** Połączenie `tenant` dla tej instalacji: puste pola serwera biorą wartości z config/database.php. */
    public function connectionConfig(array $base): array
    {
        $own = array_filter([
            'host' => $this->db_host,
            'port' => $this->db_port,
            'username' => $this->db_username,
            'password' => $this->db_password,
        ], fn ($value) => $value !== null && $value !== '');

        return array_merge($base, $own, ['database' => $this->getDatabaseName()]);
    }

    public function databaseSummary(): string
    {
        if (! $this->usesOwnDatabaseServer()) {
            return $this->database.' (serwer domyślny)';
        }

        return $this->database.' na '.($this->db_host ?: 'serwerze domyślnym').($this->db_port ? ':'.$this->db_port : '')
            .($this->db_username ? ', użytkownik '.$this->db_username : '');
    }

    /** Do kiedy trwa okres próbny albo opłacony abonament. */
    public function coveredUntil(): ?CarbonInterface
    {
        return $this->status === 'trial' ? $this->trial_ends_at : $this->paid_until;
    }

    /** @return list<string> */
    public function limitIssues(): array
    {
        $plan = $this->plan;
        $usage = (array) $this->usage;

        if (! $plan || $usage === []) {
            return [];
        }

        $issues = [];

        if ($plan->limit_storage_mb && ($usage['storage_bytes'] ?? 0) > $plan->limit_storage_mb * 1024 * 1024) {
            $issues[] = 'Pliki: '.\App\SaaS\Money::bytes($usage['storage_bytes']).' przy limicie '.\App\SaaS\Money::bytes($plan->limit_storage_mb * 1024 * 1024);
        }

        if ($plan->limit_users && ($usage['users'] ?? 0) > $plan->limit_users) {
            $issues[] = "Konta: {$usage['users']} przy limicie {$plan->limit_users}";
        }

        if ($plan->limit_sites && ($usage['sites'] ?? 0) > $plan->limit_sites) {
            $issues[] = "Witryny: {$usage['sites']} przy limicie {$plan->limit_sites}";
        }

        return $issues;
    }

    /** Problemy do listy „Wymaga uwagi”. @return list<array{level: string, text: string}> */
    public function issues(): array
    {
        if ($this->isArchived()) {
            return [];
        }

        $issues = [];

        if ($this->status === 'past_due') {
            $issues[] = ['level' => 'error', 'text' => 'Zaległa płatność'.($this->paid_until ? ' (opłacona do '.$this->paid_until->format('d.m.Y').')' : '')];
        }

        if ($this->status === 'suspended') {
            $issues[] = ['level' => 'error', 'text' => 'Instalacja wstrzymana'.($this->suspended_reason ? ': '.$this->suspended_reason : '')];
        }

        $warnDays = (int) config('sektorcms.billing.trial_warning_days', 7);
        if ($this->status === 'trial' && $this->trial_ends_at && $this->trial_ends_at->lte(today()->addDays($warnDays))) {
            $issues[] = ['level' => 'warn', 'text' => 'Okres próbny kończy się '.$this->trial_ends_at->format('d.m.Y')];
        }

        if ($this->domain && $this->domainState()[1] !== 'dot-ok') {
            $issues[] = ['level' => 'warn', 'text' => "Domena {$this->domain}: ".lcfirst($this->domainState()[0])];
        }

        foreach ($this->limitIssues() as $text) {
            $issues[] = ['level' => 'warn', 'text' => 'Przekroczony limit planu. '.$text];
        }

        $health = (array) $this->health;
        if ($health !== [] && empty($health['database'])) {
            $issues[] = ['level' => 'error', 'text' => 'Brak połączenia z bazą'.(! empty($health['error']) ? ': '.$health['error'] : '')];
        } elseif (! empty($health['pending_migrations'])) {
            $issues[] = ['level' => 'warn', 'text' => 'Niewykonane migracje: '.$health['pending_migrations']];
        }

        return $issues;
    }
}
