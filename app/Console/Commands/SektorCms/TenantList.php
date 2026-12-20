<?php

namespace App\Console\Commands\SektorCms;

use App\Console\Commands\SektorCms\Concerns\RequiresTenancy;
use App\Multitenancy\Tenant;
use Illuminate\Console\Command;

class TenantList extends Command
{
    use RequiresTenancy;

    protected $signature = 'sektorcms:tenants {--archived : także instalacje w archiwum}';

    protected $description = 'Lista instalacji SektorCMS';

    public function handle(): int
    {
        if ($this->tenancyMissing()) {
            return self::FAILURE;
        }

        $tenants = Tenant::query()->with('plan')
            ->when(! $this->option('archived'), fn ($q) => $q->notArchived())
            ->orderBy('slug')->get();

        $this->table(['slug', 'nazwa', 'plan', 'stan', 'do kiedy', 'domena', 'baza', 'adres'], $tenants->map(fn (Tenant $t) => [
            $t->slug,
            $t->name,
            $t->plan?->key ?? '—',
            $t->statusLabel(),
            $t->coveredUntil()?->format('Y-m-d') ?? '—',
            $t->domain ? $t->domain.' ('.lcfirst($t->domainState()[0]).')' : '—',
            $t->databaseSummary(),
            $t->url(),
        ]));

        return self::SUCCESS;
    }
}
