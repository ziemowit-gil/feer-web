<?php

namespace App\Console\Commands;

use App\Models\EducationalMaterial;
use App\Support\MaterialWindows;
use Illuminate\Console\Command;

/**
 * Import okienek (np. kalendarza adwentowego) z pliku kolejka.json: materiał PDF z datą odsłonięcia
 * i serią, plik na dysku prywatnym. Ponowne uruchomienie aktualizuje materiały o tym samym tytule w serii.
 */
class ImportMaterialWindows extends Command
{
    protected $signature = 'materials:import-windows
                            {json : Ścieżka do kolejka.json (pola: data, nr, tytul, opis, plik)}
                            {series : Nazwa serii, np. adwent-2026}
                            {--dir= : Katalog z plikami PDF (domyślnie katalog pliku JSON)}
                            {--group=nauczyciele : Grupa docelowa}
                            {--replace-files : Wgraj PDF ponownie także dla materiałów, które już mają plik}
                            {--dry-run : Tylko pokaż, co zostałoby zapisane}';

    protected $description = 'Importuje okienka materiałów (kalendarz adwentowy) z kolejka.json';

    public function handle(): int
    {
        $series = strtolower((string) $this->argument('series'));
        if (! preg_match('/^'.MaterialWindows::SERIES_PATTERN.'$/', $series)) {
            $this->error('Nazwa serii: małe litery bez polskich znaków, cyfry i łączniki.');

            return self::FAILURE;
        }
        $group = (string) $this->option('group');
        if (! array_key_exists($group, EducationalMaterial::TARGET_GROUPS)) {
            $this->error('Nieznana grupa docelowa: '.$group);

            return self::FAILURE;
        }

        $json = (string) $this->argument('json');
        $items = is_file($json) ? json_decode((string) file_get_contents($json), true) : null;
        if (! is_array($items)) {
            $this->error('Nie mogę odczytać pliku JSON: '.$json);

            return self::FAILURE;
        }
        $dir = rtrim((string) ($this->option('dir') ?: dirname($json)), '/');

        $done = 0;
        foreach ($items as $i => $item) {
            $title = trim((string) ($item['tytul'] ?? ''));
            $date = (string) ($item['data'] ?? '');
            if ($title === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                $this->warn('Pomijam pozycję '.($i + 1).': brak tytułu albo daty.');

                continue;
            }
            $pdf = filled($item['plik'] ?? null) ? $dir.'/'.$item['plik'] : null;
            if ($pdf && ! is_file($pdf)) {
                $this->warn("Brak pliku: {$pdf}");
                $pdf = null;
            }

            $this->line(sprintf('%s  %s%s', $date, $title, $pdf ? '' : '  (bez pliku)'));
            if ($this->option('dry-run')) {
                continue;
            }

            $material = EducationalMaterial::firstOrNew(['window_series' => $series, 'title' => $title]);
            $material->fill([
                'description' => trim((string) ($item['opis'] ?? '')) ?: $title,
                'target_group' => $group,
                'category' => 'edukacja',
                'type' => 'pdf',
                'order' => (int) ($item['nr'] ?? $i + 1),
                'visible_from' => $date,
                'is_published' => true,
            ])->save();

            if ($pdf && ($this->option('replace-files') || ! $material->getFirstMedia('file'))) {
                $material->addMedia($pdf)->preservingOriginal()->toMediaCollection('file', 'local');
                $material->refresh()->refreshPdfThumbnail();
            }
            $material->refresh()->syncFileDisk();
            $done++;
        }

        $this->info($this->option('dry-run') ? 'Podgląd zakończony, nic nie zapisano.' : "Zapisano okienek: {$done}. Wstawka na stronę: [okienka:{$series}]");

        return self::SUCCESS;
    }
}
