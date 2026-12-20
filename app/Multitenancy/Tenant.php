<?php

namespace App\Multitenancy;

use Spatie\Multitenancy\Models\Tenant as SpatieTenant;

/**
 * Instalacja SektorCMS (tenant). Rekord w bazie centralnej (landlord); treść instalacji w jej własnej bazie.
 *
 * @property string $name
 * @property string $slug      nazwa w adresie app.sektorcms.pl/<slug>
 * @property string|null $domain  własna domena (opcjonalna)
 * @property string $database
 * @property bool $is_active
 */
class Tenant extends SpatieTenant
{
    protected $table = 'tenants';

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'settings' => 'array',
    ];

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
            && ! in_array($slug, config('sektorcms.reserved_slugs', []), true);
    }

    public static function isValidDomain(string $domain): bool
    {
        return (bool) filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            && str_contains($domain, '.')
            && $domain !== config('sektorcms.central_domain');
    }

    /** Adres główny instalacji: własna domena albo app.sektorcms.pl/<slug>. */
    public function url(): string
    {
        if ($this->domain) {
            return 'https://'.$this->domain;
        }

        return 'https://'.config('sektorcms.central_domain').'/'.$this->slug;
    }
}
