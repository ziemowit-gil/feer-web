<?php

namespace App\Support\Blocks;

use App\Support\BlockRenderer;

/**
 * Pole w schemacie bloku strukturalnego (jak pole w Matrix / StreamField). Każde pole wie, jak oczyścić
 * wartość z przeglądarki (normalize), co jest błędem (validate) i jak opisać się formularzowi w edytorze
 * (toArray). Żadne pole nie przepuszcza dowolnego HTML-a: tekst jest bez znaczników, a `inline` przechodzi
 * przez białą listę znaczników inline z BlockRenderer::inline() (pogrubienie, kursywa, link).
 */
final class Field
{
    public const TYPES = ['text', 'textarea', 'inline', 'url', 'image', 'date', 'select', 'toggle', 'number', 'repeater', 'cells'];

    public bool $required = false;

    public int $max = 200;

    public ?string $help = null;

    public ?string $placeholder = null;

    /** @var array<string, string> wartość => etykieta (select) */
    public array $options = [];

    public mixed $default = null;

    /** @var array<int, Field> pola elementu (repeater) */
    public array $fields = [];

    public int $minItems = 0;

    public int $maxItems = 20;

    public int $min = 0;

    /** Nazwa elementu w formularzu (repeater), np. „Kolumna”. */
    public string $itemLabel = 'Element';

    /** Repeater, którego elementy dają nagłówki komórek (cells), np. kolumny tabeli porównawczej. */
    public ?string $columnsFrom = null;

    private function __construct(public readonly string $type, public readonly string $key, public readonly string $label)
    {
    }

    public static function text(string $key, string $label, int $max = 200): self
    {
        return (new self('text', $key, $label))->max($max)->default('');
    }

    /** Kilka akapitów zwykłego tekstu (pusty wiersz = nowy akapit), bez znaczników. */
    public static function textarea(string $key, string $label, int $max = 2000): self
    {
        return (new self('textarea', $key, $label))->max($max)->default('');
    }

    /** Jeden wiersz z ograniczonym formatowaniem (pogrubienie, kursywa, link). */
    public static function inline(string $key, string $label, int $max = 1000): self
    {
        return (new self('inline', $key, $label))->max($max)->default('');
    }

    public static function url(string $key, string $label): self
    {
        return (new self('url', $key, $label))->max(2000)->default('');
    }

    public static function image(string $key, string $label): self
    {
        return (new self('image', $key, $label))->max(2000)->default('');
    }

    /** Data RRRR-MM-DD (kalendarz przeglądarki); niepoprawna data daje pusty ciąg. */
    public static function date(string $key, string $label): self
    {
        return (new self('date', $key, $label))->max(10)->default('');
    }

    /** @param  array<string, string>  $options */
    public static function select(string $key, string $label, array $options, string $default): self
    {
        $f = (new self('select', $key, $label))->default($default);
        $f->options = $options;

        return $f;
    }

    public static function toggle(string $key, string $label, bool $default = false): self
    {
        return (new self('toggle', $key, $label))->default($default);
    }

    public static function number(string $key, string $label, int $min, int $max, int $default): self
    {
        $f = (new self('number', $key, $label))->max($max)->default($default);
        $f->min = $min;

        return $f;
    }

    /** Poziom nagłówka H2–H4 (jak w pozostałych blokach typowanych). */
    public static function level(string $key = 'level', string $label = 'Poziom nagłówka', int $default = 2): self
    {
        return self::select($key, $label, ['2' => 'H2', '3' => 'H3', '4' => 'H4'], (string) $default);
    }

    /** @param  array<int, Field>  $fields */
    public static function repeater(string $key, string $label, array $fields, string $itemLabel, int $minItems = 0, int $maxItems = 20): self
    {
        $f = (new self('repeater', $key, $label))->default([]);
        $f->fields = $fields;
        $f->itemLabel = $itemLabel;
        $f->minItems = $minItems;
        $f->maxItems = $maxItems;

        return $f;
    }

    /** Wartości wiersza dla każdego elementu repeatera $columnsFrom (np. komórki wiersza tabeli porównawczej). */
    public static function cells(string $key, string $label, string $columnsFrom, int $max = 200): self
    {
        $f = (new self('cells', $key, $label))->max($max)->default([]);
        $f->columnsFrom = $columnsFrom;

        return $f;
    }

    public function required(bool $required = true): self
    {
        $this->required = $required;

        return $this;
    }

    public function max(int $max): self
    {
        $this->max = $max;

        return $this;
    }

    public function help(string $help): self
    {
        $this->help = $help;

        return $this;
    }

    public function placeholder(string $placeholder): self
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    public function default(mixed $default): self
    {
        $this->default = $default;

        return $this;
    }

