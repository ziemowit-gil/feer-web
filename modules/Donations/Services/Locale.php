<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

/** Język formularza darczyńcy: ?lang=, potem sesja, potem język aplikacji; tylko pl/en/uk. */
final class Locale
{
    public static function current(): string
    {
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
