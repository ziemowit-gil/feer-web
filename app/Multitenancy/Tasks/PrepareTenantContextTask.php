<?php

namespace App\Multitenancy\Tasks;

use App\Http\Middleware\MountTenant;
use App\Models\SiteSetting;
use App\Support\Edition;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Tasks\SwitchTenantTask;

/**
 * Gdy instalacja jest bieżąca, domyślnym połączeniem jest jej baza (także w panelu SektorCMS i w konsoli),
 * a zapamiętane w pamięci ustawienia witryny i edycja nie przechodzą z jednej instalacji do drugiej.
 * Pamięć podręczna w bazie (CACHE_STORE=database) idzie do tabeli `cache` w bazie instalacji: magazyn jest
 * tworzony od nowa po zmianie połączenia (PrefixCacheTask sam ustawia tylko prefiks w istniejącym magazynie).
 */
class PrepareTenantContextTask implements SwitchTenantTask
{
    private ?string $previousDefault = null;

    private ?string $previousGuard = null;

    /** @var array{connection: mixed, lock_connection: mixed}|null */
    private ?array $previousCacheConnections = null;

    public function makeCurrent(IsTenant $tenant): void
    {
        $tenantConnection = config('multitenancy.tenant_database_connection_name');

        if ($tenantConnection && config('database.default') !== $tenantConnection) {
            $this->previousDefault ??= config('database.default');
            config(['database.default' => $tenantConnection]);
        }

        if ($tenantConnection) {
            $this->previousCacheConnections ??= [
                'connection' => config('cache.stores.database.connection'),
                'lock_connection' => config('cache.stores.database.lock_connection'),
            ];
            config(['cache.stores.database.connection' => $tenantConnection, 'cache.stores.database.lock_connection' => $tenantConnection]);
        }

        // Panel SektorCMS loguje przez strażnika `landlord`; kod CMS w instalacji (obserwatory, uprawnienia)
        // ma widzieć tylko konta instalacji, więc w jej kontekście domyślny jest `web`.
        if (Auth::getDefaultDriver() !== 'web') {
            $this->previousGuard ??= Auth::getDefaultDriver();
            Auth::shouldUse('web');
        }

        $this->flush();
    }

    public function forgetCurrent(): void
    {
        if ($this->previousDefault !== null) {
            config(['database.default' => $this->previousDefault]);
            $this->previousDefault = null;
        }

        if ($this->previousGuard !== null) {
            Auth::shouldUse($this->previousGuard);
            $this->previousGuard = null;
        }

        if ($this->previousCacheConnections !== null) {
            config([
                'cache.stores.database.connection' => $this->previousCacheConnections['connection'],
                'cache.stores.database.lock_connection' => $this->previousCacheConnections['lock_connection'],
            ]);
            $this->previousCacheConnections = null;
        }

        $this->flush();

        if (MountTenant::inLandlordMode()) {
            MountTenant::bindLandlordSiteSettings();
        }
    }

    private function flush(): void
    {
        if (app()->resolved('cache')) {
            app('cache')->forgetDriver('database');
            app()->forgetInstance('cache.store');
            app()->forgetInstance(Repository::class);
            Cache::clearResolvedInstance('cache');
        }

        Edition::flush();
        app()->forgetInstance(SiteSetting::CURRENT_SITE_BINDING);
        \Closure::bind(static function (): void {
            static::$cached = null;
        }, null, SiteSetting::class)();
    }
}
