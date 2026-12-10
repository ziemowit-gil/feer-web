<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Field;

/** „Cennik” z kreatora bloków jako blok w edytorze: tabela pozycja / opis / cena, opcjonalnie w kategoriach. */
class PricingBlock extends ModuleBlock
{
    public function key(): string
    {
        return 'pricelist';
    }

    public function title(): string
    {
        return 'Cennik';
    }

    public function icon(): string
    {
        return 'tags';
    }

    public function description(): string
    {
        return 'Tabela cen: pozycja, krótki opis i cena, z podziałem na kategorie.';
    }

    public function keywords(): array
    {
        return ['cennik', 'ceny', 'opłaty', 'pakiety', 'koszt', 'pricing'];
    }

    public function fields(): array
    {
        return [
            Field::text('title', 'Tytuł', 200)->required()->default('Cennik'),
            Field::repeater('rows', 'Pozycje', [
                Field::text('item', 'Pozycja', 200)->required(),
                Field::text('note', 'Opis (opcjonalnie)', 400),
                Field::text('price', 'Cena', 60)->required()->placeholder('Np. 150 zł'),
                Field::text('group', 'Kategoria (opcjonalnie)', 120)->help('Pozycje z tą samą kategorią trafią do wspólnej tabeli z nagłówkiem.'),
            ], 'Pozycja', 1, 80),
        ];
    }

    public function render(array $attrs): string
    {
        if ($this->errors($attrs) !== []) {
            return '';
        }

        return $this->renderLikeBuilder('pricing', $attrs['title'], $attrs);
    }

    public function summary(array $attrs): string
    {
        return $attrs['title'].' — '.count($attrs['rows'] ?? []).' poz.';
    }
}
