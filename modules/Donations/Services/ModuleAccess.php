<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Modules\Donations\Models\UserAccess;

/**
 * Kto może pracować w module: administrator zawsze, pozostali użytkownicy — gdy administrator włączył
 * im dostęp (Ustawienia modułu → Dostęp użytkowników), bez względu na rolę. Nadawać dostęp może tylko administrator.
 */
final class ModuleAccess
{
    /** @var array<int, bool> */
    private static array $memo = [];

    public static function allows(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->isAdmin()) {
            return true;
        }

        return self::$memo[$user->id] ??= rescue(
            fn () => Schema::hasTable('dn_user_access') && UserAccess::query()->where('user_id', $user->id)->exists(),
            false,
            false,
        );
    }

    /** @param int[] $userIds */
    public static function sync(array $userIds, User $grantedBy): void
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));
        UserAccess::query()->whereNotIn('user_id', $userIds ?: [0])->delete();
        foreach ($userIds as $id) {
            UserAccess::query()->firstOrCreate(['user_id' => $id], ['granted_by' => $grantedBy->id]);
        }
        self::$memo = [];
    }

    public static function flush(): void
    {
        self::$memo = [];
    }
}
