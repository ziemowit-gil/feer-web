<?php

namespace App\SaaS;

/** Kwoty w groszach i rozmiary plików w zapisie polskim. */
final class Money
{
    public static function format(?int $grosze): string
    {
        return number_format(((int) $grosze) / 100, 2, ',', "\u{00A0}").("\u{00A0}zł");
    }

    /** „1 234,56”, „1234.5”, „99” → grosze; null przy niepoprawnym zapisie. */
    public static function parse(?string $value): ?int
    {
        $value = str_replace(["\u{00A0}", ' ', 'zł'], '', trim((string) $value));

        if ($value === '') {
            return 0;
        }

        if (! preg_match('/^\d+(?:[.,]\d{1,2})?$/', $value)) {
            return null;
        }

        return (int) round(((float) str_replace(',', '.', $value)) * 100);
    }

    public static function input(?int $grosze): string
    {
        return number_format(((int) $grosze) / 100, 2, ',', '');
    }

    public static function gross(int $net, int $vatRate): int
    {
        return (int) round($net * (100 + $vatRate) / 100);
    }

    public static function bytes(int|float|null $bytes): string
    {
        $bytes = (float) $bytes;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return number_format($bytes, $i === 0 ? 0 : 1, ',', "\u{00A0}")."\u{00A0}".$units[$i];
    }
}
