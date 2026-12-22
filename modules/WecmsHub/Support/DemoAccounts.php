<?php

declare(strict_types=1);

namespace Modules\WecmsHub\Support;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Konta demo (administrator, redaktorzy…) zakładane na polecenie usługi weCMS (snapshot → demo.accounts).
 * Tylko adresy w domenach demo.* (bez wymuszania 2FA, User::isDemoAccount). Konta, których usługa już nie podaje,
 * są wyłączane (koniec ważności + losowe hasło), a nie kasowane — zostają przy nich treści i historia.
 */
final class DemoAccounts
{
    /** @return array{created: int, updated: int, disabled: int} */
    public static function apply(mixed $accounts): array
    {
        $stats = ['created' => 0, 'updated' => 0, 'disabled' => 0];
        if (! is_array($accounts)) {
            return $stats; // usługa nic nie mówi o kontach — nic nie zmieniamy
        }

        $hasValidity = Schema::hasColumn('users', 'active_until');
        $managed = array_map('strtolower', (array) HubState::get('demo_accounts', []));
        $current = [];

        foreach ($accounts as $account) {
            $email = strtolower(trim((string) ($account['email'] ?? '')));
            $role = (string) ($account['role'] ?? '');
            $hash = (string) ($account['password_hash'] ?? '');
            $domain = (string) Str::after($email, '@');
            if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! str_starts_with($domain, 'demo.')
                || ! array_key_exists($role, User::ROLES) || ! str_starts_with($hash, '$2y$')) {
                continue;
            }

            try {
                $user = User::query()->where('email', $email)->first() ?? new User(['email' => $email]);
                $created = ! $user->exists;
                $user->name = Str::limit((string) ($account['name'] ?? $email), 120, '');
                $user->role = $role;
                $user->local_login_allowed = true;
                $user->email_verified_at ??= now();
                if (($user->getAttributes()['password'] ?? null) !== $hash) {
                    // Gotowy skrót bcrypt z usługi, z pominięciem castu „hashed” (inny koszt bcrypt rzuca wyjątek).
                    $user->setRawAttributes(array_merge($user->getAttributes(), ['password' => $hash]));
                }
                if ($hasValidity) {
                    $user->active_from = null;
                    $user->active_until = null;
                }
                if ($user->isDirty()) {
                    $user->save();
                    $stats[$created ? 'created' : 'updated']++;
                }
                $current[] = $email;
            } catch (Throwable $e) {
                Log::warning('weCMS: nie udało się zapisać konta demo '.$email.': '.$e->getMessage());
            }
        }

        foreach (array_diff($managed, $current) as $email) {
            $user = User::query()->where('email', $email)->first();
            if (! $user || ! str_starts_with((string) Str::after($email, '@'), 'demo.')) {
                continue;
            }
            $user->password = Str::random(40);
            if ($hasValidity) {
                $user->active_until = now();
            }
            $user->save();
            $stats['disabled']++;
        }

        HubState::put(['demo_accounts' => array_values($current)]);
        if ($stats['created'] || $stats['updated'] || $stats['disabled']) {
            Log::info('weCMS: konta demo z usługi', $stats);
        }

        return $stats;
    }
}
