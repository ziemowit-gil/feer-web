<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Polskie dni ustawowo wolne od pracy (ustawa o dniach wolnych): stałe daty, Wielkanoc z poniedziałkiem, Zielone
 * Świątki (niedziela 49 dni po Wielkanocy), Boże Ciało (60 dni po Wielkanocy) i Wigilia (wolna od 2025 r.).
 * Wielkanoc liczona algorytmem Meeusa/Jonesa/Butchera (bez rozszerzenia calendar). Używa: kalendarz warsztatów.
 */
final class PolishHolidays
{
    /** @var array<int, array<string, string>> */
    private static array $cache = [];

    /** @return array<string, string> data Y-m-d => nazwa święta */
    public static function forYear(int $year): array
    {
        if (isset(self::$cache[$year])) {
            return self::$cache[$year];
        }
        $easter = self::easter($year);
        $days = [
            "$year-01-01" => 'Nowy Rok',
            "$year-01-06" => 'Trzech Króli',
            $easter->format('Y-m-d') => 'Wielkanoc',
            $easter->addDay()->format('Y-m-d') => 'Poniedziałek Wielkanocny',
            "$year-05-01" => 'Święto Pracy',
            "$year-05-03" => 'Święto Konstytucji 3 Maja',
            $easter->addDays(49)->format('Y-m-d') => 'Zielone Świątki',
            $easter->addDays(60)->format('Y-m-d') => 'Boże Ciało',
            "$year-08-15" => 'Wniebowzięcie NMP',
            "$year-11-01" => 'Wszystkich Świętych',
            "$year-11-11" => 'Święto Niepodległości',
            "$year-12-25" => 'Boże Narodzenie',
            "$year-12-26" => 'Drugi dzień Bożego Narodzenia',
        ];
        if ($year >= 2025) {
            $days["$year-12-24"] = 'Wigilia';
        }
        ksort($days);

        return self::$cache[$year] = $days;
    }

    /** Nazwa święta w danym dniu albo null. */
    public static function name(string $date): ?string
    {
        return self::forYear((int) substr($date, 0, 4))[$date] ?? null;
    }

    public static function easter(int $year): CarbonImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return CarbonImmutable::create($year, $month, $day, 0, 0, 0, 'Europe/Warsaw');
    }
}
