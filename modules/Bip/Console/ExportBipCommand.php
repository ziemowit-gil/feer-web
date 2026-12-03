<?php

declare(strict_types=1);

namespace Modules\Bip\Console;

use App\Models\SiteSetting;
use Illuminate\Console\Command;
use Modules\Bip\Support\BipExporter;

/** Eksport całego BIP witryny do ZIP (bip.xml + html/ + pliki/). */
final class ExportBipCommand extends Command
{
    protected $signature = 'bip:export {path? : Docelowy plik ZIP} {--site= : Slug witryny sieci (domyślnie główna)}';

    protected $description = 'Eksportuje cały BIP (XML, HTML i załączniki) do paczki ZIP.';

    public function handle(BipExporter $exporter): int
    {
        if ($slug = $this->option('site')) {
            $site = SiteSetting::where('slug', $slug)->first();
            if (! $site) {
                $this->error("Nie ma witryny o slugu {$slug}.");

                return self::FAILURE;
            }
            app()->instance(SiteSetting::CURRENT_SITE_BINDING, $site);
        }

        $path = $this->argument('path') ?: storage_path('app/bip-eksport-'.date('Ymd-His').'.zip');
        $exporter->export($path);
        $this->info("Gotowe: {$path}");

        return self::SUCCESS;
    }
}
