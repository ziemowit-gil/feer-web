<?php

namespace App\Console\Commands\SektorCms;

use App\Console\Commands\SektorCms\Concerns\RequiresTenancy;
use App\Multitenancy\Tenant;
use App\SaaS\Models\Activity;
use App\SaaS\TenantProvisioner;
use Illuminate\Console\Command;

class TenantPurge extends Command
{
    use RequiresTenancy;

    protected $signature = 'sektorcms:tenant-purge {slug : instalacja z archiwum} {--force : bez pytania o potwierdzenie}';

    protected $description = 'Trwale usuwa instalację z archiwum: jej bazę, pliki i rekord (płatności zostają w historii)';

    public function handle(TenantProvisioner $provisioner): int
    {
        if ($this->tenancyMissing()) {
            return self::FAILURE;
        }

        $tenant = Tenant::query()->where('slug', Tenant::normalizeSlug((string) $this->argument('slug')))->first();

        if (! $tenant) {
            $this->error('Nie ma takiej instalacji.');

            return self::FAILURE;
        }

        if (! $tenant->isArchived()) {
            $this->error('Najpierw przenieś instalację do archiwum (panel → instalacja → „Przenieś do archiwum”).');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Trwale usunąć {$tenant->name}: bazę {$tenant->databaseSummary()} i wszystkie pliki? Tego nie da się cofnąć.")) {
            $this->line('Przerwano.');

            return self::FAILURE;
        }

        $slug = $tenant->slug;
        $provisioner->purge($tenant);
        Activity::record('tenant.purged', "Trwale usunięto instalację {$slug} (konsola)");
        $this->info("Usunięto instalację {$slug}.");

        return self::SUCCESS;
    }
}
