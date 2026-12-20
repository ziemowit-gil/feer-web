<?php

namespace App\Multitenancy\Tasks;

use App\Multitenancy\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Multitenancy\Concerns\UsesMultitenancyConfig;
use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Exceptions\InvalidConfiguration;
use Spatie\Multitenancy\Tasks\SwitchTenantTask;

/**
 * Jak SwitchTenantDatabaseTask ze spatie, ale każda instalacja może mieć własny serwer bazy: host, port, login i hasło
 * z rekordu instalacji nadpisują połączenie `tenant` (puste pola zostają z config/database.php).
 */
class SwitchTenantDatabaseTask implements SwitchTenantTask
{
    use UsesMultitenancyConfig;

    private ?array $base = null;

    public function makeCurrent(IsTenant $tenant): void
    {
        $base = $this->baseConfig();

        $this->apply($tenant instanceof Tenant
            ? $tenant->connectionConfig($base)
            : array_merge($base, ['database' => $tenant->getDatabaseName()]));
    }

    public function forgetCurrent(): void
    {
        if ($this->base !== null) {
            $this->apply(array_merge($this->base, ['database' => null]));
        }
    }

    private function baseConfig(): array
    {
        return $this->base ??= (array) config('database.connections.'.$this->connectionName());
    }

    private function connectionName(): string
    {
        $name = $this->tenantDatabaseConnectionName();

        if ($name === $this->landlordDatabaseConnectionName()) {
            throw InvalidConfiguration::tenantConnectionIsEmptyOrEqualsToLandlordConnection();
        }

        if (config("database.connections.{$name}") === null) {
            throw InvalidConfiguration::tenantConnectionDoesNotExist($name);
        }

        return $name;
    }

    private function apply(array $config): void
    {
        $name = $this->connectionName();

        config(["database.connections.{$name}" => $config]);
        DB::purge($name);
        Model::setConnectionResolver(app('db'));
    }
}
