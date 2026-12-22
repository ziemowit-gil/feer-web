<?php

declare(strict_types=1);

namespace Modules\WecmsHub\Support;

use Throwable;

/**
 * Wersja demo instalacji: login i hasło na stronie „To jest wersja demo” (zamiast HTTP Basic).
 * Dane z usługi weCMS (snapshot['demo']) mają pierwszeństwo przed .env, bo usługa pozwala je zmieniać.
 */
final class DemoGate
{
    public const SESSION_KEY = 'wecms_demo_access';

    /** @return array{login: string, hash: ?string, plain: ?string}|null null = strona dostępna bez logowania */
    public static function credentials(): ?array
    {
        try {
            $snapshot = HubState::snapshot();
        } catch (Throwable) {
            $snapshot = null;
        }

        if (is_array($snapshot) && array_key_exists('demo', $snapshot) && is_array($snapshot['demo'])) {
            $demo = $snapshot['demo'];
            if (empty($demo['enabled']) || empty($demo['login']) || empty($demo['password_hash'])) {
                return null;
            }

            return ['login' => (string) $demo['login'], 'hash' => (string) $demo['password_hash'], 'plain' => null];
        }

        $login = (string) config('wecms-hub.demo.login', '');
        $password = (string) config('wecms-hub.demo.password', '');
        if ($login === '' || $password === '') {
            return null;
        }
        $isHash = (bool) preg_match('/^\$2[aby]\$\d{2}\$/', $password);

        return ['login' => $login, 'hash' => $isHash ? $password : null, 'plain' => $isHash ? null : $password];
    }

    /** Wersja demo z usługi po terminie (snapshot demo.until = ostatni dzień dostępu, strefa Europe/Warsaw). */
    public static function expired(): bool
    {
        try {
            $demo = (HubState::snapshot() ?? [])['demo'] ?? null;
        } catch (Throwable) {
            return false;
        }
        if (! is_array($demo) || empty($demo['enabled']) || empty($demo['until'])) {
            return false;
        }
        try {
            $until = \Carbon\CarbonImmutable::parse((string) $demo['until'], 'Europe/Warsaw')->endOfDay();
        } catch (Throwable) {
            return false;
        }

        return \Carbon\CarbonImmutable::now('Europe/Warsaw')->greaterThan($until);
    }

    public static function active(): bool
    {
        return self::credentials() !== null;
    }

    public static function check(string $login, string $password): bool
    {
        $c = self::credentials();
        if ($c === null) {
            return true;
        }
        $passwordOk = $c['hash'] !== null ? password_verify($password, $c['hash']) : hash_equals((string) $c['plain'], $password);

        return hash_equals($c['login'], $login) && $passwordOk;
    }

    /** Odcisk bieżących danych — zmiana loginu albo hasła wylogowuje odwiedzających. */
    public static function fingerprint(): ?string
    {
        $c = self::credentials();

        return $c === null ? null : hash_hmac('sha256', $c['login'].'|'.($c['hash'] ?? $c['plain']), (string) config('app.key'));
    }
}
