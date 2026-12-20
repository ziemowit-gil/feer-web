<?php

namespace App\Http\Controllers\SaaS;

use App\Http\Controllers\Controller;
use App\Multitenancy\Tenant;
use App\SaaS\Billing;
use App\SaaS\Models\Activity;
use App\SaaS\Models\Payment;
use App\SaaS\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Payment::query()->with(['tenant', 'customer', 'invoice'])->latest('id');
        $status = (string) $request->query('stan');

        if ($status === 'po-terminie') {
            $query->where('status', 'pending')->whereDate('due_on', '<', today());
        } elseif (array_key_exists($status, Payment::STATUSES)) {
            $query->where('status', $status);
        }

        if ($tenantId = $request->integer('instalacja')) {
            $query->where('tenant_id', $tenantId);
        }

        return view('saas.payments.index', [
            'payments' => $query->paginate(50)->withQueryString(),
            'pendingTotal' => (int) Payment::query()->where('status', 'pending')->sum('amount_gross'),
        ]);
    }

    public function create(Request $request)
    {
        $tenant = $request->integer('instalacja') ? Tenant::query()->with('plan')->find($request->integer('instalacja')) : null;

        return view('saas.payments.create', [
            'tenants' => Tenant::query()->notArchived()->orderBy('name')->get(),
            'selected' => $tenant,
            'defaultNet' => $tenant?->plan ? Money::input($tenant->plan->price($tenant->billing_cycle)) : '',
            'defaultVat' => $tenant?->plan?->vat_rate ?? 23,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tenant_id' => ['required', 'integer', Rule::exists(Tenant::class, 'id')],
            'description' => ['required', 'string', 'max:190'],
            'period_from' => ['nullable', 'date'],
            'period_to' => ['nullable', 'date', 'after_or_equal:period_from'],
            'amount_net' => ['required', 'string', 'max:20', function (string $attribute, mixed $value, \Closure $fail) {
                if (! Money::parse((string) $value)) {
                    $fail('Podaj kwotę większą od zera, np. 49,00.');
                }
            }],
            'vat_rate' => ['required', 'integer', 'between:0,100'],
            'due_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $tenant = Tenant::query()->findOrFail($data['tenant_id']);
        $net = (int) Money::parse($data['amount_net']);

        $payment = Payment::query()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $tenant->customer_id,
            'number' => Payment::nextNumber(today()),
            'description' => $data['description'],
            'period_from' => $data['period_from'] ?? null,
            'period_to' => $data['period_to'] ?? null,
            'amount_net' => $net,
            'vat_rate' => (int) $data['vat_rate'],
            'amount_gross' => Money::gross($net, (int) $data['vat_rate']),
            'status' => 'pending',
            'due_on' => $data['due_on'] ?? today()->addDays((int) config('sektorcms.billing.payment_due_days', 14)),
            'notes' => $data['notes'] ?? null,
        ]);

        Activity::record('payment.issued', "Wystawiono należność {$payment->number} na ".Money::format($payment->amount_gross), $tenant);

        return redirect()->route('saas.payments.index')->with('status', "Wystawiono należność {$payment->number}.");
    }

    public function pay(Request $request, Payment $payment, Billing $billing)
    {
        $data = $request->validate([
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'paid_on' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $billing->markPaid($payment, $data['method'], isset($data['paid_on']) ? \Carbon\Carbon::parse($data['paid_on']) : null);

        if ($billing->lastInvoiceError !== null) {
            return back()
                ->with('status', "Należność {$payment->number} oznaczona jako opłacona.")
                ->with('error', 'Faktura nie powstała: '.$billing->lastInvoiceError);
        }

        $invoice = $payment->invoice()->first();

        return back()->with('status', "Należność {$payment->number} oznaczona jako opłacona.".($invoice ? " Wystawiono fakturę {$invoice->number}." : ''));
    }

    public function cancel(Payment $payment, Billing $billing)
    {
        $billing->cancel($payment);

        return back()->with('status', "Należność {$payment->number} anulowana.");
    }
}
