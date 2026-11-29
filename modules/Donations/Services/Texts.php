<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Donations\Models\Text;

/**
 * Wszystkie teksty widoczne dla darczyńcy: domyślne w plikach językowych modułu
 * (resources/lang/{pl,en,uk}/public.php), nadpisania z panelu w tabeli dn_texts.
 */
final class Texts
{
    private const CACHE = 'donations.texts';

    /** Grupy kluczy do ekranu edycji w panelu. */
    public static function groups(): array
    {
        $all = (array) trans('donations::public', [], 'pl');
        $groups = [];
        foreach ($all as $key => $value) {
            $groups[strstr($key, '.', true) ?: $key][] = $key;
        }

        return $groups;
    }

    public static function keys(): array
    {
        return array_keys((array) trans('donations::public', [], 'pl'));
    }

    public static function overrides(): array
    {
        return Cache::rememberForever(self::CACHE, function (): array {
            try {
                return Schema::hasTable('dn_texts') ? Text::query()->pluck('values', 'key')->map(fn ($v) => is_array($v) ? $v : json_decode((string) $v, true))->all() : [];
            } catch (\Throwable) {
                return [];
            }
        });
    }

    public static function default(string $key, string $locale): string
    {
        $line = trans('donations::public.' . $key, [], $locale);

        return is_string($line) && $line !== 'donations::public.' . $key ? $line : '';
    }

    /** Tekst z podstawieniem :zmiennych. */
    public static function get(string $key, array $replace = [], ?string $locale = null): string
    {
        $locale ??= Locale::current();
        $override = self::overrides()[$key] ?? [];
        $text = filled($override[$locale] ?? null) ? $override[$locale]
            : (self::default($key, $locale) ?: (filled($override['pl'] ?? null) ? $override['pl'] : self::default($key, 'pl')));
        foreach ($replace as $k => $v) {
            $text = str_replace(':' . $k, (string) $v, $text);
        }

        return $text ?: $key;
    }

    /** Odmiana przez liczbę ({0} …|{1} …|[2,4] …) na tekście z panelu albo domyślnym. */
    public static function choice(string $key, int $count, array $replace = [], ?string $locale = null): string
    {
        $locale ??= Locale::current();
        $line = self::get($key, [], $locale);
        $selected = (new \Illuminate\Translation\MessageSelector())->choose($line, $count, $locale);

        return str_replace(':count', (string) $count, self::replace($selected, $replace));
    }

    private static function replace(string $text, array $replace): string
    {
        foreach ($replace as $k => $v) {
            $text = str_replace(':' . $k, (string) $v, $text);
        }

        return $text;
    }

    public static function save(array $input): void
    {
        foreach (self::keys() as $key) {
            $values = [];
            $field = str_replace('.', '__', $key);
            foreach (array_keys(config('donations.locales')) as $locale) {
                if (! array_key_exists($locale, (array) data_get($input, $field, []))) {
                    // Język schowany (np. „Tylko wersja polska”) — zachowaj dotychczasowe nadpisanie.
                    if (filled(self::overrides()[$key][$locale] ?? null)) {
                        $values[$locale] = self::overrides()[$key][$locale];
                    }
                    continue;
                }
                $v = trim((string) data_get($input, $field . '.' . $locale, ''));
                if ($v !== '' && $v !== self::default($key, $locale)) {
                    $values[$locale] = $v;
                }
            }
            $values ? Text::query()->updateOrCreate(['key' => $key], ['values' => $values]) : Text::query()->where('key', $key)->delete();
        }
        Cache::forget(self::CACHE);
    }

    /** Zapis jednego tekstu w jednym języku (edytor maili). Pusty albo równy domyślnemu = powrót do domyślnego. */
    public static function saveOne(string $key, string $locale, ?string $value): void
    {
        $values = (array) (self::overrides()[$key] ?? []);
        $value = trim((string) $value);
        if ($value === '' || $value === self::default($key, $locale)) {
            unset($values[$locale]);
        } else {
            $values[$locale] = $value;
        }
        $values ? Text::query()->updateOrCreate(['key' => $key], ['values' => $values]) : Text::query()->where('key', $key)->delete();
        Cache::forget(self::CACHE);
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE);
    }
}
