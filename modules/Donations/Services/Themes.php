<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

use Illuminate\Support\Facades\Schema;
use Modules\Donations\Models\Campaign;

/**
 * Motywy wyglądu stron modułu (strona zbiórki, formularz, podziękowanie, samoobsługa, symulator).
 * Motyw to zestaw zmiennych CSS `--dn-*` nakładanych na style formularza — bez builda.
 * Każdy motyw ma kontrast tekstu i przycisków ≥ 4,5:1 (WCAG 2.2 AA); własny kolor jest sprawdzany przy zapisie.
 *
 * Kolejność: motyw kampanii → motyw z ustawień modułu → „auto” (według szablonu witryny: feer, kreatywni, inne → neutralny).
 */
final class Themes
{
    public const THEMES = [
        'feer' => [
            'label' => 'FEER', 'desc' => 'Niebieski FEER, grafitowy tekst, Montserrat w nagłówkach — jak szablon FEER.',
            'vars' => ['ink' => '#1D1D1A', 'muted' => '#4B5563', 'brand' => '#1752BF', 'brand-hover' => '#0F3D91', 'light' => '#EAF1FF',
                'line' => '#6B7280', 'card' => '#FFFFFF', 'page' => 'transparent', 'radius' => '.5rem',
                'font' => 'inherit', 'heading' => 'Montserrat, "Segoe UI", Arial, sans-serif', 'accent' => '#EA8F00'],
        ],
        'kreatywni' => [
            'label' => 'Kreatywni na co dzień', 'desc' => 'Zieleń i mięta, zaokrąglone kafelki, Montserrat — jak szablon Kreatywnych.',
            'vars' => ['ink' => '#222222', 'muted' => '#4A5A44', 'brand' => '#007A38', 'brand-hover' => '#1B4A07', 'light' => '#EDF5ED',
                'line' => '#5E7357', 'card' => '#FFFFFF', 'page' => 'transparent', 'radius' => '1rem',
                'font' => 'Montserrat, Arial, sans-serif', 'heading' => 'Montserrat, Arial, sans-serif', 'accent' => '#A2C523'],
        ],
        'pietrus' => [
            'label' => 'Piętrus', 'desc' => 'Ceglasty pomarańcz, kremowe tła, Roboto Slab w nagłówkach — jak szablon „pietrus”.',
            'vars' => ['ink' => '#1F1B18', 'muted' => '#574D46', 'brand' => '#B83A07', 'brand-hover' => '#8F2C04', 'light' => '#FFF6EF',
                'line' => '#8A7D73', 'card' => '#FFFFFF', 'page' => 'transparent', 'radius' => '1rem',
                'font' => '"Nunito Sans", Arial, sans-serif', 'heading' => '"Roboto Slab", Georgia, serif', 'accent' => '#EB5310'],
        ],
        'neutral' => [
            'label' => 'Neutralny', 'desc' => 'Spokojny granat i szarości — pasuje do każdego szablonu.',
            'vars' => ['ink' => '#1F2933', 'muted' => '#4B5563', 'brand' => '#334E68', 'brand-hover' => '#243B53', 'light' => '#EEF2F6',
                'line' => '#6B7280', 'card' => '#FFFFFF', 'page' => 'transparent', 'radius' => '.375rem',
                'font' => 'inherit', 'heading' => 'inherit', 'accent' => '#627D98'],
        ],
        'warm' => [
            'label' => 'Ciepły', 'desc' => 'Ceglany pomarańcz na kremowym tle — dla zbiórek świątecznych i cegiełek.',
            'vars' => ['ink' => '#2B1D14', 'muted' => '#5C4636', 'brand' => '#9A3412', 'brand-hover' => '#7C2D12', 'light' => '#FFF1E6',
                'line' => '#8A6A55', 'card' => '#FFFCF8', 'page' => 'transparent', 'radius' => '.75rem',
                'font' => 'inherit', 'heading' => 'inherit', 'accent' => '#EA8F00'],
        ],
        'contrast' => [
            'label' => 'Wysoki kontrast', 'desc' => 'Czarno-biały, grube obramowania, żółte wyróżnienie zaznaczenia.',
            'vars' => ['ink' => '#000000', 'muted' => '#1F1F1F', 'brand' => '#000000', 'brand-hover' => '#333333', 'light' => '#FFF4B8',
                'line' => '#000000', 'card' => '#FFFFFF', 'page' => 'transparent', 'radius' => '0',
                'font' => 'inherit', 'heading' => 'inherit', 'accent' => '#000000'],
        ],
    ];

