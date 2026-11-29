<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Donations\Models\Setting;

/**
 * Ustawienia modułu w tabeli dn_settings (klucz → wartość JSON). Wartości tłumaczone
 * (np. szablon PDF, temat maila) są mapami języków.
 */
final class Settings
{
    private const CACHE = 'donations.settings';

    public const DEFAULTS = [
        'license_key' => '',
        'org_name' => '',
        'org_address' => '',
        'org_krs' => '',
        'org_nip' => '',
        'org_email' => '',
        'notify_email' => '',
        'ticker_anonymous_label' => null, // tłumaczone teksty są w Texts
        'pdf_enabled' => false,
        'webhook_url' => '',
        'webhook_secret' => '',
        'webhook_enabled' => false,
        'manage_link_in_footer' => true,
        'manual_plan' => '',
        'test_mode' => false,
        'theme' => 'auto',
        'only_polish' => false,
        'layout_default' => null,
        'bar_enabled' => false,
        'bar_position' => 'top',
        'bar_scope' => 'home',
        'bar_campaign_id' => null,
        'theme_color' => '',
        'theme_radius' => '.5rem',
        'support_campaign_id' => null,
        'manual_expires_at' => null,
        'manual_note' => '',
        // Wygląd maili (E-maile → Wygląd): logo (adres), kolor paska i przycisków, stopka.
        'mail_logo' => '',
        'mail_accent' => '',
        'mail_footer' => '',
    ];

    public static function all(): array
    {
        // Domyślne wartości dokładamy przy każdym odczycie, nie w cache — nowe ustawienia z aktualizacji
        // modułu działają od razu, bez czyszczenia pamięci podręcznej.
        $rows = Cache::rememberForever(self::CACHE, function (): array {
            try {
                if (! Schema::hasTable('dn_settings')) {
                    return [];
                }

                return Setting::query()->pluck('value', 'key')->map(fn ($v) => json_decode((string) $v, true))->all();
            } catch (\Throwable) {
                return [];
            }
        });

        return array_merge(self::DEFAULTS, is_array($rows) ? $rows : []);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default;
    }

    /** Nazwa organizacji do maili, PDF i zgód; puste pole w ustawieniach = nazwa serwisu. */
    public static function orgName(): string
    {
        $name = trim((string) self::get('org_name'));
        if ($name !== '') {
            return $name;
        }
        try {
            $site = (string) (\App\Models\SiteSetting::current()->site_name ?? '');
        } catch (\Throwable) {
            $site = '';
        }

        return $site !== '' ? $site : (string) config('app.name');
    }

    public static function set(string $key, mixed $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => json_encode($value, JSON_UNESCAPED_UNICODE)]);
        Cache::forget(self::CACHE);
    }

    public static function setMany(array $values): void
    {
        foreach ($values as $k => $v) {
            Setting::query()->updateOrCreate(['key' => $k], ['value' => json_encode($v, JSON_UNESCAPED_UNICODE)]);
        }
        Cache::forget(self::CACHE);
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE);
    }
}
