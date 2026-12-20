<?php

namespace App\SaaS;

use App\Models\User;
use App\Multitenancy\Tenant;
use App\SaaS\Models\Activity;
use App\SaaS\Models\LoginToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** Jednorazowe logowanie z panelu SektorCMS do panelu instalacji (link ważny sektorcms.sso_ttl sekund). */
class TenantSso
{
    public const TOKEN_LENGTH = 48;

    public function issue(Tenant $tenant, ?int $targetUserId = null): string
    {
        $token = Str::random(self::TOKEN_LENGTH);

        LoginToken::query()->create([
            'tenant_id' => $tenant->getKey(),
            'landlord_user_id' => Auth::guard('landlord')->id(),
            'target_user_id' => $targetUserId,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addSeconds(max(10, (int) config('sektorcms.sso_ttl', 60))),
        ]);

        Activity::record('tenant.sso_issued', "Logowanie do panelu instalacji {$tenant->slug}", $tenant);

        return $tenant->url().'/sektorcms/sso?t='.$token;
    }

    /** Zużywa token (tylko raz) i zwraca konto, na które logujemy; null przy złym, wygasłym albo użytym tokenie. */
    public function consume(Tenant $tenant, string $token): ?User
    {
        if (strlen($token) !== self::TOKEN_LENGTH) {
            return null;
        }

        $record = LoginToken::query()
            ->where('token_hash', hash('sha256', $token))
            ->where('tenant_id', $tenant->getKey())
            ->first();

        if (! $record || $record->used_at !== null || $record->expires_at->isPast()) {
            return null;
        }

        $claimed = LoginToken::query()->whereKey($record->getKey())->whereNull('used_at')->update(['used_at' => now()]);

        if ($claimed !== 1) {
            return null;
        }

        $user = $record->target_user_id
            ? User::query()->find($record->target_user_id)
            : User::query()->where('role', User::ROLE_ADMIN)->orderBy('id')->first();

        if ($user) {
            Activity::record('tenant.sso_used', "Zalogowano z panelu SektorCMS jako {$user->email}", $tenant);
        }

        return $user;
    }
}
