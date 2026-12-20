<?php

namespace App\Http\Controllers\SaaS;

use App\Http\Controllers\Controller;
use App\Multitenancy\Tenant;
use App\SaaS\Billing;
use App\SaaS\DomainVerifier;
use App\SaaS\Models\Activity;
use App\SaaS\Models\Customer;
use App\SaaS\Models\Plan;
use App\SaaS\TenantInspector;
use App\SaaS\TenantProvisioner;
use App\SaaS\TenantSso;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\Rule;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        $query = Tenant::query()->with(['plan', 'customer'])->orderBy('name');

        if ($search = trim((string) $request->query('q'))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")
                ->orWhere('domain', 'like', "%{$search}%"));
        }

        $status = (string) $request->query('stan');

        if ($status === 'archiwum') {
            $query->whereNotNull('archived_at');
        } else {
            $query->notArchived();

            if (array_key_exists($status, Tenant::STATUSES)) {
                $query->where('status', $status);
            }
        }

        if ($planId = $request->integer('plan')) {
            $query->where('plan_id', $planId);
        }

        return view('saas.tenants.index', [
            'tenants' => $query->paginate(50)->withQueryString(),
            'plans' => Plan::query()->orderBy('sort')->get(),
        ]);
    }

    public function create()
    {
        return view('saas.tenants.create', $this->formData(new Tenant(['billing_cycle' => 'monthly'])));
    }

    public function store(Request $request, TenantProvisioner $provisioner)
    {
        $data = $request->validate($this->rules(null) + [
            'slug' => ['required', 'string', 'max:50', function (string $attribute, mixed $value, \Closure $fail) {
                $slug = Tenant::normalizeSlug((string) $value);

                if (! Tenant::isValidSlug($slug)) {
                    $fail('Nazwa w adresie może mieć małe litery, cyfry i myślniki (bez nazw zarezerwowanych).');
                } elseif (Tenant::query()->where('slug', $slug)->exists()) {
                    $fail('Ta nazwa w adresie jest już zajęta.');
                }
            }],
            'new_customer' => ['nullable', 'string', 'max:150'],
            'trial_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'admin_name' => ['nullable', 'string', 'max:150'],
            'admin_email' => ['nullable', 'email', 'max:190'],
            'send_welcome' => ['boolean'],
            'demo_content' => ['boolean'],
            'use_existing_database' => ['boolean'],
        ]);

        if (empty($data['customer_id']) && filled($data['new_customer'] ?? null)) {
            $customer = Customer::query()->create(['name' => $data['new_customer'], 'email' => $data['admin_email'] ?? null]);
            $data['customer_id'] = $customer->id;
            Activity::record('customer.created', "Dodano klienta {$customer->name}");
        }

        try {
            $result = $provisioner->provision($data + [
                'send_welcome' => $request->boolean('send_welcome'),
                'demo_content' => $request->boolean('demo_content'),
                'use_existing_database' => $request->boolean('use_existing_database'),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput($request->except('db_password'))
                ->with('error', 'Nie udało się założyć instalacji: '.$e->getMessage());
        }

        $redirect = redirect()->route('saas.tenants.show', $result['tenant'])->with('status', 'Instalacja '.$result['tenant']->name.' jest gotowa.');

        if ($result['reset_url'] && ! $request->boolean('send_welcome')) {
            $redirect->with('reset_url', $result['reset_url']);
        }

        return $redirect;
    }

    public function show(Tenant $tenant, DomainVerifier $verifier)
    {
        $tenant->load(['plan', 'customer']);

        return view('saas.tenants.show', [
            'tenant' => $tenant,
            'payments' => $tenant->payments()->with('invoice')->latest('id')->limit(20)->get(),
            'activities' => Activity::query()->where('tenant_id', $tenant->id)->with('user')->latest('id')->limit(20)->get(),
            'centralAddresses' => $tenant->domain && ! $tenant->hasVerifiedDomain() ? $verifier->centralAddresses() : [],
        ]);
    }

    public function edit(Tenant $tenant)
    {
        return view('saas.tenants.edit', $this->formData($tenant));
    }

    public function update(Request $request, Tenant $tenant)
    {
        $data = $request->validate(array_merge($this->rules($tenant), [
            'trial_ends_at' => ['nullable', 'date'],
            'paid_until' => ['nullable', 'date'],
            'database' => ['required', 'string', 'max:190'],
            'forget_db_password' => ['boolean'],
        ]));

        $domain = Tenant::normalizeDomain($data['domain'] ?? null);

        $attributes = [
            'name' => $data['name'],
            'customer_id' => $data['customer_id'] ?? null,
            'plan_id' => $data['plan_id'] ?? null,
            'billing_cycle' => $data['billing_cycle'],
            'trial_ends_at' => $data['trial_ends_at'] ?? null,
            'paid_until' => $data['paid_until'] ?? null,
            'domain' => $domain,
            'notes' => $data['notes'] ?? null,
            'database' => trim($data['database']),
            'db_host' => $data['db_host'] ?: null,
            'db_port' => $data['db_port'] ?: null,
            'db_username' => $data['db_username'] ?: null,
        ];

        if (filled($data['db_password'] ?? null)) {
            $attributes['db_password'] = $data['db_password'];
        } elseif ($request->boolean('forget_db_password')) {
            $attributes['db_password'] = null;
        }

        if ($domain !== $tenant->domain) {
            $attributes += ['domain_verified_at' => null, 'domain_checked_at' => null, 'domain_check' => null];
        }

        $tenant->fill($attributes);
        $changed = array_keys($tenant->getDirty());
        $tenant->save();

        if ($changed !== []) {
            Activity::record('tenant.updated', "Zmieniono instalację {$tenant->slug}", $tenant, [
                'fields' => array_merge(array_values(array_diff($changed, ['db_password'])), in_array('db_password', $changed, true) ? ['hasło bazy'] : []),
            ]);
        }

        return redirect()->route('saas.tenants.show', $tenant)->with('status', 'Zapisano zmiany.');
    }

    public function login(Tenant $tenant, TenantSso $sso)
    {
        if (! $tenant->isAccessible()) {
            return back()->with('error', 'Instalacja jest wstrzymana albo w archiwum. Najpierw ją przywróć.');
        }

        return redirect()->away($sso->issue($tenant));
    }

    public function suspend(Request $request, Tenant $tenant, Billing $billing)
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:190']]);
        $billing->suspend($tenant, $data['reason'] ?: 'Wstrzymana ręcznie');

        return back()->with('status', 'Instalacja jest wstrzymana. Strona i panel pokazują komunikat o niedostępności.');
    }

    public function resume(Tenant $tenant, Billing $billing)
    {
        $billing->resume($tenant->load('plan'));

        return back()->with('status', 'Instalacja działa ('.$tenant->statusLabel().').');
    }

    public function inspect(Tenant $tenant, TenantInspector $inspector)
    {
        $result = $inspector->inspect($tenant);

        return back()->with(
            $result['health']['database'] ? 'status' : 'error',
            $result['health']['database'] ? 'Sprawdzono instalację.' : 'Brak połączenia z bazą instalacji: '.($result['health']['error'] ?? 'nieznany błąd'),
        );
    }

    public function migrate(Tenant $tenant)
    {
        @set_time_limit(0);

        try {
            $exit = $tenant->execute(fn () => Artisan::call('migrate', [
                '--database' => config('multitenancy.tenant_database_connection_name') ?: 'tenant',
                '--force' => true,
            ]));
            $output = trim(Artisan::output());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Migracje nie powiodły się: '.$e->getMessage());
        }

        Activity::record('tenant.migrated', "Migracje w instalacji {$tenant->slug}", $tenant, ['exit' => $exit]);

        return back()->with($exit === 0 ? 'status' : 'error', $exit === 0 ? 'Migracje wykonane.' : 'Migracje zakończone błędem.')
            ->with('output', $output);
    }

    public function verifyDomain(Tenant $tenant, DomainVerifier $verifier)
    {
        if (! $tenant->domain) {
            return back()->with('error', 'Instalacja nie ma własnej domeny.');
        }

        $verified = $verifier->verify($tenant);
        $check = (array) $tenant->domain_check;

        return match (true) {
            ! empty($check['ok']) => back()->with('status', "Domena {$tenant->domain} działa. To teraz główny adres instalacji."),
            $verified => back()->with('error', "Domena {$tenant->domain} nie odpowiedziała ({$check['error']}). Zostaje głównym adresem do kolejnego nieudanego sprawdzenia."),
            ! empty($check['http']) => back()->with('error', "Domena {$tenant->domain} kieruje na SektorCMS, ale nie ma ważnego certyfikatu HTTPS. Dodaj certyfikat na serwerze i sprawdź ponownie."),
            default => back()->with('error', "Domena {$tenant->domain} jeszcze nie kieruje na SektorCMS. Sprawdź rekordy DNS (zmiany potrafią potrwać kilka godzin)."),
        };
    }

    public function issuePayment(Tenant $tenant, Billing $billing)
    {
        try {
            $payment = $billing->issueNext($tenant->load('plan'));
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "Wystawiono należność {$payment->number}.");
    }

    public function archive(Request $request, Tenant $tenant)
    {
        $request->validate(['confirm' => ['required', 'string', Rule::in([$tenant->slug])]], [
            'confirm.in' => 'Wpisz dokładnie nazwę instalacji z adresu, żeby potwierdzić.',
        ]);

        $tenant->update(['archived_at' => now(), 'status' => 'cancelled']);
        Activity::record('tenant.archived', "Przeniesiono do archiwum instalację {$tenant->slug}", $tenant);

        return redirect()->route('saas.tenants.show', $tenant)->with('status', 'Instalacja jest w archiwum. Strona nie działa, dane zostały.');
    }

    public function restore(Tenant $tenant, Billing $billing)
    {
        $tenant->update(['archived_at' => null]);
        $billing->resume($tenant->load('plan'));
        Activity::record('tenant.restored', "Przywrócono z archiwum instalację {$tenant->slug}", $tenant);

        return back()->with('status', 'Instalacja wróciła z archiwum.');
    }

    private function rules(?Tenant $tenant): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'domain' => ['nullable', 'string', 'max:190', function (string $attribute, mixed $value, \Closure $fail) use ($tenant) {
                $domain = Tenant::normalizeDomain((string) $value);

                if ($domain === null) {
                    return;
                }

                if (! Tenant::isValidDomain($domain)) {
                    $fail('Podaj samą domenę, np. fundacja.org.pl.');
                } elseif (Tenant::query()->where('domain', $domain)->when($tenant, fn ($q) => $q->whereKeyNot($tenant->getKey()))->exists()) {
                    $fail('Ta domena jest już przypisana do innej instalacji.');
                }
            }],
            'customer_id' => ['nullable', 'integer', Rule::exists(Customer::class, 'id')],
            'plan_id' => ['nullable', 'integer', Rule::exists(Plan::class, 'id')],
            'billing_cycle' => ['required', Rule::in(array_keys(Plan::CYCLES))],
            'notes' => ['nullable', 'string', 'max:5000'],
            'database' => ['nullable', 'string', 'max:190'],
            'db_host' => ['nullable', 'string', 'max:190'],
            'db_port' => ['nullable', 'integer', 'between:1,65535'],
            'db_username' => ['nullable', 'string', 'max:190'],
            'db_password' => ['nullable', 'string', 'max:190'],
        ];
    }

    private function formData(Tenant $tenant): array
    {
        return [
            'tenant' => $tenant,
            'plans' => Plan::query()->where('is_active', true)->orWhere('id', $tenant->plan_id)->orderBy('sort')->get(),
            'customers' => Customer::query()->orderBy('name')->get(),
        ];
    }
}
