<?php

declare(strict_types=1);

namespace Modules\Bip\Support;

use App\Models\BipDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Bip\Models\BipCategory;

/**
 * Role w BIP:
 *  - administrator — administrator CMS (wszystko, w tym redaktorzy i działy),
 *  - redaktor zatwierdzający — Edytor BIP+ albo osoba z uprawnieniem akceptacji treści: publikuje, zatwierdza, archiwizuje,
 *  - redaktor wprowadzający — Edytor BIP i pozostali z dostępem do modułu: przygotowuje dokumenty i zgłasza je do zatwierdzenia.
 * Redaktorzy (bez administratorów) mogą być przypisani do działów menu przedmiotowego — pracują wtedy tylko w nich
 * (z poddziałami). Brak przypisania = wszystkie działy.
 */
final class BipRoles
{
    public const ADMIN = 'admin';

    public const APPROVER = 'approver';

    public const EDITOR = 'editor';

    public const LABELS = [
        self::ADMIN => 'Administrator BIP',
        self::APPROVER => 'Redaktor zatwierdzający',
        self::EDITOR => 'Redaktor wprowadzający',
    ];

    public static function role(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }
        if ($user->isAdmin()) {
            return self::ADMIN;
        }
        if ($user->role === User::ROLE_BIP_EDITOR_PLUS || $user->canApproveContent()) {
            return self::APPROVER;
        }

        return self::EDITOR;
    }

    public static function label(?User $user): string
    {
        return self::LABELS[self::role($user)] ?? '—';
    }

    /** Czy osoba musi zgłaszać publikację do zatwierdzenia (obieg akceptacji dostępny w bazie). */
    public static function requiresApproval(?User $user): bool
    {
        return BipSchema::document('pending_approval') && self::role($user) === self::EDITOR;
    }

    public static function canApprove(?User $user): bool
    {
        return in_array(self::role($user), [self::ADMIN, self::APPROVER], true);
    }

    /** Zarządzanie menu przedmiotowym (działami): administrator i Edytor BIP+. */
    public static function canManageMenu(?User $user): bool
    {
        return $user !== null && ($user->isAdmin() || $user->role === User::ROLE_BIP_EDITOR_PLUS);
    }

    public static function canManageEditors(?User $user): bool
    {
        return $user?->isAdmin() ?? false;
    }

    /** Działy przypisane osobie (bez poddziałów). @return array<int> */
    public static function assignedCategoryIds(User $user): array
    {
        if (! BipSchema::hasTable('bip_editor_categories')) {
            return [];
        }

        return DB::table('bip_editor_categories')->where('user_id', $user->id)->pluck('bip_category_id')->map(fn ($id) => (int) $id)->all();
    }

    /** Działy, w których osoba może pracować, z poddziałami (null = wszystkie). @return array<int>|null */
    public static function allowedCategoryIds(?User $user): ?array
    {
        if ($user === null || $user->isAdmin() || ! SubjectMenu::available()) {
            return null;
        }
        $assigned = self::assignedCategoryIds($user);
        if ($assigned === []) {
            return null;
        }
        $all = BipCategory::forCurrentSite()->get(['id', 'parent_id']);
        $ids = [];
        foreach ($all->whereIn('id', $assigned) as $category) {
            $ids = array_merge($ids, $category->descendantIds($all));
        }

        return array_values(array_unique($ids));
    }

    /** Zawęża listę dokumentów w panelu do działów osoby. */
    public static function scope(Builder $query, ?User $user): Builder
    {
        $allowed = self::allowedCategoryIds($user);

        return $allowed === null ? $query : $query->whereIn('bip_category_id', $allowed);
    }

    public static function canWorkOn(?User $user, BipDocument $document): bool
    {
        $allowed = self::allowedCategoryIds($user);

        return $allowed === null || in_array((int) $document->bip_category_id, $allowed, true);
    }

    /** Zapis przypisania działów (z wpisem w dzienniku zdarzeń jako zmiana uprawnień). @param array<int> $categoryIds */
    public static function assign(User $user, array $categoryIds): void
    {
        $before = self::assignedCategoryIds($user);
        $categoryIds = array_values(array_unique(array_map('intval', $categoryIds)));
        DB::table('bip_editor_categories')->where('user_id', $user->id)->delete();
        foreach ($categoryIds as $id) {
            DB::table('bip_editor_categories')->insert(['user_id' => $user->id, 'bip_category_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
        }
        sort($before);
        sort($categoryIds);
        if ($before !== $categoryIds) {
            $names = fn (array $ids) => $ids ? BipCategory::whereIn('id', $ids)->orderBy('name')->pluck('name')->implode(', ') : 'wszystkie działy';
            activity('permissions')->causedBy(auth()->user())->performedOn($user)->event('bip_categories')
                ->withProperties(['label' => $user->name, 'old' => ['działy BIP' => $names($before)], 'attributes' => ['działy BIP' => $names($categoryIds)]])
                ->log('Zmiana działów BIP redaktora');
        }
    }
}
