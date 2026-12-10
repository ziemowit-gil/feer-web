<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\Field;

/** Lista z modułu (nabory, zapytania ofertowe, klauzule RODO) z nagłówkiem i wstępem; lista składa się przy wyświetlaniu. */
abstract class ListingBlock extends ModuleBlock
{
    abstract protected function code(array $attrs): string;

    abstract protected function defaultTitle(): string;

    /** @return array<int, Field> pola własne typu (przed nagłówkiem) */
    protected function extraFields(): array
    {
        return [];
    }

    public function fields(): array
    {
        return [
            ...$this->extraFields(),
            Field::text('title', 'Nagłówek nad listą (opcjonalnie)', 200)->default($this->defaultTitle()),
            Field::level('level', 'Poziom nagłówka', 2),
            Field::textarea('intro', 'Wstęp (opcjonalnie)', 600),
        ];
    }

    public function render(array $attrs): string
    {
        return $this->errors($attrs) !== [] ? '' : $this->shortcodeWithIntro($attrs, $this->code($attrs));
    }

    public function summary(array $attrs): string
    {
        return ($attrs['title'] ?? '') !== '' ? $attrs['title'] : $this->title();
    }
}
