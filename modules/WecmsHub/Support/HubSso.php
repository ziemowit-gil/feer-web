<?php

declare(strict_types=1);

namespace Modules\WecmsHub\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Jednorazowe logowanie administratora z usługi weCMS (przycisk „Zaloguj do panelu CMS”).
 *
 * Link: base64url(json) . "." . base64url(hmac_sha256), kluczem jest sha256 tokenu witryny
 * (usługa zna tylko skrót, CMS liczy go z tokenu). Sprawdzamy podpis, adresata (host), termin
 * (najwyżej 2 min) i jednorazowość (nonce w cache).
 */
final class HubSso
{
    /** @return array{email: string, by: string, act: string}|null act: '' = logowanie, 'sync' = synchronizacja teraz */
    public static function verify(string $link, string $host): ?array
    {
        $token = HubClient::token();
        if ($token === '' || ! preg_match('/^([A-Za-z0-9_-]+)\.([A-Za-z0-9_-]+)$/', $link, $m)) {
            return null;
        }

        $expected = self::b64(hash_hmac('sha256', $m[1], hash('sha256', $token), true));
        if (! hash_equals($expected, $m[2])) {
            return null;
        }

        $payload = json_decode((string) base64_decode(strtr($m[1], '-_', '+/')), true);
        if (! is_array($payload)) {
            return null;
        }

        $exp = (int) ($payload['exp'] ?? 0);
        $nonce = (string) ($payload['nonce'] ?? '');
        if (strtolower((string) ($payload['aud'] ?? '')) !== strtolower($host)
            || $exp < time() || $exp > time() + 120 || strlen($nonce) < 16
            || ! Cache::add('wecms-hub-sso:'.hash('sha256', $nonce), 1, 300)) {
            return null;
        }

        return ['email' => (string) ($payload['email'] ?? ''), 'by' => (string) ($payload['by'] ?? ''), 'act' => (string) ($payload['act'] ?? '')];
    }

    /** Administrator o tym samym adresie co osoba w usłudze, inaczej pierwszy aktywny administrator. */
    public static function adminFor(string $email): ?User
    {
        $admins = User::query()->where('role', User::ROLE_ADMIN)->orderBy('id')->get()
            ->filter(fn (User $u) => $u->isAccountActive());

        return $admins->first(fn (User $u) => $email !== '' && strcasecmp($u->email, $email) === 0)
            ?? $admins->first(fn (User $u) => $u->email_verified_at !== null)
            ?? $admins->first();
    }

    private static function b64(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
