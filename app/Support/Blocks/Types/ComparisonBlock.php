<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\BlockType;
use App\Support\Blocks\Field;

/**
 * „Tabela porównawcza”: kolumny (warianty, pakiety, formy wsparcia) i wiersze z cechami. Komórka „tak” / „nie”
 * daje ikonę z tekstem dla czytnika ekranu, każda inna — zwykły tekst. Jedną kolumnę można wyróżnić.
 */
class ComparisonBlock extends BlockType
{
    public const MAX_COLUMNS = 5;

    private const YES = ['tak', 'yes', '✓', '✔', '+'];

    private const NO = ['nie', 'no', '✗', '✘', '-', '–', '—'];

    public function key(): string
    {
        return 'comparison';
    }

    public function title(): string
    {
        return 'Tabela porównawcza';
    }

    public function icon(): string
    {
        return 'table-list';
    }

    public function description(): string
    {
        return 'Porównanie wariantów (np. pakietów, form wsparcia) cecha po cesze — „tak” i „nie” zamieniają się w czytelne znaczniki.';
    }

    public function keywords(): array
    {
        return ['porównanie', 'tabela', 'cennik', 'pakiety', 'warianty', 'oferta', 'comparison'];
    }

    public function fields(): array
    {
        return [
            Field::text('title', 'Tytuł sekcji (opcjonalnie)', 200),
            Field::level('level', 'Poziom tytułu', 2),
            Field::text('caption', 'Opis tabeli dla czytnika ekranu', 300)->required()
                ->help('Jedno zdanie, co porównuje tabela, np. „Porównanie pakietów szkoleń”. Czytnik odczyta je przed tabelą.'),
            Field::repeater('columns', 'Kolumny', [
                Field::text('name', 'Nazwa', 80)->required(),
                Field::toggle('highlight', 'Wyróżnij kolumnę (np. polecany wariant)'),
            ], 'Kolumna', 2, self::MAX_COLUMNS),
            Field::repeater('rows', 'Wiersze', [
                Field::text('feature', 'Cecha', 160)->required(),
                Field::cells('cells', 'Wartości', 'columns', 200)
                    ->help('Wpisz „tak” albo „nie”, żeby pokazać znacznik, albo dowolny krótki tekst.'),
            ], 'Wiersz', 1, 40),
        ];
    }

    protected function afterNormalize(array $attrs): array
    {
        $n = count($attrs['columns']);
        $attrs['rows'] = array_map(function ($row) use ($n) {
            $row['cells'] = array_pad(array_slice($row['cells'], 0, $n), $n, '');

            return $row;
        }, $attrs['rows']);

        return $attrs;
    }

    protected function rules(array $attrs): array
    {
        $highlighted = count(array_filter($attrs['columns'], fn ($c) => $c['highlight']));

        return $highlighted > 1 ? ['wyróżnić można tylko jedną kolumnę.'] : [];
    }

    /** Rodzaj komórki: yes, no albo text. */
    public static function cellKind(string $value): string
    {
        $v = mb_strtolower(trim($value));

        return match (true) {
            in_array($v, self::YES, true) => 'yes',
            in_array($v, self::NO, true) => 'no',
            default => 'text',
        };
    }

    public function summary(array $attrs): string
    {
        return ($attrs['title'] ?? '') !== '' ? $attrs['title'] : implode(' · ', array_column($attrs['columns'] ?? [], 'name'));
    }
}