    public const SITE_TEMPLATE_MAP = ['feer' => 'feer', 'kreatywni' => 'kreatywni', 'pietrus' => 'pietrus'];

    /** Lista do wyboru w panelu (z „auto” i „własny”). */
    public static function choices(): array
    {
        return ['auto' => 'Automatycznie (według szablonu witryny)']
            + array_map(fn ($t) => $t['label'], self::THEMES)
            + ['custom' => 'Własny kolor'];
    }

    public static function siteTemplate(): string
    {
        try {
            return (string) (\App\Models\SiteSetting::current()->site_template ?? 'default');
        } catch (\Throwable) {
            return 'default';
        }
    }

    /** Klucz motywu dla strony (kampania może nadpisać ustawienie modułu). */
    public static function resolve(?Campaign $campaign = null): string
    {
        $key = null;
        if ($campaign && Schema::hasColumn('dn_campaigns', 'theme')) {
            $key = $campaign->theme ?: null;
        }
        $key ??= (string) (Settings::get('theme') ?: 'auto');
        if ($key === 'auto') {
            $key = self::SITE_TEMPLATE_MAP[self::siteTemplate()] ?? 'neutral';
        }

        return $key === 'custom' || isset(self::THEMES[$key]) ? $key : 'neutral';
    }

    public static function vars(string $key): array
    {
        if ($key === 'custom') {
            $brand = self::validHex((string) Settings::get('theme_color')) ?? '#1752BF';
            $base = self::THEMES['neutral']['vars'];

            return array_merge($base, [
                'brand' => $brand,
                'brand-hover' => self::mix($brand, '#000000', .25),
                'light' => self::mix($brand, '#FFFFFF', .9),
                'accent' => $brand,
                'radius' => (string) (Settings::get('theme_radius') ?: '.5rem'),
            ]);
        }

        return (self::THEMES[$key] ?? self::THEMES['neutral'])['vars'];
    }

    /** Blok <style> z motywem — dołączany na każdej stronie modułu. */
    public static function style(string $key): string
    {
        $v = self::vars($key);
        $css = '.dn{';
        foreach (['ink', 'muted', 'brand', 'brand-hover', 'light', 'line', 'card', 'page', 'radius', 'font', 'heading', 'accent'] as $name) {
            $css .= '--dn-' . $name . ':' . self::cssValue((string) $v[$name]) . ';';
        }
        $css .= '}';

        return '<style data-dn-theme="' . e($key) . '">' . $css . '</style>';
    }

    private static function cssValue(string $value): string
    {
        // Tylko bezpieczne znaki (wartości pochodzą z kodu albo ze sprawdzonego koloru).
        return (string) preg_replace('/[^#a-zA-Z0-9 .,"\-()%]/', '', $value);
    }

    public static function validHex(string $hex): ?string
    {
        $hex = trim($hex);

        return preg_match('/^#[0-9a-fA-F]{6}$/', $hex) ? strtoupper($hex) : null;
    }

    public static function mix(string $a, string $b, float $t): string
    {
        [$r1, $g1, $b1] = sscanf($a, '#%02x%02x%02x');
        [$r2, $g2, $b2] = sscanf($b, '#%02x%02x%02x');

        return sprintf('#%02X%02X%02X', (int) round($r1 + ($r2 - $r1) * $t), (int) round($g1 + ($g2 - $g1) * $t), (int) round($b1 + ($b2 - $b1) * $t));
    }

    public static function contrast(string $a, string $b): float
    {
        $lum = function (string $hex): float {
            $rgb = sscanf($hex, '#%02x%02x%02x');
            $c = array_map(function ($v) {
                $v /= 255;

                return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
            }, $rgb);

            return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
        };
        [$l1, $l2] = [$lum($a), $lum($b)];

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }
}
