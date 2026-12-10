<?php

namespace App\Support\Blocks\Types;

/** „Lista naborów” ([nabory]): nabory do projektów z filtrem aktualne / zakończone. */
class RecruitmentsBlock extends ListingBlock
{
    public function key(): string
    {
        return 'recruitmentlist';
    }

    public function title(): string
    {
        return 'Lista naborów';
    }

    public function icon(): string
    {
        return 'user-plus';
    }

    public function description(): string
    {
        return 'Nabory do projektów (strony typu „Rekrutacja do projektu”) z filtrem aktualne / zakończone. Aktualizuje się sama.';
    }

    public function keywords(): array
    {
        return ['nabory', 'rekrutacja', 'projekty', 'zgłoszenia'];
    }

    protected function defaultTitle(): string
    {
        return '';
    }

    protected function code(array $attrs): string
    {
        return '[nabory]';
    }
}
