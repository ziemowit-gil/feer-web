<?php

namespace App\Http\Controllers\SaaS;

use App\Http\Controllers\Controller;
use App\SaaS\Ksef\InvoiceException;
use App\SaaS\Ksef\Invoicing;
use App\SaaS\Ksef\KsefSender;
use App\SaaS\Models\Activity;
use App\SaaS\Models\Invoice;
use App\SaaS\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $filter = (string) $request->query('stan', '');
        $search = trim((string) $request->query('numer', ''));

        $invoices = Invoice::query()->with(['tenant', 'payment'])
            ->when($filter === 'uwaga', fn ($query) => $query->whereIn('ksef_status', ['error', 'rejected']))
            ->when(array_key_exists($filter, Invoice::STATUSES), fn ($query) => $query->where('ksef_status', $filter))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->where('number', 'like', "%{$search}%")->orWhere('ksef_number', 'like', "%{$search}%")))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('saas.invoices.index', [
            'invoices' => $invoices,
            'filter' => $filter,
            'search' => $search,
            'invoicingEnabled' => Invoicing::enabled(),
            'ksefEnabled' => KsefSender::enabled(),
            'missing' => Invoicing::missingSellerData(),
            'seller' => (array) config('sektorcms.invoices.seller', []),
            'mode' => (string) config('sektorcms.ksef.mode', 'test'),
            'hasCredentials' => filled(config('sektorcms.ksef.token')) || filled(config('sektorcms.ksef.certificate_path')),
            'attention' => Invoice::query()->whereIn('ksef_status', ['error', 'rejected'])->count(),
            'waiting' => Invoice::query()->whereIn('ksef_status', ['pending', 'sent'])->count(),
        ]);
    }

    public function issue(Payment $payment, Invoicing $invoicing): RedirectResponse
    {
        if (! Invoicing::enabled()) {
            return back()->with('error', 'Fakturowanie jest wyłączone (SEKTORCMS_INVOICES=false).');
        }

        try {
            $invoice = $invoicing->issueFor($payment);
        } catch (InvoiceException $e) {
            return back()->with('error', 'Faktura nie powstała: '.$e->getMessage());
        }

        return back()->with('status', "Faktura {$invoice->number} do należności {$payment->number} jest gotowa.".(KsefSender::enabled() ? ' Trafi do KSeF w ciągu 15 minut albo po „Wyślij teraz”.' : ''));
    }

    public function send(Invoice $invoice, KsefSender $sender): RedirectResponse
    {
        if (! KsefSender::enabled()) {
            return back()->with('error', 'Wysyłka do KSeF jest wyłączona (SEKTORCMS_KSEF=false).');
        }

        $sender->send($invoice);
        $sender->refresh($invoice->refresh());
        $invoice->refresh();

        return back()->with($invoice->needsAttention() ? 'error' : 'status', "Faktura {$invoice->number}: ".lcfirst($invoice->statusLabel()).($invoice->ksef_error ? '. '.$invoice->ksef_error : '.'));
    }

    public function sync(Request $request, KsefSender $sender): RedirectResponse
    {
        if (! KsefSender::enabled()) {
            return back()->with('error', 'Wysyłka do KSeF jest wyłączona (SEKTORCMS_KSEF=false).');
        }

        $stats = $sender->run($request->boolean('retry'));
        Activity::record('operations.ksef', 'Wysyłka faktur do KSeF (panel)', null, $stats);

        return back()->with('status', "Wysłane: {$stats['sent']}, w KSeF: {$stats['accepted']}, odrzucone: {$stats['rejected']}, błędy: {$stats['errors']}.");
    }

    public function xml(Invoice $invoice): Response
    {
        abort_if(blank($invoice->xml), 404);

        return response($invoice->xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$invoice->fileName().'"',
        ]);
    }

    public function upo(Invoice $invoice): Response
    {
        abort_if(blank($invoice->upo), 404);

        return response($invoice->upo, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$invoice->fileName('-UPO').'"',
        ]);
    }
}
