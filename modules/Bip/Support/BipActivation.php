<?php

declare(strict_types=1);

namespace Modules\Bip\Support;

/**
 * Czy BIP podmiotu jest uruchomiony. Decyduje panel usługi weCMS: przy witrynie pole „Uruchom BIP podmiotu”,
 * które przychodzi do CMS w synchronizacji (moduł WecmsHub zapisuje odpowiedź w storage/app/wecms-hub.json,
 * klucz `snapshot.features.bip`). Bez zaznaczenia BIP pokazuje „Moduł BIP nieaktywny”.
 *
 * Instalacja niepołączona z usługą (np. feer.org.pl) w trybie `auto` ma BIP bez zmian.
 */
final class BipActivation
{
    private static ?bool $cache = null;

    public static function isActive(): bool
    {
        return self::$cache ??= self::resolve();
    }

    public static function flush(): void
    {
        self::$cache = null;
    }

    private static function resolve(): bool
    {
        $mode = (string) config('bip-module.activation', 'auto');
        if ($mode === 'off') {
            return true;
        }

        $state = self::hubState();
        $connected = filled($state['token'] ?? null);

        if (! $connected) {
            return $mode !== 'hub';
        }

        return (bool) data_get($state, 'snapshot.features.bip', false);
    }

    /** @return array<string, mixed> */
    private static function hubState(): array
    {
        $path = config('bip-module.hub_state_path') ?: storage_path('app/wecms-hub.json');
        if (! is_file($path)) {
            return [];
        }
        $data = json_decode((string) @file_get_contents($path), true);

        return is_array($data) ? $data : [];
    }
}
