<?php

declare(strict_types=1);

namespace Modules\WecmsHub\Support;

use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Stan połączenia z usługą w pliku storage/app/wecms-hub.json (przetrwa cache:clear, bez migracji):
 * zaszyfrowany token wklejony w panelu, ostatnia odpowiedź usługi (snapshot), czas i błąd ostatniej synchronizacji.
 */
final class HubState
{
    private static ?array $cache = null;

    public static function path(): string
    {
        return storage_path('app/wecms-hub.json');
    }

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $data = is_file(self::path()) ? json_decode((string) file_get_contents(self::path()), true) : null;

        return self::$cache = is_array($data) ? $data : [];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default;
    }

    public static function put(array $values): void
    {
        $data = array_merge(self::all(), $values);
        file_put_contents(self::path(), json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        @chmod(self::path(), 0600);
        self::$cache = $data;
    }

    public static function forget(): void
    {
        @unlink(self::path());
        self::$cache = null;
    }

    public static function storedToken(): string
    {
        $enc = self::get('token');
        if (! $enc) {
            return '';
        }
        try {
            return (string) Crypt::decryptString($enc);
        } catch (Throwable) {
            return '';
        }
    }

    public static function storeToken(string $token): void
    {
        self::put(['token' => Crypt::encryptString($token), 'snapshot' => null, 'error' => null, 'synced_at' => null]);
    }

    /**
     * Samodzielna administracja: usługa nie loguje się do panelu (SSO) i nie zakłada ani nie zmienia kont.
     * Włącza ją administrator w CMS albo usługa (snapshot self_admin), wyłączyć może tylko administrator w CMS.
     */
    public static function selfAdmin(): bool
    {
        return (bool) self::get('self_admin', false);
    }

    public static function setSelfAdmin(bool $on): void
    {
        self::put(['self_admin' => $on, 'self_admin_at' => $on ? now()->toIso8601String() : null]);
    }

    public static function snapshot(): ?array
    {
        $s = self::get('snapshot');

        return is_array($s) ? $s : null;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
