<?php

declare(strict_types=1);

namespace Modules\Bip\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\BipDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\Bip\Models\BipCategory;

/**
 * Panel → BIP: dziennik zdarzeń. Jedno miejsce na to, czego wymaga BIP: logowania, nieudane próby logowania,
 * edycje dokumentów i działów (z obiegiem akceptacji) i zmiany uprawnień — z datą, osobą i adresem IP.
 * Dane z istniejącego dziennika (spatie/activitylog: dzienniki auth, cms, permissions, bip-workflow).
 */
final class BipEventLogController extends Controller
{
    public const TYPES = [
        'logowania' => 'Logowania i wylogowania',
        'nieudane' => 'Nieudane próby logowania',
        'edycje' => 'Edycje w BIP',
        'uprawnienia' => 'Zmiany uprawnień',
    ];

    public const LABELS = [
        'submitted' => 'Zgłoszenie do zatwierdzenia',
        'bip_categories' => 'Zmiana działów BIP',
    ];

    public function index(Request $request)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $filters = $request->validate([
            'typ' => ['nullable', 'in:'.implode(',', array_keys(self::TYPES))],
            'od' => ['nullable', 'date'],
            'do' => ['nullable', 'date'],
        ]);

        $query = Activity::query()->with('causer')->latest('id');
        $type = $filters['typ'] ?? null;
        $query->where(function (Builder $q) use ($type) {
            if (! $type || $type === 'logowania') {
                $q->orWhere(fn ($w) => $w->where('log_name', 'auth')->whereIn('event', ['login', 'logout', 'logout_expired', 'impersonation_started', 'impersonation_stopped']));
            }
            if (! $type || $type === 'nieudane') {
                $q->orWhere(fn ($w) => $w->where('log_name', 'auth')->whereIn('event', ['login_failed', 'login_refused']));
            }
            if (! $type || $type === 'edycje') {
                $q->orWhere(fn ($w) => $w->whereIn('subject_type', [BipDocument::class, BipCategory::class])->whereIn('log_name', ['cms', 'bip-workflow']));
            }
            if (! $type || $type === 'uprawnienia') {
                $q->orWhere(fn ($w) => $w->where('log_name', 'permissions'))
                    ->orWhere(fn ($w) => $w->where('event', 'groups_changed'))
                    ->orWhere(fn ($w) => $w->where('subject_type', User::class)->where('log_name', 'cms'));
            }
        });
        if (! empty($filters['od'])) {
            $query->where('created_at', '>=', Carbon::parse($filters['od'])->startOfDay());
        }
        if (! empty($filters['do'])) {
            $query->where('created_at', '<=', Carbon::parse($filters['do'])->endOfDay());
        }

        return view('bip::admin.events.index', [
            'entries' => $query->paginate(50)->withQueryString(),
            'filters' => $filters,
        ]);
    }
}
