<?php

declare(strict_types=1);

namespace Modules\Bip\Support;

use App\Models\User;

/**
 * Role w BIP. Na razie: wszystkie działy dla każdego redaktora; przypisanie do działów dochodzi w module ról.
 */
final class BipRoles
{
    /** Zarządzanie menu przedmiotowym (działami): administrator i Edytor BIP+. */
    public static function canManageMenu(?User $user): bool
    {
        return $user !== null && ($user->isAdmin() || $user->role === User::ROLE_BIP_EDITOR_PLUS);
    }

    /** Działy, w których osoba może pracować (null = wszystkie). @return array<int>|null */
    public static function allowedCategoryIds(?User $user): ?array
    {
        return null;
    }
}
