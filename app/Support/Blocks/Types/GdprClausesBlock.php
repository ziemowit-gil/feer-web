<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Field;

/** „Klauzule RODO” ([klauzule-rodo], [klauzule-rodo:en]): klauzule informacyjne zaimportowane z SZO. */
class GdprClausesBlock extends ListingBlock
{
    public function key(): string
    {
        return 'gdprlist';
    }

    public function title(): string
    {
        return 'Klauzule RODO';
    }

    public function icon(): string
    {
        return 'user-shield';
    }

    public function description(): string
    {
        return 'Klauzule informacyjne RODO z SZO, po polsku albo po angielsku. Aktualizują się same.';
    }

    public function keywords(): array
    {
        return ['rodo', 'klauzule', 'gdpr', 'dane osobowe', 'prywatność'];
    }

    protected function extraFields(): array
    {
        return [Field::select('lang', 'Wersja językowa', ['pl' => 'Polska', 'en' => 'Angielska'], 'pl')];
    }

    protected function defaultTitle(): string
    {
        return '';
    }

    protected function code(array $attrs): string
    {
        return $attrs['lang'] === 'en' ? '[klauzule-rodo:en]' : '[klauzule-rodo]';
    }
}
