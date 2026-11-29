<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

/** Język formularza darczyńcy: ?lang=, potem sesja, potem język aplikacji; tylko pl/en/uk. */
final class Locale
{
    /** Języki dostępne w serwisie: wszystkie albo tylko polski (Ustawienia modułu → „Tylko wersja polska”). */
    public static function enabled(): array
    {
        $all = (array) config('donations.locales', ['pl' => 'Polski']);

        return Settings::get('only_polish') ? ['pl' => $all['pl'] ?? 'Polski'] : $all;
    }

    public static function onlyPolish(): bool
    {
        return (bool) Settings::get('only_polish');
    }

    public static function current(): string
    {
        if (self::onlyPolish()) {
            return 'pl';
        }
        $supported = array_keys(config('donations.locales', ['pl' => 'Polski']));
        $candidates = [];
        if (app()->bound('request')) {
            $request = request();
            $candidates[] = $request->query('lang');
            if ($request->hasSession()) {
                $candidates[] = $request->session()->get('dn_locale');
            }
        }
        $candidates[] = app()->getLocale();
        foreach ($candidates as $c) {
            $c = $c === 'ua' ? 'uk' : $c;
            if (is_string($c) && in_array($c, $supported, true)) {
                return $c;
            }
        }

        return 'pl';
    }

    public static function remember(?string $locale): void
    {
        $locale = $locale === 'ua' ? 'uk' : $locale;
        if ($locale && array_key_exists($locale, config('donations.locales', [])) && request()->hasSession()) {
            request()->session()->put('dn_locale', $locale);
        }
    }
}
