<?php

declare(strict_types=1);

namespace Modules\WecmsHub\Support;

use App\Modules\ModuleManager;
use App\Support\CmsVersion;
use App\Support\Edition;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/** Klient API usługi weCMS „licencje i płatności”. */
final class HubClient
{
    public static function url(): string
    {
        return (string) config('wecms-hub.url');
    }

    /** Token z .env ma pierwszeństwo przed wklejonym w panelu. */
    public static function token(): string
    {
        return trim((string) config('wecms-hub.token')) ?: HubState::storedToken();
    }

    public static function tokenFromEnv(): bool
    {
        return trim((string) config('wecms-hub.token')) !== '';
    }

    public static function connected(): bool
    {
        return self::token() !== '' && self::url() !== '';
    }

    /**
     * Wysyła raport instalacji, zapisuje odpowiedź. Błąd sieci/usługi nie kasuje poprzedniego snapshotu.
     *
     * @throws RuntimeException  z komunikatem dla administratora
     */
    public static function sync(): array
    {
        if (! self::connected()) {
            throw new RuntimeException('Instalacja nie jest połączona z usługą — wklej token witryny.');
        }

        try {
            $response = Http::timeout((int) config('wecms-hub.timeout', 8))->acceptJson()->withToken(self::token())
                ->post(self::url().'/api/v1/sites/sync', ['report' => self::report()]);
        } catch (Throwable $e) {
            return self::fail('Brak połączenia z usługą: '.$e->getMessage());
        }

        if ($response->status() === 401) {
            return self::fail('Usługa nie zna tego tokenu — wygeneruj nowy w panelu usługi i połącz ponownie.');
        }
        if (! $response->successful() || ! is_array($response->json('site'))) {
            return self::fail('Usługa odpowiedziała błędem HTTP '.$response->status().'.');
        }

        $snapshot = $response->json();
        HubState::put(['snapshot' => $snapshot, 'synced_at' => now()->toIso8601String(), 'error' => null]);
        Edition::flush();
        if (! empty($snapshot['self_admin']) && ! HubState::selfAdmin()) {
            HubState::setSelfAdmin(true);
        }
        if (! HubState::selfAdmin() && is_array($snapshot['demo'] ?? null) && array_key_exists('accounts', $snapshot['demo'])) {
            DemoAccounts::apply($snapshot['demo']['accounts']);
        }

        return $snapshot;
    }

    /** Zamówienie z panelu CMS: produkt z cennika albo odnowienie usługi. Zwraca adres strony płatności. */
    public static function order(?string $product, ?int $subscription): string
    {
        try {
            $response = Http::timeout((int) config('wecms-hub.timeout', 8))->acceptJson()->withToken(self::token())
                ->post(self::url().'/api/v1/orders', array_filter(['product' => $product, 'subscription' => $subscription]));
        } catch (Throwable $e) {
            throw new RuntimeException('Brak połączenia z usługą: '.$e->getMessage());
        }

        $url = (string) $response->json('pay_url');
        if (! $response->successful() || ! str_starts_with($url, self::url().'/')) {
            throw new RuntimeException((string) ($response->json('message') ?: 'Usługa nie przyjęła zamówienia (HTTP '.$response->status().').'));
        }

        return $url;
    }

    /** Co instalacja mówi o sobie (bez danych osobowych i treści). */
    public static function report(): array
    {
        $modules = [];
        try {
            $modules = app(ModuleManager::class)->active()->keys()->values()->all();
        } catch (Throwable) {
        }

        $moduleNames = [];
        try {
            $moduleNames = app(ModuleManager::class)->active()->map(fn ($m) => (string) $m->name)->all();
        } catch (Throwable) {
        }

        $template = null;
        $siteName = null;
        try {
            $settings = \App\Models\SiteSetting::current();
            $template = $settings->site_template ?? null;
            $siteName = $settings->site_name ?? null;
        } catch (Throwable) {
        }

        return [
            'app_url' => (string) config('app.url'),
            'cms_version' => CmsVersion::get(),
            'edition' => Edition::current(),
            'edition_reason' => Edition::reason(),
            'modules' => $modules,
            'module_names' => $moduleNames,
            'roles' => \App\Models\User::ROLES,
            'demo_accounts' => array_values((array) HubState::get('demo_accounts', [])),
            'template' => $template,
            'site_name' => $siteName,
            'demo_gate' => DemoGate::active(),
            'self_admin' => HubState::selfAdmin(),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'branch' => self::branch(),
        ];
    }

    private static function branch(): ?string
    {
        $head = base_path('.git/HEAD');
        if (is_file($head) && preg_match('#ref: refs/heads/(.+)#', (string) file_get_contents($head), $m)) {
            return trim($m[1]);
        }

        return null;
    }

    private static function fail(string $message): array
    {
        Log::warning('weCMS hub: '.$message);
        HubState::put(['error' => $message, 'error_at' => now()->toIso8601String()]);

        throw new RuntimeException($message);
    }
}
