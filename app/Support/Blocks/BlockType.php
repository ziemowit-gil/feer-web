<?php

namespace App\Support\Blocks;

/**
 * Typ bloku strukturalnego (Matrix w Craft CMS, StreamField w Wagtail): stały schemat pól, walidacja na serwerze
 * i własny widok Blade. Redakcja wypełnia pola, a wygląd (klasy, kolory marki, struktura nagłówków) wynika z widoku,
 * więc treść nie zepsuje strony. Nowy typ = klasa w Types/ zarejestrowana w BlockTypeRegistry + widok blocks/<key>.
 */
abstract class BlockType
{
    abstract public function key(): string;

    abstract public function title(): string;

    /** @return array<int, Field> */
    abstract public function fields(): array;

    /** Ikona Font Awesome bez prefiksu „fa-”. */
    public function icon(): string
    {
        return 'cube';
    }

    public function category(): string
    {
        return 'design';
    }

    public function description(): string
    {
        return '';
    }

    /** @return array<int, string> */
    public function keywords(): array
    {
        return [];
    }

    public function view(): string
    {
        return 'blocks.'.$this->key();
    }

    /** @return array<string, mixed> */
    public function normalize(array $raw): array
    {
        $out = [];
        foreach ($this->fields() as $field) {
            $out[$field->key] = $field->normalize(array_key_exists($field->key, $raw) ? $raw[$field->key] : $field->default);
        }

        return $this->afterNormalize($out);
    }

    /** Zależności między polami (np. liczba komórek = liczba kolumn). */
    protected function afterNormalize(array $attrs): array
    {
        return $attrs;
    }

    /**
     * Błędy oczyszczonych atrybutów.
     *
     * @return array<int, string>
     */
    public function errors(array $attrs): array
    {
        $errors = [];
        foreach ($this->fields() as $field) {
            array_push($errors, ...$field->validate($attrs[$field->key] ?? null));
        }
        array_push($errors, ...$this->rules($attrs));

        return array_map(fn ($e) => $this->title().': '.$e, $errors);
    }

    /** Dodatkowe reguły typu (bez prefiksu tytułu). @return array<int, string> */
    protected function rules(array $attrs): array
    {
        return [];
    }

    /** HTML bloku; blok z błędami nie trafia na stronę (pusty ciąg). */
    public function render(array $attrs): string
    {
        if ($this->errors($attrs) !== []) {
            return '';
        }

        return trim(view($this->view(), ['a' => $attrs, 'block' => $this])->render());
    }

    /** @return array<string, mixed> atrybuty nowego bloku */
    public function defaults(): array
    {
        return collect($this->fields())->mapWithKeys(fn (Field $f) => [$f->key => $f->initial()])->all();
    }

    /** Krótki opis treści do listy bloków (karta strony). */
    public function summary(array $attrs): string
    {
        foreach ($this->fields() as $f) {
            if (in_array($f->type, ['text', 'textarea', 'inline'], true) && ! Field::isEmpty($attrs[$f->key] ?? '')) {
                return strip_tags((string) $attrs[$f->key]);
            }
        }

        return '';
    }

    /** @return array<string, mixed> definicja dla edytora (BLOCKS w block-editor.js) */
    public function toEditor(): array
    {
        return [
            'title' => $this->title(),
            'icon' => $this->icon(),
            'cat' => $this->category(),
            'desc' => $this->description(),
            'keywords' => $this->keywords(),
            'defaults' => $this->defaults(),
            'blank' => collect($this->fields())->filter(fn (Field $f) => $f->type === 'repeater')
                ->mapWithKeys(fn (Field $f) => [$f->key => $f->blankItem()])->all() ?: (object) [],
            'fields' => array_map(fn (Field $f) => $f->toArray(), $this->fields()),
        ];
    }
}
