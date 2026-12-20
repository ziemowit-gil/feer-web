<?php

namespace App\Http\Controllers\SaaS;

use App\Http\Controllers\Controller;
use App\SaaS\Models\Activity;
use App\SaaS\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::query()->withCount('tenants')->orderBy('name');

        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('tax_id', 'like', "%{$search}%"));
        }

        return view('saas.customers.index', ['customers' => $query->paginate(50)->withQueryString()]);
    }

    public function create()
    {
        return view('saas.customers.form', ['customer' => new Customer]);
    }

    public function store(Request $request)
    {
        $customer = Customer::query()->create($this->validated($request));
        Activity::record('customer.created', "Dodano klienta {$customer->name}");

        return redirect()->route('saas.customers.show', $customer)->with('status', 'Dodano klienta.');
    }

    public function show(Customer $customer)
    {
        return view('saas.customers.show', [
            'customer' => $customer,
            'tenants' => $customer->tenants()->with('plan')->orderBy('name')->get(),
            'payments' => $customer->payments()->with('tenant')->latest('id')->limit(30)->get(),
        ]);
    }

    public function edit(Customer $customer)
    {
        return view('saas.customers.form', ['customer' => $customer]);
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update($this->validated($request));
        Activity::record('customer.updated', "Zmieniono dane klienta {$customer->name}");

        return redirect()->route('saas.customers.show', $customer)->with('status', 'Zapisano zmiany.');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->tenants()->exists()) {
            return back()->with('error', 'Klient ma instalacje. Najpierw przypisz je komuś innemu albo usuń.');
        }

        $customer->delete();
        Activity::record('customer.deleted', "Usunięto klienta {$customer->name}");

        return redirect()->route('saas.customers.index')->with('status', 'Usunięto klienta.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'tax_id' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if (filled($data['tax_id'] ?? null)) {
            $data['tax_id'] = preg_replace('/[^0-9A-Za-z]/', '', $data['tax_id']);
        }

        return $data;
    }
}
