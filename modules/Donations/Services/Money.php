<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

final class Money
{
    /** "50,5" / "50.50" / "1 000" → grosze. */
    public static function toMinor(mixed $value): int
    {
        $s = str_replace([' ', "\u{00A0}", ','], ['', '', '.'], trim((string) $value));

        return is_numeric($s) ? (int) round(((float) $s) * 100) : 0;
    }

    public static function format(int $minor, string $currency = 'PLN'): string
    {
        $amount = $minor / 100;
        $num = number_format($amount, fmod($amount, 1.0) == 0.0 ? 0 : 2, ',', "\u{00A0}");

        return match ($currency) {
            'PLN' => $num . "\u{00A0}zł",
            'EUR' => $num . "\u{00A0}€",
            'USD' => '$' . $num,
            default => $num . "\u{00A0}" . $currency,
        };
    }

    public static function decimal(int $minor): string
    {
        return number_format($minor / 100, 2, '.', '');
    }
}
