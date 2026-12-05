<?php

namespace App\Console\Commands;

use App\Models\EducationalMaterial;
use Illuminate\Console\Command;

/**
 * Miniaturki PDF materiałów edukacyjnych (/materialy): dorabia brakujące, z --force odświeża wszystkie.
 *
 * @author Ziemowit Gil <ziemowit.gil@feer.org.pl>
 */
class MaterialsPdfThumbnails extends Command
{
    protected $signature = 'materials:pdf-thumbnails {--force : Odśwież też istniejące miniaturki} {--id=* : Tylko wybrane materiały}';

    protected $description = 'Tworzy miniaturki pierwszej strony PDF dla materiałów edukacyjnych';

    public function handle(): int
    {
        $query = EducationalMaterial::query()->whereIn('type', ['pdf', 'scenariusz']);
        if ($ids = $this->option('id')) {
            $query->whereIn('id', $ids);
        }

        $done = $skipped = $failed = 0;

        foreach ($query->get() as $material) {
            if (! $material->getFirstMedia('file')) {
                continue;
            }
            if (! $this->option('force') && $material->getFirstMedia('thumbnail')) {
                $skipped++;

                continue;
            }

            if ($material->refreshPdfThumbnail()) {
                $done++;
                $this->line("✓ {$material->id} {$material->title}");
            } else {
                $failed++;
                $this->warn("✗ {$material->id} {$material->title}");
            }
        }

        $this->info("Gotowe: {$done}, pominięte (już są): {$skipped}, nieudane: {$failed}.");

        if ($failed && $done === 0) {
            $this->warn('Serwer nie umie renderować PDF: zainstaluj poppler-utils (pdftoppm) albo Imagick z Ghostscriptem. Do tego czasu karty rysują miniaturki w przeglądarce.');
        }

        return self::SUCCESS;
    }
}
