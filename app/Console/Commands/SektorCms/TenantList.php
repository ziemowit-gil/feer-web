<?php

namespace App\Console\Commands\SektorCms;

use App\Multitenancy\Tenant;
use Illuminate\Console\Command;

class TenantList extends Command
{
    protected $signature = 'sektorcms:tenants';

    protected $description = 'Lista instalacji SektorCMS';

    public function handle(): int
    {
        $this->table(['slug', 'nazwa', 'domena', 'baza', 'aktywna', 'adres'], Tenant::query()->orderBy('slug')->get()->map(fn (Tenant $t) => [
            $t->slug, $t->name, $t->domain ?? '—', $t->database, $t->is_active ? 'tak' : 'nie', $t->url(),
        ]));

        return self::SUCCESS;
    }
}
