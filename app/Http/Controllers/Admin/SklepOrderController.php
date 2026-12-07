<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SklepOrder;
use App\Services\SklepOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Panel admin: podgląd zamówień sklepu (Przelewy24) — dane finansowe/PII,
 * dostępne wyłącznie dla administratorów (patrz middleware trasy: 'admin').
 */
class SklepOrderController extends Controller
{
    public function __construct(private readonly SklepOrderService $orders) {}

    public function index(Request $request)
    {
        $status = $request->string('status')->toString();
        $q = $request->string('q')->toString();

        $orders = SklepOrder::with('items')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($q, fn ($query) => $query->where('buyer_email', 'like', "%{$q}%"))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.sklep.orders.index', compact('orders', 'status', 'q'));
    }

    public function show(SklepOrder $order)
    {
        $order->load('items', 'discountCode', 'user');

        return view('admin.sklep.orders.show', compact('order'));
    }

    /** Eksport zamówień do CSV (Excel, średnik, UTF-8 z BOM) z bieżącymi filtrami. */
    public function export(Request $request)
    {
        $status = $request->string('status')->toString();
        $orders = SklepOrder::with('items')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()->get();

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Nr', 'Data', 'Status', 'E-mail', 'Imię i nazwisko', 'Materiały', 'Suma', 'Rabat', 'Zapłacono', 'Waluta', 'P24 orderId', 'Dostęp wysłany'], ';');
            foreach ($orders as $o) {
                fputcsv($out, [
                    $o->id, $o->created_at->format('Y-m-d H:i'), SklepOrder::STATUSES[$o->status] ?? $o->status,
                    $o->buyer_email, $o->buyer_name, $o->items->pluck('title')->implode(' | '),
                    number_format(((int) $o->subtotal_grosze) / 100, 2, ',', ''), number_format(((int) $o->discount_amount_grosze) / 100, 2, ',', ''),
                    number_format(((int) $o->amount_grosze) / 100, 2, ',', ''), $o->currency, $o->p24_order_id, $o->access_delivered_at?->format('Y-m-d H:i'),
                ], ';');
            }
            fclose($out);
        }, 'zamowienia-sklep-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Oznacza opłacone zamówienie jako zwrócone (zwrot robi się w panelu Przelewy24) — link z dostępem przestaje działać.
     */
    public function refund(Request $request, SklepOrder $order): RedirectResponse
    {
        if (! $order->isPaid()) {
            return back()->with('error', 'Zwrot można oznaczyć tylko przy opłaconym zamówieniu.');
        }

        $order->update([
            'status' => 'refunded',
            'payload' => array_merge((array) $order->payload, ['refunded_at' => now()->toIso8601String(), 'refunded_by' => $request->user()?->id]),
        ]);

        return back()->with('status', 'Zamówienie #'.$order->id.' oznaczono jako zwrócone. Link z dostępem już nie działa.');
    }

    /** Ręcznie wysyła ponownie e-mail z dostępem (np. klient zgubił wiadomość). */
    public function resend(SklepOrder $order): RedirectResponse
    {
        if (! $order->isPaid()) {
            return back()->with('error', 'Można wysłać ponownie tylko opłacone zamówienia.');
        }

        try {
            $this->orders->resend($order);
        } catch (Throwable $e) {
            Log::warning('[Sklep] Ponowna wysyłka dostępu nie powiodła się: '.$e->getMessage());

            return back()->with('error', 'Wysyłka e-maila nie powiodła się.');
        }

        return back()->with('status', 'E-mail z dostępem został wysłany ponownie.');
    }
}
