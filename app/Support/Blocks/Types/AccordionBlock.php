<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Field;

/** „Akordeon” z kreatora bloków jako blok w edytorze: sekcje <details> (widok partials/blocks/accordion). */
class AccordionBlock extends ModuleBlock
{
    public function key(): string
    {
        return 'accordionbox';
    }

    public function title(): string
    {
        return 'Akordeon';
    }

    public function icon(): string
    {
        return 'bars-staggered';
    }

    public function description(): string
    {
        return 'Sekcje rozwijane po kliknięciu, np. szczegóły oferty, warunki udziału, regulamin w punktach.';
    }

    public function keywords(): array
    {
        return ['akordeon', 'rozwijane', 'sekcje', 'szczegóły', 'accordion'];
    }

    public function fields(): array
    {
        return [
            Field::text('title', 'Tytuł nad sekcjami (opcjonalnie)', 200),
            Field::toggle('first_open', 'Pierwsza sekcja rozwinięta'),
            Field::toggle('exclusive', 'Otwarta tylko jedna sekcja naraz'),
            Field::repeater('items', 'Sekcje', [
                Field::text('q', 'Tytuł sekcji', 200)->required(),
                Field::textarea('a', 'Treść', 4000)->required(),
            ], 'Sekcja', 1, 40),
        ];
    }

    public function render(array $attrs): string
    {
        if ($this->errors($attrs) !== []) {
            return '';
        }

        return $this->renderLikeBuilder('accordion', $attrs['title'] !== '' ? $attrs['title'] : 'Akordeon', $attrs);
    }

    public function summary(array $attrs): string
    {
        return ($attrs['title'] ?? '') !== '' ? $attrs['title'] : implode(' · ', array_column($attrs['items'] ?? [], 'q'));
    }
}
