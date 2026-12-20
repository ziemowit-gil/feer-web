<?php

namespace App\Console\Commands\SektorCms;

use App\Console\Commands\SektorCms\Concerns\RequiresTenancy;
use App\Multitenancy\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class EachTenant extends Command
{
    use RequiresTenancy;

    protected $signature = 'sektorcms:each
        {artisanCommand : polecenie CMS z argumentami, np. "content:auto-archive"}
        {--tenant=* : tylko te instalacje (nazwa z adresu)}
        {--all : także wstrzymane instalacje}';

    protected $description = 'Uruchamia polecenie CMS kolejno w każdej działającej instalacji (błąd w jednej nie zatrzymuje pozostałych)';

    public function handle(): int
    {
        if ($this->tenancyMissing()) {
            return self::FAILURE;
        }

        $command = trim((string) $this->argument('artisanCommand'));
        $tenants = Tenant::query()->notArchived()
            ->when(! $this->option('all'), fn ($q) => $q->whereNotIn('status', ['suspended', 'cancelled']))
            ->when($this->option('tenant'), fn ($q, array $slugs) => $q->whereIn('slug', array_map([Tenant::class, 'normalizeSlug'], $slugs)))
            ->orderBy('slug')->get();

        $failed = 0;

        foreach ($tenants as $tenant) {
            $this->line("<comment>{$tenant->slug}</comment>: {$command}");

            try {
                $exit = $tenant->execute(fn () => Artisan::call($command, [], $this->output));
                $failed += $exit === 0 ? 0 : 1;
            } catch (\Throwable $e) {
                report($e);
                $this->error("{$tenant->slug}: {$e->getMessage()}");
                $failed++;
            }
        }

        if ($failed) {
            $this->warn("Błędy w {$failed} z {$tenants->count()} instalacji.");
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
