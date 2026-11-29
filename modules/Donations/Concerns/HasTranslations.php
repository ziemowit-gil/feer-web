<?php

declare(strict_types=1);

namespace Modules\Donations\Concerns;

use Modules\Donations\Services\Locale;

/**
 * Pola JSON {"pl": "...", "en": "...", "uk": "..."}. `tr('title')` zwraca wersję w języku
 * bieżącym, a gdy jej brak — polską (język podstawowy organizacji).
 */
trait HasTranslations
{
    public function tr(string $field, ?string $locale = null): string
    {
        $values = $this->getAttribute($field);
        if (! is_array($values)) {
            return (string) $values;
        }
        $locale ??= Locale::current();

        return (string) (filled($values[$locale] ?? null) ? $values[$locale] : ($values['pl'] ?? reset($values) ?: ''));
    }

    /** Normalizuje dane z formularza do mapy języków (puste wartości pomijane). */
    public static function translationInput(mixed $input): array
    {
        if (! is_array($input)) {
            return filled($input) ? ['pl' => (string) $input] : [];
        }
        $out = [];
        foreach (array_keys(config('donations.locales', ['pl' => 'Polski'])) as $locale) {
            $value = trim((string) ($input[$locale] ?? ''));
            if ($value !== '') {
                $out[$locale] = $value;
            }
        }

        return $out;
    }
}