    /** Oczyszczona wartość pola — zawsze właściwego typu, bez znaczników spoza białej listy. */
    public function normalize(mixed $value): mixed
    {
        $str = is_scalar($value) ? (string) $value : '';

        return match ($this->type) {
            'text' => self::line($str, $this->max),
            'textarea' => self::multiline($str, $this->max),
            'inline' => trim(BlockRenderer::inline(mb_substr($str, 0, $this->max * 2))),
            'url', 'image' => BlockRenderer::url(mb_substr(trim($str), 0, $this->max)),
            'date' => self::isoDate($str),
            'select' => array_key_exists($str, $this->options) && $value !== null ? $str : (string) $this->default,
            'toggle' => is_bool($value) ? $value : (is_scalar($value) ? in_array(strtolower($str), ['1', 'true', 'on', 'tak'], true) : (bool) $this->default),
            'number' => is_numeric($value) ? max($this->min, min($this->max, (int) $value)) : (int) $this->default,
            'repeater' => $this->normalizeItems($value),
            'cells' => array_values(array_map(fn ($c) => self::line(is_scalar($c) ? (string) $c : '', $this->max), array_slice(is_array($value) ? array_values($value) : [], 0, 20))),
            default => null,
        };
    }

    /**
     * Błędy oczyszczonej wartości (komunikaty dla redakcji).
     *
     * @return array<int, string>
     */
    public function validate(mixed $value, string $prefix = ''): array
    {
        $errors = [];
        if ($this->required && self::isEmpty($value)) {
            $errors[] = $prefix.'uzupełnij pole „'.$this->label.'”.';
        }
        if ($this->type === 'inline' && mb_strlen(strip_tags((string) $value)) > $this->max) {
            $errors[] = $prefix.'pole „'.$this->label.'” może mieć najwyżej '.$this->max.' znaków.';
        }
        if ($this->type === 'repeater') {
            if (count($value) < $this->minItems) {
                $errors[] = $prefix.'dodaj co najmniej '.$this->minItems.' '.mb_strtolower($this->label).' (jest '.count($value).').';
            }
            foreach ($value as $i => $item) {
                foreach ($this->fields as $sub) {
                    array_push($errors, ...$sub->validate($item[$sub->key] ?? null, $prefix.$this->itemLabel.' '.($i + 1).': '));
                }
            }
        }

        return $errors;
    }

    /** Opis pola dla formularza edytora (JSON). @return array<string, mixed> */
    public function toArray(): array
    {
        return array_filter([
            'type' => $this->type,
            'key' => $this->key,
            'label' => $this->label,
            'required' => $this->required ?: null,
            'max' => in_array($this->type, ['select', 'toggle', 'repeater'], true) ? null : $this->max,
            'min' => $this->type === 'number' ? $this->min : null,
            'help' => $this->help,
            'placeholder' => $this->placeholder,
            'options' => $this->options ? array_map(fn ($v, $l) => [(string) $v, $l], array_keys($this->options), $this->options) : null,
            'fields' => $this->fields ? array_map(fn (Field $f) => $f->toArray(), $this->fields) : null,
            'itemLabel' => $this->type === 'repeater' ? $this->itemLabel : null,
            'minItems' => $this->type === 'repeater' ? $this->minItems : null,
            'maxItems' => $this->type === 'repeater' ? $this->maxItems : null,
            'columnsFrom' => $this->columnsFrom,
        ], fn ($v) => $v !== null);
    }

    /** Wartość nowego elementu (repeater) albo pola. */
    public function initial(): mixed
    {
        return $this->type === 'repeater' ? [] : $this->default;
    }

    /** @return array<string, mixed> pusty element repeatera */
    public function blankItem(): array
    {
        return collect($this->fields)->mapWithKeys(fn (Field $f) => [$f->key => $f->initial()])->all();
    }

    public static function isEmpty(mixed $value): bool
    {
        return match (true) {
            is_array($value) => $value === [],
            is_string($value) => trim(strip_tags($value)) === '',
            default => $value === null,
        };
    }

    /** @return array<int, array<string, mixed>> */
    private function normalizeItems(mixed $value): array
    {
        $items = array_slice(array_values(array_filter(is_array($value) ? $value : [], 'is_array')), 0, $this->maxItems);
        $out = [];
        foreach ($items as $item) {
            $clean = [];
            foreach ($this->fields as $f) {
                $clean[$f->key] = $f->normalize($item[$f->key] ?? $f->default);
            }
            // Element bez żadnej treści (świeżo dodany i niewypełniony) znika bez błędu.
            $content = array_filter($this->fields, fn (Field $f) => in_array($f->type, ['text', 'textarea', 'inline', 'url', 'image', 'cells'], true));
            $blank = fn (Field $f) => is_array($clean[$f->key])
                ? array_filter($clean[$f->key], fn ($c) => $c !== '') === []
                : self::isEmpty($clean[$f->key]);
            if ($content !== [] && collect($content)->every($blank)) {
                continue;
            }
            $out[] = $clean;
        }

        return $out;
    }

    private static function isoDate(string $value): string
    {
        $value = trim($value);
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return '';
        }

        return $value;
    }

    private static function line(string $value, int $max): string
    {
        return mb_substr(trim((string) preg_replace('/\s+/u', ' ', strip_tags($value))), 0, $max);
    }

    /** Tekst wielowierszowy: bez znaczników, końce wierszy \n, najwyżej jeden pusty wiersz pod rząd. */
    private static function multiline(string $value, int $max): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", strip_tags($value));
        $text = preg_replace('/[ \t\x{00A0}]+/u', ' ', $text) ?? '';
        $text = preg_replace('/ *\n */', "\n", $text) ?? '';
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? '';

        return mb_substr(trim($text), 0, $max);
    }
}
