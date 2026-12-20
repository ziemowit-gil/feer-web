<?php

namespace App\Console\Commands\SektorCms;

use App\Console\Commands\SektorCms\Concerns\RequiresTenancy;
use App\SaaS\Models\Activity;
use App\SaaS\Models\Customer;
use App\SaaS\Models\Plan;
use App\SaaS\TenantProvisioner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class TenantCreate extends Command
{
    use RequiresTenancy;

    protected $signature = 'sektorcms:tenant-create
        {slug : nazwa w adresie app.sektorcms.pl/<slug>}
        {name : nazwa organizacji}
        {--domain= : własna domena}
        {--plan= : klucz planu, np. free albo pro}
        {--yearly : rozliczenie roczne (domyślnie miesięczne)}
        {--trial= : dni okresu próbnego (domyślnie jak w planie)}
        {--customer= : id klienta albo nazwa nowego}
        {--admin-email= : e-mail administratora organizacji}
        {--admin-name= : imię i nazwisko administratora}
        {--admin-password= : hasło administratora (domyślnie losowe i link do ustawienia hasła)}
        {--welcome : wyślij administratorowi e-mail powitalny}
        {--demo : dodaj przykładowe treści}
        {--database= : nazwa bazy (domyślnie sektorcms_<slug>)}
        {--db-host= : serwer bazy, gdy inny niż domyślny}
        {--db-port= : port serwera bazy}
        {--db-username= : użytkownik bazy}
        {--db-password= : hasło bazy}
        {--existing-database : baza już istnieje i jest pusta}';

    protected $description = 'Zakłada instalację SektorCMS: rekord w bazie centralnej, własną bazę, migracje, ustawienia planu i konto administratora';

    public function handle(TenantProvisioner $provisioner): int
    {
        if ($this->tenancyMissing()) {
            return self::FAILURE;
        }

        $plan = null;

        if ($key = $this->option('plan')) {
            $plan = Plan::query()->where('key', $key)->first();

            if (! $plan) {
                $this->error("Nie ma planu „{$key}”. Plany: ".Plan::query()->orderBy('sort')->pluck('key')->implode(', '));

                return self::FAILURE;
            }
        }

        $customerId = null;

        if ($customer = $this->option('customer')) {
            $customerId = ctype_digit((string) $customer)
                ? Customer::query()->find((int) $customer)?->id
                : Customer::query()->firstOrCreate(['name' => $customer])->id;

            if (! $customerId) {
                $this->error("Nie ma klienta o id {$customer}.");

                return self::FAILURE;
            }
        }

        $this->line('Zakładam instalację (baza, migracje, ustawienia)…');

        try {
            $result = $provisioner->provision([
                'slug' => $this->argument('slug'),
                'name' => $this->argument('name'),
                'domain' => $this->option('domain'),
                'plan_id' => $plan?->id,
                'customer_id' => $customerId,
                'billing_cycle' => $this->option('yearly') ? 'yearly' : 'monthly',
                'trial_days' => $this->option('trial') !== null ? (int) $this->option('trial') : null,
                'admin_email' => $this->option('admin-email'),
                'admin_name' => $this->option('admin-name'),
                'send_welcome' => (bool) $this->option('welcome'),
                'demo_content' => (bool) $this->option('demo'),
                'database' => $this->option('database'),
                'db_host' => $this->option('db-host'),
                'db_port' => $this->option('db-port'),
                'db_username' => $this->option('db-username'),
                'db_password' => $this->option('db-password'),
                'use_existing_database' => (bool) $this->option('existing-database'),
            ]);
        } catch (\Throwable $e) {
            $this->error('Nie udało się: '.$e->getMessage());

            return self::FAILURE;
        }

        $tenant = $result['tenant'];
        $admin = $result['admin'];

        if ($admin && filled($password = $this->option('admin-password'))) {
            $tenant->execute(fn () => $admin->forceFill(['password' => Hash::make((string) $password)])->save());
            Activity::record('tenant.admin_password', "Ustawiono hasło administratora {$admin->email} (konsola)", $tenant);
            $result['reset_url'] = null;
        }

        $this->info("Instalacja {$tenant->slug} gotowa ({$tenant->statusLabel()}).");
        $this->line('Strona: '.$tenant->url());
        $this->line('Panel:  '.$tenant->adminUrl());
        $this->line('Baza:   '.$tenant->databaseSummary());

        if ($admin) {
            $this->line("Administrator: {$admin->email}");
        }

        if ($result['reset_url'] && ! $this->option('welcome')) {
            $this->line('Link do ustawienia hasła: '.$result['reset_url']);
        }

        return self::SUCCESS;
    }
}
