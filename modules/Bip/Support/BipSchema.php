<?php

declare(strict_types=1);

namespace Modules\Bip\Support;

use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Czy baza ma już kolumny i tabele modułu BIP. Push na main trafia na produkcję bez migracji,
 * więc każda nowa funkcja sprawdza tu swoje kolumny i bez nich działa jak dotąd.
 */
final class BipSchema
{
    /** @var array<string, bool> */
    private static array $cache = [];

    public static function has(string $table, string $column): bool
    {
        return self::$cache["{$table}.{$column}"] ??= self::check(fn () => Schema::hasColumn($table, $column));
    }

    public static function hasTable(string $table): bool
    {
        return self::$cache[$table] ??= self::check(fn () => Schema::hasTable($table));
    }

    public static function document(string $column): bool
    {
        return self::has('bip_documents', $column);
    }

    public static function flush(): void
    {
        self::$cache = [];
    }

    private static function check(callable $probe): bool
    {
        try {
            return (bool) $probe();
        } catch (Throwable) {
            return false;
        }
    }
}
