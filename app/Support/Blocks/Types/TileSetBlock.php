<?php

namespace App\Support\Blocks\Types;

use App\Models\TileSet;
use App\Support\Blocks\Field;

/** „Zestaw kafelków” z kreatora: wybór z listy zamiast [kafelki-zestaw:ID]; kafelki składają się przy wyświetlaniu. */
class TileSetBlock extends ModuleBlock
{
    private static ?array $options = null;

    public function key(): string
    {
        return 'tilesetpick';
    }

    public function title(): string
    {
        return 'Zestaw kafelków';
    }

    public function icon(): string
    {
        return 'border-all';
    }

    public function description(): string
    {
        return 'Gotowy zestaw kafelków z kreatora — ten sam na wielu stronach; zmiana zestawu działa wszędzie.';
    }

    public function keywords(): array
    {
        return ['kafelki', 'kafle', 'zestaw', 'na skróty'];
    }

    /** @return array<string, string> */
    public static function sets(): array
    {
        if (self::$options === null) {
            try {
                self::$options = TileSet::forCurrentSite()->orderBy('name')->pluck('name', 'id')->mapWithKeys(fn ($n, $id) => [(string) $id => $n])->all();
            } catch (\Throwable) {
                self::$options = [];
            }
        }

        return self::$options;
    }

    public static function flushOptions(): void
    {
        self::$options = null;
    }

    public function fields(): array
    {
        return [
            Field::select('set', 'Zestaw', ['' => '— wybierz —'] + self::sets(), '')->required()
                ->help('Nowe kafelki tylko na tę stronę? Użyj bloku „Kafelki”.'),
            Field::text('title', 'Nagłówek nad kafelkami (opcjonalnie)', 200),
            Field::level('level', 'Poziom nagłówka', 2),
        ];
    }

    public function render(array $attrs): string
    {
        return $this->errors($attrs) !== [] ? '' : $this->shortcodeWithIntro($attrs, '[kafelki-zestaw:'.$attrs['set'].']');
    }

    public function summary(array $attrs): string
    {
        return self::sets()[$attrs['set'] ?? ''] ?? 'Nie wybrano zestawu';
    }
}
