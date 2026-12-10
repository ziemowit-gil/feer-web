<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Field;
use App\Support\ThemePalette;

/** „Przyciski CTA” z kreatora bloków jako blok w edytorze: kolorowe przyciski ze strzałką (widok partials/blocks/cta). */
class CtaButtonsBlock extends ModuleBlock
{
    public function key(): string
    {
        return 'ctabuttons';
    }

    public function title(): string
    {
        return 'Przyciski CTA';
    }

    public function icon(): string
    {
        return 'hand-pointer';
    }

    public function description(): string
    {
        return 'Kolorowe przyciski wezwania do działania (zapisz się, wesprzyj, pobierz) w kolorach marki.';
    }

    public function keywords(): array
    {
        return ['cta', 'przyciski', 'wezwanie', 'zapisz się', 'wesprzyj', 'button'];
    }

    public function fields(): array
    {
        $colors = self::paletteOptions();

        return [
            Field::text('name', 'Opis grupy dla czytnika ekranu', 120)->required()->default('Przydatne linki')
                ->help('Krótko, czego dotyczą przyciski, np. „Zapisy na szkolenie”. Czytnik odczyta to przed przyciskami.'),
            Field::select('align', 'Wyrównanie', ['left' => 'Do lewej', 'center' => 'Do środka', 'right' => 'Do prawej'], 'left'),
            Field::repeater('buttons', 'Przyciski', [
                Field::text('label', 'Napis', 80)->required(),
                Field::url('url', 'Adres')->required(),
                Field::select('color', 'Kolor', $colors, (string) array_key_first($colors)),
                Field::toggle('filled', 'Wypełniony kolorem (wyłączony = obwódka)', true),
                Field::toggle('new_tab', 'Otwórz w nowej karcie'),
            ], 'Przycisk', 1, 6),
        ];
    }

    protected function rules(array $attrs): array
    {
        return array_values(array_filter(array_map(
            fn ($b, $i) => $b['url'] === '' ? 'Przycisk '.($i + 1).': podaj poprawny adres (https://… albo /ścieżka).' : null,
            $attrs['buttons'], array_keys($attrs['buttons'])
        )));
    }

    public function render(array $attrs): string
    {
        if ($this->errors($attrs) !== []) {
            return '';
        }

        return $this->renderLikeBuilder('cta', $attrs['name'], [
            'align' => $attrs['align'],
            'buttons' => array_map(fn ($b) => $b + ['color' => ThemePalette::colors()[0]], $attrs['buttons']),
        ]);
    }

    public function summary(array $attrs): string
    {
        return implode(' · ', array_column($attrs['buttons'] ?? [], 'label'));
    }
}
