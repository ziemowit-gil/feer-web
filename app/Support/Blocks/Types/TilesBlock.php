<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Field;

/**
 * „Nowy zestaw kafelków” bez kreatora: kafelki wpisane wprost w edytorze (napis, adres, ikona, kolor, opis),
 * na stronie ta sama siatka co zestawy z kreatora (partials/_tiles-grid).
 */
class TilesBlock extends ModuleBlock
{
    public function key(): string
    {
        return 'tilesinline';
    }

    public function title(): string
    {
        return 'Kafelki';
    }

    public function icon(): string
    {
        return 'table-cells-large';
    }

    public function description(): string
    {
        return 'Kolorowe kafelki z ikonami prowadzące do stron — wpisujesz je od razu tutaj, bez kreatora.';
    }

    public function keywords(): array
    {
        return ['kafelki', 'kafle', 'na skróty', 'zestaw', 'nowy zestaw', 'tiles'];
    }

    public function fields(): array
    {
        return [
            Field::text('label', 'Opis siatki dla czytnika ekranu', 120)->required()->default('Na skróty'),
            Field::repeater('tiles', 'Kafelki', [
                Field::text('label', 'Napis', 80)->required(),
                Field::url('url', 'Adres')->required(),
                Field::text('icon', 'Ikona (opcjonalnie)', 60)->placeholder('Np. fa-solid fa-calendar')
                    ->help('Nazwa ikony Font Awesome; bez ikony kafelek ma sam napis.'),
                Field::select('color', 'Kolor', ['' => 'Automatycznie (kolory marki po kolei)'] + self::paletteOptions(), ''),
                Field::text('description', 'Opis (opcjonalnie)', 200),
            ], 'Kafelek', 1, 24),
        ];
    }

    protected function afterNormalize(array $attrs): array
    {
        foreach ($attrs['tiles'] as &$tile) {
            $tile['icon'] = preg_match('/^(fa-(solid|regular|brands)\s+)?fa-[a-z0-9-]+$/', $tile['icon']) ? $tile['icon'] : '';
            if ($tile['icon'] !== '' && ! str_contains($tile['icon'], ' ')) {
                $tile['icon'] = 'fa-solid '.$tile['icon'];
            }
        }

        return $attrs;
    }

    public function render(array $attrs): string
    {
        if ($this->errors($attrs) !== []) {
            return '';
        }

        $tiles = collect($attrs['tiles'])->map(fn ($t) => array_filter($t, fn ($v) => $v !== ''));

        return trim(view('partials._tiles-grid', ['tiles' => $tiles, 'label' => $attrs['label']])->render());
    }

    public function summary(array $attrs): string
    {
        return implode(' · ', array_column($attrs['tiles'] ?? [], 'label'));
    }
}
