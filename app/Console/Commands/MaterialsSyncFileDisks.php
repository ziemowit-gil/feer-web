<?php

namespace App\Console\Commands;

use App\Models\EducationalMaterial;
use Illuminate\Console\Command;

/**
 * Przenosi pliki materiałów na właściwy dysk: płatne i odsłaniane po dacie na prywatny,
 * pozostałe na publiczny. Potrzebne raz po wdrożeniu ochrony płatnych plików.
 */
class MaterialsSyncFileDisks extends Command
{
    protected $signature = 'materials:sync-file-disks {--dry-run : Tylko pokaż, co by się zmieniło}';

    protected $description = 'Płatne i odsłaniane po dacie pliki materiałów przenosi na dysk prywatny, pozostałe na publiczny';

    public function handle(): int
    {
        $moved = 0;
        EducationalMaterial::query()->each(function (EducationalMaterial $material) use (&$moved) {
            $media = $material->getFirstMedia('file');
            if (! $media) {
                return;
            }
            $target = $material->visible_from || $material->isPaid() ? 'local' : config('media-library.disk_name', 'public');
            if ($media->disk === $target) {
                return;
            }
            $this->line(sprintf('#%d %s: %s → %s', $material->id, $material->title, $media->disk, $target));
            if (! $this->option('dry-run')) {
                $material->syncFileDisk();
            }
            $moved++;
        });

        $this->info(($this->option('dry-run') ? 'Do przeniesienia: ' : 'Przeniesiono: ') . $moved);

        return self::SUCCESS;
    }
}
