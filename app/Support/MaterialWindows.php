<?php

namespace App\Support;

use App\Models\EducationalMaterial;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

/**
 * Okienka materiałów (np. kalendarz adwentowy): shortcode [okienka:seria] wstawia listę materiałów
 * z danej serii (pole „Seria okienek”) ułożoną po dacie odsłonięcia. Okienko przed swoim dniem
 * (Europe/Warsaw) pokazuje tylko datę: tytuł, opis i link do pliku serwer dokłada dopiero od tego dnia.
 */
class MaterialWindows
{
    public const SERIES_PATTERN = '[a-z0-9][a-z0-9-]{0,59}';

    public static function render(string $series): string
    {
        $series = Str::lower(trim($series));
        if (! preg_match('/^'.self::SERIES_PATTERN.'$/', $series) || ! EducationalMaterial::hasRevealColumns()) {
            return '';
        }

        $materials = EducationalMaterial::where('is_published', true)
            ->where('window_series', $series)
            ->whereNotNull('visible_from')
            ->orderBy('visible_from')->orderBy('order')->orderBy('id')
            ->get();

        if ($materials->isEmpty()) {
            return '';
        }

        $today = EducationalMaterial::revealToday();
        $prefix = static::commonTitlePrefix($materials->pluck('title')->all());

        $windows = $materials->map(fn (EducationalMaterial $m) => [
            'id' => $m->id,
            'date' => $m->visible_from,
            'open' => $m->isRevealed(),
            'today' => $m->visible_from->toDateString() === $today,
            'title' => $prefix !== '' ? Str::after($m->title, $prefix) : $m->title,
            'description' => $m->description,
            'url' => $m->isRevealed() ? $m->fileUrl : null,
        ]);

        return View::make('educational-materials.windows', [
            'series' => $series,
            'windows' => $windows,
            'openCount' => $windows->where('open', true)->count(),
        ])->render();
    }

    /** Wspólny początek tytułów zakończony dwukropkiem (np. „Kalendarz adwentowy: ”), żeby nie powtarzać go w każdym okienku. */
    public static function commonTitlePrefix(array $titles): string
    {
        if (count($titles) < 2 || ! str_contains($titles[0], ': ')) {
            return '';
        }
        $prefix = Str::before($titles[0], ': ').': ';
        foreach ($titles as $title) {
            if (! str_starts_with($title, $prefix) || $title === $prefix) {
                return '';
            }
        }

        return $prefix;
    }
}
