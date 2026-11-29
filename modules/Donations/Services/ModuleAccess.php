<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Modules\Donations\Models\UserAccess;

/**
 * Role w module. Administrator CMS ma zawsze wszystko. Pozostałym osobom administrator nadaje jedną rolę
 * (Ustawienia modułu → Dostęp użytkowników), niezależnie od ich roli w CMS. Licencję i dostęp zmienia tylko administrator.
 */
final class ModuleAccess
{
    /** Uprawnienia: klucz → opis do panelu i instrukcji. */
    public const ABILITIES = [
        'dashboard.view' => 'pulpit modułu (liczby bez danych osobowych)',
        'campaigns.view' => 'lista i podgląd kampanii',
        'campaigns.manage' => 'zakładanie i edycja kampanii, treść w edytorze blokowym',
        'contributions.manage' => 'doliczanie środków zebranych poza CMS (ręcznie i z CSV)',
        'payments.view' => 'lista wpłat, szczegóły z danymi darczyńców, potwierdzenia PDF',
        'payments.export' => 'eksport wpłat do CSV i XLSX',
        'payments.status' => 'ręczna zmiana statusu wpłaty (np. po zwrocie)',
        'subscriptions.manage' => 'wpłaty cykliczne: lista i anulowanie',
        'bank.manage' => 'rachunki bankowe do przelewów',
        'texts.manage' => 'teksty formularza, e-maili i szablonu PDF',
        'gateways.manage' => 'bramki płatności, klucze, testowy dostawca płatności',
        'settings.manage' => 'ustawienia modułu: dane organizacji, PDF, webhook, wygląd, strony modułu',
    ];

    public const ROLES = [
        'manager' => [
            'label' => 'Koordynator zbiórek',
            'desc' => 'Wszystko w module oprócz licencji i nadawania dostępu.',
            'abilities' => ['dashboard.view', 'campaigns.view', 'campaigns.manage', 'contributions.manage', 'payments.view', 'payments.export',
                'payments.status', 'subscriptions.manage', 'bank.manage', 'texts.manage', 'gateways.manage', 'settings.manage'],
        ],
        'editor' => [
            'label' => 'Redakcja',
            'desc' => 'Kampanie, treść w edytorze blokowym i teksty. Bez wpłat i danych darczyńców.',
            'abilities' => ['dashboard.view', 'campaigns.view', 'campaigns.manage', 'texts.manage'],
        ],
        'accounting' => [
            'label' => 'Księgowość',
            'desc' => 'Wpłaty, eksport, potwierdzenia PDF, zmiana statusu, wpłaty cykliczne, środki spoza CMS i rachunki. Bez edycji kampanii i bramek.',
            'abilities' => ['dashboard.view', 'campaigns.view', 'contributions.manage', 'payments.view', 'payments.export', 'payments.status',
                'subscriptions.manage', 'bank.manage'],
        ],
        'viewer' => [
            'label' => 'Podgląd',
            'desc' => 'Pulpit i lista kampanii, bez danych osobowych i bez zmian.',
            'abilities' => ['dashboard.view', 'campaigns.view'],
        ],
    ];

    /** @var array<int, ?string> */
    private static array $memo = [];

    public static function role(?User $user): ?string
    {
        if (! $user) {
            return null;
        }
        if ($user->isAdmin()) {
            return 'admin';
        }
        if (! array_key_exists($user->id, self::$memo)) {
            self::$memo[$user->id] = rescue(function () use ($user) {
                if (! Schema::hasTable('dn_user_access')) {
                    return null;
                }
                $row = UserAccess::query()->where('user_id', $user->id)->first();
                if (! $row) {
                    return null;
                }
                $role = Schema::hasColumn('dn_user_access', 'role') ? ($row->role ?: 'manager') : 'manager';

                return isset(self::ROLES[$role]) ? $role : 'manager';
            }, null, false);
        }

        return self::$memo[$user->id];
    }

    /** Czy osoba ma jakikolwiek dostęp do modułu. */
    public static function allows(?User $user): bool
    {
        return self::role($user) !== null;
    }

    /** Czy osoba ma dane uprawnienie (administrator: zawsze). */
    public static function can(?User $user, string $ability): bool
    {
        $role = self::role($user);
        if ($role === null) {
            return false;
        }
        if ($role === 'admin') {
            return true;
        }

        return in_array($ability, self::ROLES[$role]['abilities'], true);
    }

    public static function roleLabel(?string $role): string
    {
        return $role === 'admin' ? 'Administrator' : (self::ROLES[$role]['label'] ?? '—');
    }

    /**
     * @param array<int|string, string|int> $assignments  [user_id => rola] albo lista ID (wtedy rola „manager”)
     */
    public static function sync(array $assignments, User $grantedBy): void
    {
        $map = [];
        foreach ($assignments as $k => $v) {
            if (is_int($k) && is_numeric($v) && ! isset(self::ROLES[(string) $v])) {
                $map[(int) $v] = 'manager';            // lista ID
            } elseif (isset(self::ROLES[(string) $v])) {
                $map[(int) $k] = (string) $v;          // [id => rola]
            }
        }
        UserAccess::query()->whereNotIn('user_id', array_keys($map) ?: [0])->delete();
        $hasRole = Schema::hasColumn('dn_user_access', 'role');
        foreach ($map as $id => $role) {
            UserAccess::query()->updateOrCreate(['user_id' => $id], ['granted_by' => $grantedBy->id] + ($hasRole ? ['role' => $role] : []));
        }
        self::$memo = [];
    }

    public static function flush(): void
    {
        self::$memo = [];
    }
}
