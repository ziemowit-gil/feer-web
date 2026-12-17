<?php

namespace App\Support;

/**
 * Rezerwacje spotkań (rezerwacje.feer.org.pl, osobna aplikacja) osadzone na stronie: [rezerwacje] albo
 * [rezerwacje: typ=spotkanie-w-biurze; tryb=przycisk; napis=Umów spotkanie; gospodarz=3].
 * Kreator wstawia skrypt embed.js aplikacji rezerwacji (ramka z dopasowaną wysokością albo przycisk z oknem);
 * bez JavaScriptu zostaje zwykły link. Domena strony musi być w EMBED_ALLOWED_ORIGINS aplikacji rezerwacji.
 */
final class BookingWidget
{
    public const DEFAULT_URL = 'https://rezerwacje.feer.org.pl/';

    public static function baseUrl(): string
    {
        $url = (string) (config('services.rezerwacje.url') ?: self::DEFAULT_URL);

        return rtrim($url, '/').'/';
    }

    /** Czy adres prowadzi do aplikacji rezerwacji (np. ustawiony jako link do spotkań na stronie kontaktu). */
    public static function isBookingUrl(?string $url): bool
    {
        return is_string($url) && $url !== '' && str_starts_with(rtrim($url, '/').'/', self::baseUrl());
    }

    /** Opcje z adresu rezerwacji, np. https://rezerwacje.feer.org.pl/?typ=spotkanie-w-biurze. */
    public static function fromUrl(string $url): array
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);

        return self::parse('typ='.($q['typ'] ?? '').'; gospodarz='.($q['gospodarz'] ?? ''));
    }

    /** @return array{typ: string, tryb: string, napis: string, gospodarz: int} */
    public static function parse(string $raw): array
    {
        $o = ['typ' => '', 'tryb' => 'ramka', 'napis' => '', 'gospodarz' => 0];
        foreach (preg_split('/;/', $raw) ?: [] as $part) {
            [$k, $v] = array_pad(array_map('trim', explode('=', $part, 2)), 2, '');
            $k = mb_strtolower($k);
            if ($k === 'typ' && preg_match('/^[a-z0-9-]{1,80}$/', $v)) {
                $o['typ'] = $v;
            } elseif ($k === 'tryb' && in_array($v, ['ramka', 'przycisk'], true)) {
                $o['tryb'] = $v;
            } elseif ($k === 'napis') {
                $o['napis'] = mb_substr(strip_tags(html_entity_decode($v, ENT_QUOTES)), 0, 60);
            } elseif ($k === 'gospodarz' && ctype_digit($v)) {
                $o['gospodarz'] = (int) $v;
            }
        }

        return $o;
    }

    /** Wstawka z opcji (do bloku edytora). */
    public static function shortcode(array $o): string
    {
        $parts = [];
        if (($o['typ'] ?? '') !== '') {
            $parts[] = 'typ='.$o['typ'];
        }
        if (($o['tryb'] ?? 'ramka') === 'przycisk') {
            $parts[] = 'tryb=przycisk';
            if (($o['napis'] ?? '') !== '') {
                $parts[] = 'napis='.str_replace([';', ']', '='], ' ', $o['napis']);
            }
        }
        if ((int) ($o['gospodarz'] ?? 0) > 0) {
            $parts[] = 'gospodarz='.(int) $o['gospodarz'];
        }

        return '[rezerwacje'.($parts ? ': '.implode('; ', $parts) : '').']';
    }

    /** @param  array{typ: string, tryb: string, napis: string, gospodarz: int}  $o */
    public static function render(array $o): string
    {
        $base = self::baseUrl();
        $query = array_filter(['typ' => $o['typ'], 'gospodarz' => $o['gospodarz'] ?: null]);
        $link = $base.($query ? '?'.http_build_query($query) : '');
        $label = $o['napis'] !== '' ? $o['napis'] : 'Umów spotkanie';
        $attrs = ' data-tryb="'.e($o['tryb']).'" data-tytul="Rezerwacja spotkania"';
        if ($o['typ'] !== '') {
            $attrs .= ' data-typ="'.e($o['typ']).'"';
        }
        if ($o['gospodarz'] > 0) {
            $attrs .= ' data-gospodarz="'.$o['gospodarz'].'"';
        }
        if ($o['tryb'] === 'przycisk') {
            $attrs .= ' data-napis="'.e($label).'"';
        }

        return '<div class="booking-widget my-6">'
            .'<script src="'.e($base.'embed.js').'"'.$attrs.' async></script>'
            .'<noscript><p><a href="'.e($link).'" class="font-semibold underline">'.e($label).' (strona rezerwacji)</a></p></noscript>'
            .'</div>';
    }
}
