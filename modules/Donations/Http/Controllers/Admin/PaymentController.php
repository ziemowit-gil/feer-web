<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Donations\Gateways\GatewayFactory;
use Modules\Donations\Models\Campaign;
use Modules\Donations\Models\Payment;
use Modules\Donations\Models\WebhookEvent;
use Modules\Donations\Services\Exporter;
use Modules\Donations\Services\PaymentService;
use Modules\Donations\Services\ReceiptPdf;

class PaymentController extends AdminController
{
    private function filters(Request $request): array
    {
        return $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Payment::STATUSES))],
            'gateway' => ['nullable', Rule::in(array_keys(GatewayFactory::MAP))],
            'campaign' => ['nullable', 'integer'],
            'frequency' => ['nullable', 'in:one_time,monthly'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
            'test' => ['nullable', 'boolean'],
        ]);
    }

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $query = Exporter::filtered($filters);

        return view('donations::admin.payments.index', [
            'payments' => (clone $query)->paginate(30)->withQueryString(),
            'sum' => (int) (clone $query)->reorder()->where('status', 'completed')->sum('amount'),
            'filters' => $filters,
            'campaigns' => Campaign::query()->orderBy('id', 'desc')->get(['id', 'title', 'slug']),
            'xlsx' => $this->license->allows('xlsx_export'),
        ]);
    }

    public function export(Request $request, string $format)
    {
        $query = Exporter::filtered($this->filters($request));
        $name = 'wplaty-' . now()->format('Y-m-d-His');
        if ($format === 'xlsx') {
            abort_unless($this->license->allows('xlsx_export'), 403, 'Eksport XLSX jest w planie pro. CSV działa w każdym planie.');

            return Exporter::xlsx($query, $name . '.xlsx');
        }

        return Exporter::csv($query, $name . '.csv');
    }

    public function show(Payment $payment): View
    {
        return view('donations::admin.payments.show', [
            'payment' => $payment->load(['campaign', 'donor', 'subscription', 'events']),
            'webhooks' => WebhookEvent::query()->where('payment_id', $payment->id)->latest()->get(),
        ]);
    }

    public function pdf(Payment $payment, ReceiptPdf $pdf)
    {
        abort_unless($payment->status === 'completed', 404);

        return response($pdf->render($payment), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $pdf->filename($payment) . '"',
        ]);
    }

    /** Ręczna zmiana statusu (np. zwrot zrobiony w panelu operatora, przelew potwierdzony telefonicznie). */
    public function status(Request $request, Payment $payment, PaymentService $payments): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['completed', 'refunded', 'cancelled', 'failed'])],
            'note' => ['required', 'string', 'max:300'],
        ]);
        $ok = $payments->transition($payment, $data['status'], 'admin', ['user_id' => $request->user()->id], $data['note'] . ' (' . $request->user()->email . ')');

        return back()->with($ok ? 'status' : 'error', $ok ? 'Status zmieniony.' : 'Takiej zmiany statusu nie można wykonać (np. opłaconej wpłaty nie da się oznaczyć jako oczekującej).');
    }
}
