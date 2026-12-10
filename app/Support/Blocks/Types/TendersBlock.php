<?php

namespace App\Support\Blocks\Types;

/** „Zapytania ofertowe” ([zapytania-ofertowe]): lista zapytań z filtrem aktualne / zakończone. */
class TendersBlock extends ListingBlock
{
    public function key(): string
    {
        return 'tenderlist';
    }

    public function title(): string
    {
        return 'Zapytania ofertowe';
    }

    public function icon(): string
    {
        return 'file-signature';
    }

    public function description(): string
    {
        return 'Lista zapytań ofertowych z filtrem aktualne / zakończone. Aktualizuje się sama.';
    }

    public function keywords(): array
    {
        return ['zapytania', 'oferty', 'przetargi', 'zamówienia', 'rozeznanie'];
    }

    protected function defaultTitle(): string
    {
        return '';
    }

    protected function code(array $attrs): string
    {
        return '[zapytania-ofertowe]';
    }
}
