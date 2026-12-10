<?php

namespace App\Support\Blocks\Types;

use App\Models\ContentBlock;
use App\Support\Blocks\Field;

/** „Ramka informacyjna” z kreatora bloków jako blok w edytorze: ikona, tytuł i tekst w wariancie koloru (partials/blocks/callout). */
class InfoBoxBlock extends ModuleBlock
{
    private const ICONS = ['exclamation' => 'Wykrzyknik', 'info' => 'Informacja', 'warning' => 'Ostrzeżenie', 'check' => 'Ptaszek', 'coins' => 'Monety'];

    public function key(): string
    {
        return 'infobox';
    }

    public function title(): string
    {
        return 'Ramka informacyjna';
    }

    public function icon(): string
    {
        return 'circle-info';
    }

    public function category(): string
    {
        return 'design';
    }

    public function description(): string
    {
        return 'Wyróżniona informacja z ikoną i tytułem — ważny termin, uwaga, ostrzeżenie albo potwierdzenie.';
    }

    public function keywords(): array
    {
        return ['ramka', 'informacja', 'ważne', 'uwaga', 'notatka', 'ostrzeżenie', 'box', 'callout'];
    }

    public function fields(): array
    {
        return [
            Field::text('title', 'Tytuł (opcjonalnie)', 200),
            Field::textarea('text', 'Treść', 2000)->required(),
            Field::select('variant', 'Kolor', ContentBlock::CALLOUT_VARIANTS, 'blue'),
            Field::select('icon', 'Ikona', array_intersect_key(self::ICONS, ContentBlock::CALLOUT_ICONS), 'exclamation'),
            Field::toggle('negative', 'Pełny kolor tła (negatyw)')
                ->help('Mocniej wyróżnia, używaj oszczędnie — np. dla jednej najważniejszej informacji na stronie.'),
        ];
    }

    public function render(array $attrs): string
    {
        if ($this->errors($attrs) !== []) {
            return '';
        }

        return $this->renderLikeBuilder('callout', $attrs['title'] !== '' ? $attrs['title'] : 'Ramka informacyjna', $attrs);
    }

    public function summary(array $attrs): string
    {
        return ($attrs['title'] ?? '') !== '' ? $attrs['title'] : mb_strimwidth((string) ($attrs['text'] ?? ''), 0, 80, '…');
    }
}
