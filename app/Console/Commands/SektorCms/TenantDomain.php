<?php

namespace App\Console\Commands\SektorCms;

use App\Multitenancy\Tenant;
use Illuminate\Console\Command;

class TenantDomain extends Command
{
    protected $signature = 'sektorcms:tenant-domain
        {slug : instalacja}
        {domain? : nowa domena (bez niej pokazuje obecną)}
        {--remove : odpina domenę}';

    protected $description = 'Dopina, zmienia albo odpina własną domenę instalacji SektorCMS';

    public function handle(): int
    {
        $tenant = Tenant::query()->where('slug', Tenant::normalizeSlug($this->argument('slug')))->first();

        if (! $tenant) {
            $this->error('Nie ma takiej instalacji.');

            return self::FAILURE;
        }

        if ($this->option('remove')) {
            $tenant->update(['domain' => null]);
            $this->info("Domena odpięta. Adres: {$tenant->url()}");

            return self::SUCCESS;
        }

        $domain = Tenant::normalizeDomain($this->argument('domain'));

        if ($domain === null) {
            $this->line($tenant->domain ? "Domena: {$tenant->domain}" : 'Brak własnej domeny.');

            return self::SUCCESS;
        }

        if (! Tenant::isValidDomain($domain)) {
            $this->error("Niepoprawna domena „{$domain}”.");

            return self::FAILURE;
        }

        if (Tenant::query()->where('domain', $domain)->whereKeyNot($tenant->getKey())->exists()) {
            $this->error("Domena {$domain} jest już przypisana do innej instalacji.");

            return self::FAILURE;
        }

        $tenant->update(['domain' => $domain]);
        $this->info("Dopięto {$domain}. Ustaw rekord DNS (CNAME na ".config('sektorcms.central_domain').') i certyfikat HTTPS dla tej domeny.');

        return self::SUCCESS;
    }
}
