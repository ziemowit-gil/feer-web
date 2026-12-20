<?php

namespace App\Console\Commands\SektorCms;

use App\Multitenancy\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class TenantCreate extends Command
{
    protected $signature = 'sektorcms:tenant-create
        {slug : nazwa w adresie app.sektorcms.pl/<slug>}
        {name : nazwa organizacji}
        {--domain= : własna domena (opcjonalnie)}
        {--database= : nazwa bazy (domyślnie sektorcms_<slug>)}
        {--no-migrate : nie uruchamiaj migracji w bazie instalacji}';

    protected $description = 'Zakłada nową instalację SektorCMS: rekord w bazie centralnej, własną bazę i migracje';

    public function handle(): int
    {
        $slug = Tenant::normalizeSlug($this->argument('slug'));
        $domain = Tenant::normalizeDomain($this->option('domain'));

        if (! Tenant::isValidSlug($slug)) {
            $this->error("Nazwa „{$slug}” jest niedozwolona (małe litery, cyfry i myślniki, bez nazw zarezerwowanych).");

            return self::FAILURE;
        }

        if ($domain !== null && ! Tenant::isValidDomain($domain)) {
            $this->error("Niepoprawna domena „{$domain}”.");

            return self::FAILURE;
        }

        if (Tenant::query()->where('slug', $slug)->exists()) {
            $this->error("Instalacja „{$slug}” już istnieje.");

            return self::FAILURE;
        }

        if ($domain !== null && Tenant::query()->where('domain', $domain)->exists()) {
            $this->error("Domena {$domain} jest już przypisana do innej instalacji.");

            return self::FAILURE;
        }

        $database = $this->option('database') ?: 'sektorcms_'.str_replace('-', '_', $slug);
        $this->createDatabase($database);

        $tenant = Tenant::query()->create([
            'name' => $this->argument('name'),
            'slug' => $slug,
            'domain' => $domain,
            'database' => $database,
            'is_active' => true,
        ]);

        if (! $this->option('no-migrate')) {
            $tenant->execute(fn () => Artisan::call('migrate', ['--database' => 'tenant', '--force' => true], $this->output));
        }

        $this->info("Instalacja gotowa: {$tenant->url()}");

        return self::SUCCESS;
    }

    private function createDatabase(string $database): void
    {
        $driver = config('database.connections.tenant.driver');

        if ($driver === 'sqlite') {
            if (! file_exists($database)) {
                touch($database);
            }

            return;
        }

        if (! preg_match('/^[A-Za-z0-9_]+$/', $database)) {
            throw new \InvalidArgumentException("Niedozwolona nazwa bazy: {$database}");
        }

        DB::connection('landlord')->statement("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
}
