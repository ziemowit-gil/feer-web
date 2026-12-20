<?php

namespace App\SaaS;

use App\Multitenancy\Tenant;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Stan i zużycie instalacji: połączenie z bazą, niewykonane migracje, pliki, konta, strony, witryny. */
class TenantInspector
{
    /** @return array{usage: array<string, int>, health: array<string, mixed>} */
    public function inspect(Tenant $tenant): array
    {
        $usage = ['storage_bytes' => $this->storageBytes($tenant)];
        $health = ['database' => false, 'error' => null, 'pending_migrations' => null];

        try {
            $tenant->execute(function () use (&$usage, &$health) {
                $connection = DB::connection(config('multitenancy.tenant_database_connection_name') ?: 'tenant');
                $connection->getPdo();
                $health['database'] = true;

                $schema = $connection->getSchemaBuilder();

                foreach (['users' => 'users', 'pages' => 'pages', 'news' => 'news', 'sites' => 'site_settings'] as $key => $table) {
                    if (! $schema->hasTable($table)) {
                        continue;
                    }

                    $query = $connection->table($table);

                    if ($table === 'site_settings' && $schema->hasColumn('site_settings', 'trashed_at')) {
                        $query->whereNull('trashed_at');
                    }

                    $usage[$key] = $query->count();
                }

                $health['pending_migrations'] = $this->pendingMigrations($connection);
            });
        } catch (\Throwable $e) {
            $health['database'] = $health['database'] ?? false;
            $health['error'] = Str::limit($e->getMessage(), 300);
        }

        $tenant->forceFill(['usage' => $usage, 'health' => $health, 'inspected_at' => now()])->save();

        return ['usage' => $usage, 'health' => $health];
    }

    private function pendingMigrations(Connection $connection): ?int
    {
        if (! $connection->getSchemaBuilder()->hasTable('migrations')) {
            return null;
        }

        $migrator = app('migrator');
        $files = $migrator->getMigrationFiles(array_merge([database_path('migrations')], $migrator->paths()));
        $ran = $connection->table('migrations')->pluck('migration')->all();

        return count(array_diff(array_keys($files), $ran));
    }

    private function storageBytes(Tenant $tenant): int
    {
        $bytes = 0;

        foreach ($tenant->storagePaths() as $path) {
            if (! is_dir($path)) {
                continue;
            }

            try {
                $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));

                foreach ($files as $file) {
                    if ($file->isFile()) {
                        $bytes += $file->getSize();
                    }
                }
            } catch (\Throwable) {
                continue;
            }
        }

        return $bytes;
    }
}
