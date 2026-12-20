<?php

namespace App\Http\Controllers\SaaS;

use App\Http\Controllers\Controller;
use App\Multitenancy\Tenant;
use App\SaaS\Billing;
use App\SaaS\DomainVerifier;
use App\SaaS\Models\Activity;
use App\SaaS\TenantInspector;
use Illuminate\Support\Facades\Artisan;

class OperationsController extends Controller
{
    public function index()
    {
        return view('saas.operations.index', [
            'tenantsCount' => Tenant::query()->notArchived()->count(),
            'lastRuns' => Activity::query()->whereIn('action', ['operations.migrate', 'operations.inspect', 'operations.billing'])
                ->with('user')->latest('id')->limit(10)->get(),
        ]);
    }

    public function migrate()
    {
        @set_time_limit(0);
        $connection = config('multitenancy.tenant_database_connection_name') ?: 'tenant';
        $results = [];

        foreach (Tenant::query()->notArchived()->orderBy('slug')->get() as $tenant) {
            try {
                $exit = $tenant->execute(fn () => Artisan::call('migrate', ['--database' => $connection, '--force' => true]));
                $results[] = ['slug' => $tenant->slug, 'ok' => $exit === 0, 'text' => trim(Artisan::output()) ?: 'Bez zmian'];
            } catch (\Throwable $e) {
                report($e);
                $results[] = ['slug' => $tenant->slug, 'ok' => false, 'text' => $e->getMessage()];
            }
        }

        $failed = count(array_filter($results, fn ($r) => ! $r['ok']));
        Activity::record('operations.migrate', 'Migracje we wszystkich instalacjach (błędy: '.$failed.')');

        return back()->with($failed ? 'error' : 'status', $failed ? "Migracje: błędy w {$failed} instalacjach." : 'Migracje wykonane we wszystkich instalacjach.')
            ->with('results', $results);
    }

    public function inspect(TenantInspector $inspector, DomainVerifier $verifier)
    {
        @set_time_limit(0);
        $failed = 0;

        foreach (Tenant::query()->notArchived()->get() as $tenant) {
            $failed += $inspector->inspect($tenant)['health']['database'] ? 0 : 1;

            if ($tenant->domain) {
                $verifier->verify($tenant);
            }
        }

        Activity::record('operations.inspect', 'Sprawdzenie wszystkich instalacji (bez połączenia z bazą: '.$failed.')');

        return back()->with($failed ? 'error' : 'status', $failed ? "Bez połączenia z bazą: {$failed} instalacji." : 'Sprawdzono wszystkie instalacje.');
    }

    public function billing(Billing $billing)
    {
        $stats = $billing->run();
        Activity::record('operations.billing', 'Przegląd rozliczeń', null, $stats);

        return back()->with('status', "Przegląd rozliczeń: koniec próby {$stats['trial_ended']}, nowe zaległości {$stats['past_due']}, wstrzymane {$stats['suspended']}.");
    }
}
