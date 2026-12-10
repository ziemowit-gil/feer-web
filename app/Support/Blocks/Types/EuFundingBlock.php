<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\BlockType;
use App\Support\Blocks\Field;

/**
 * „Logotypy UE”: oznaczenie projektu z Funduszy Europejskich — gotowe zestawienie znaków (Fundusze Europejskie, barwy RP,
 * „Dofinansowane przez Unię Europejską”, ewentualnie herb województwa) na białym tle, a pod nim dane projektu wymagane
 * na stronie beneficjenta: tytuł, beneficjent, program, cel, efekty, wartość i wkład Funduszy.
 * Zestawienie wgrywamy w całości (z serwisu programu), bez składania znaków z osobnych plików — tak każą zasady
 * komunikacji, więc blok nie pozwala zmieniać kolejności, kolorów ani odstępów.
 */
class EuFundingBlock extends BlockType
{
    public function key(): string
    {
        return 'eufunding';
    }

    public function title(): string
    {
        return 'Logotypy UE';
    }

    public function icon(): string
    {
        return 'flag';
    }

    public function description(): string
    {
        return 'Zestawienie znaków Funduszy Europejskich, RP i UE oraz dane projektu: cel, efekty, wartość i dofinansowanie.';
    }

    public function keywords(): array
    {
        return ['ue', 'unia europejska', 'fundusze europejskie', 'logotypy', 'dofinansowanie', 'projekt unijny', 'fers', 'feniks', 'kpo', 'oznakowanie'];
    }

    public function fields(): array
    {
        return [
            Field::image('logos', 'Zestawienie znaków (jeden plik)')->required()
                ->help('Gotowy pasek z serwisu programu (np. funduszeeuropejskie.gov.pl → Zestawienia znaków), wersja pełnokolorowa. Nie składaj go z osobnych logo.'),
            Field::text('alt', 'Tekst alternatywny zestawienia', 300)->required()
                ->default('Fundusze Europejskie, Rzeczpospolita Polska, Dofinansowane przez Unię Europejską')
                ->help('Wymień znaki w kolejności z paska, np. dodaj nazwę województwa, gdy jest jego herb.'),
            Field::text('project', 'Tytuł projektu (opcjonalnie)', 300),
            Field::text('beneficiary', 'Beneficjent (opcjonalnie)', 200),
            Field::text('program', 'Program (opcjonalnie)', 200)->placeholder('Np. Fundusze Europejskie dla Rozwoju Społecznego 2021–2027'),
            Field::textarea('goal', 'Cel projektu (opcjonalnie)', 1500),
            Field::textarea('effects', 'Planowane efekty (opcjonalnie)', 1500),
            Field::text('value', 'Wartość projektu (opcjonalnie)', 60)->placeholder('Np. 1 250 000,00 zł'),
            Field::text('contribution', 'Wkład Funduszy Europejskich (opcjonalnie)', 60)->placeholder('Np. 1 062 500,00 zł'),
            Field::url('link', 'Link do szczegółów (opcjonalnie)')->help('Np. strona programu albo wpis na mapadotacji.gov.pl.'),
        ];
    }

    public function summary(array $attrs): string
    {
        return ($attrs['project'] ?? '') !== '' ? $attrs['project'] : 'Zestawienie znaków UE';
    }
}
