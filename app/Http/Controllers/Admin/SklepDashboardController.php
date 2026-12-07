<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EducationalMaterial;
use App\Models\SklepDiscountCode;
use App\Models\SklepOrder;
use App\Models\SklepOrderItem;
use Illuminate\Support\Facades\DB;

/**
 * Pulpit sklepu z materiałami (na wzór pulpitu Wiem FEER): liczniki, lista rzeczy do zrobienia,
 * ostatnie zamówienia, najlepiej sprzedające się materiały i sprzedaż z 30 dni.
 */
class SklepDashboardController extends Controller
{
    public function __invoke()
    {
        $monthStart = now()->startOfMonth();
        $paid = fn () => SklepOrder::where('status', 'paid');

        $materials = EducationalMaterial::query()->get(['id', 'title', 'price_grosze', 'currency', 'is_published', 'is_archival', 'type', 'video_url', 'visible_from']);
        $forSale = $materials->filter->isPurchasable();
        $free = $materials->filter(fn ($m) => ! $m->isPaid() && $m->is_published);

        $stats = [
            ['label' => 'Przychód w tym miesiącu', 'count' => self::money((int) $paid()->where('created_at', '>=', $monthStart)->sum('amount_grosze')), 'url' => route('admin.sklep.orders.index', ['status' => 'paid'])],
            ['label' => 'Opłacone zamówienia (30 dni)', 'count' => $paid()->where('created_at', '>=', now()->subDays(30))->count(), 'url' => route('admin.sklep.orders.index', ['status' => 'paid'])],
            ['label' => 'Czekają na płatność', 'count' => SklepOrder::where('status', 'pending')->count(), 'url' => route('admin.sklep.orders.index', ['status' => 'pending'])],
            ['label' => 'Materiały w sprzedaży', 'count' => $forSale->count(), 'url' => route('admin.materialy-edukacyjne.index', ['dostep' => 'paid'])],
            ['label' => 'Bezpłatne materiały', 'count' => $free->count(), 'url' => route('admin.materialy-edukacyjne.index', ['dostep' => 'free'])],
            ['label' => 'Aktywne kody rabatowe', 'count' => SklepDiscountCode::where('is_active', true)->get()->filter->isValidNow()->count(), 'url' => route('admin.sklep.kody-rabatowe.index')],
        ];

        // Sprzedaż dzienna z 30 dni (kwota opłaconych zamówień) — tabela, bez wykresu.
        $daily = $paid()->where('created_at', '>=', now()->subDays(29)->startOfDay())->get(['created_at', 'amount_grosze'])
            ->groupBy(fn ($o) => $o->created_at->toDateString())
            ->map(fn ($g) => ['orders' => $g->count(), 'amount' => (int) $g->sum('amount_grosze')]);

        $todo = [
            'stalePending' => SklepOrder::where('status', 'pending')->where('created_at', '<', now()->subHour())->latest()->limit(8)->get(),
            'failed' => SklepOrder::where('status', 'failed')->where('created_at', '>=', now()->subDays(7))->latest()->limit(8)->get(),
            'undelivered' => $paid()->whereNull('access_delivered_at')->latest()->limit(8)->get(),
            'noFile' => EducationalMaterial::whereIn('id', $forSale->pluck('id'))->get()->reject(fn ($m) => $m->isVideo() ? filled($m->video_url) : $m->hasFile())->values(),
        ];

        $bestsellers = SklepOrderItem::query()
            ->select('educational_material_id', DB::raw('MAX(title) as title'), DB::raw('COUNT(*) as sold'), DB::raw('SUM(unit_price_grosze) as revenue'))
            ->whereHas('order', fn ($q) => $q->where('status', 'paid'))
            ->groupBy('educational_material_id')
            ->orderByDesc('sold')
            ->limit(5)
            ->get();

        $recent = SklepOrder::with('items')->latest()->limit(8)->get();
        $expiringCodes = SklepDiscountCode::where('is_active', true)->whereNotNull('valid_until')
            ->whereBetween('valid_until', [now(), now()->addDays(14)])->orderBy('valid_until')->get();

        return view('admin.sklep.dashboard', compact('stats', 'daily', 'todo', 'bestsellers', 'recent', 'expiringCodes'));
    }

    public static function money(int $grosze, string $currency = 'PLN'): string
    {
        return number_format($grosze / 100, 2, ',', ' ').' '.$currency;
    }
}
