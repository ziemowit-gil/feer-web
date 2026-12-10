<?php

namespace App\Console\Commands;

use App\Support\Performance\CacheInvalidator;
use Illuminate\Console\Command;

class PerformanceCacheClear extends Command
{
    protected $signature = 'perf:clear {--site= : Tylko witryna o tym ID} {--cdn : Także cały cache Cloudflare}';

    protected $description = 'Czyści full-page cache, fragmenty i dane z grupami (bez reszty cache aplikacji)';

    public function handle(CacheInvalidator $invalidator): int
    {
        if ($site = $this->option('site')) {
            $invalidator->flushSite((int) $site);
            $this->info("Wyczyszczono cache stron i fragmentów witryny {$site}.");

            return self::SUCCESS;
        }

        $invalidator->flushEverything((bool) $this->option('cdn'));
        $this->info('Wyczyszczono cache stron, fragmentów i danych'.($this->option('cdn') ? ' oraz Cloudflare.' : '.'));

        return self::SUCCESS;
    }
}
