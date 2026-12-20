<?php

namespace App\Console\Commands\SektorCms;

use App\Console\Commands\SektorCms\Concerns\RequiresTenancy;
use App\Multitenancy\Tenant;
use App\SaaS\DomainVerifier;
use App\SaaS\Models\Activity;
use App\SaaS\Models\LoginToken;
use App\SaaS\Money;
use App\SaaS\TenantInspector;
use Illuminate\Console\Command;

class Inspect extends Command
{
    use RequiresTenancy;

    protected $signature = 'sektorcms:inspect {slug? : tylko ta instalacja} {--no-domains : bez sprawdzania własnych domen}';

    protected $description = 'Sprawdza instalacje SektorCMS: bazę, migracje, zużycie i własne domeny';

    public function handle(TenantInspector $inspector, DomainVerifier $verifier): int
    {
        if ($this->tenancyMissing()) {
            return self::FAILURE;
        }

        $tenants = Tenant::query()->notArchived()
            ->when($this->argument('slug'), fn ($q, $slug) => $q->where('slug', Tenant::normalizeSlug((string) $slug)))
            ->orderBy('slug')->get();

        if ($tenants->isEmpty()) {
            $this->warn('Brak instalacji do sprawdzenia.');

            return self::SUCCESS;
        }

        $rows = [];
        $failed = 0;

        foreach ($tenants as $tenant) {
            $result = $inspector->inspect($tenant);
            $failed += $result['health']['database'] ? 0 : 1;

            if ($tenant->domain && ! $this->option('no-domains')) {
                $verifier->verify($tenant);
            }

            $rows[] = [
                $tenant->slug,
                $result['health']['database'] ? 'tak' : 'NIE: '.($result['health']['error'] ?? ''),
                $result['health']['pending_migrations'] ?? '—',
                Money::bytes((int) ($result['usage']['storage_bytes'] ?? 0)),
                $tenant->domain ? $tenant->domain.': '.lcfirst($tenant->domainState()[0]) : '—',
            ];
        }

        LoginToken::query()->where('expires_at', '<', now()->subDay())->delete();

        $this->table(['instalacja', 'baza', 'migracje do wykonania', 'pliki', 'domena'], $rows);

        if (! $this->argument('slug')) {
            Activity::record('operations.inspect', 'Sprawdzenie wszystkich instalacji (konsola, bez połączenia z bazą: '.$failed.')');
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
