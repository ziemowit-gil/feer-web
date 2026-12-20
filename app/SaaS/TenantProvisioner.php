<?php

namespace App\SaaS;

use App\Models\SiteSetting;
use App\Models\User;
use App\Multitenancy\Tenant;
use App\SaaS\Mail\TenantWelcomeMail;
use App\SaaS\Models\Activity;
use App\SaaS\Models\Payment;
use App\SaaS\Models\Plan;
use App\Support\Edition;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Zakłada instalację SektorCMS: rekord w bazie centralnej, osobną bazę (na serwerze domyślnym albo na własnym),
 * migracje, ustawienia witryny zgodne z planem, konto administratora i opcjonalnie e-mail powitalny.
 * Nigdy nie zapisuje do bazy, która już ma tabele.
 */
class TenantProvisioner
{
    /**
     * @param  array<string, mixed>  $data  name, slug, domain, plan_id, customer_id, billing_cycle, trial_days, notes,
     *                                      database, db_host, db_port, db_username, db_password, use_existing_database,
     *                                      admin_name, admin_email, send_welcome, demo_content
     * @return array{tenant: Tenant, admin: ?User, reset_url: ?string}
     */
    public function provision(array $data): array
    {
        $slug = Tenant::normalizeSlug((string) $data['slug']);

        if (! Tenant::isValidSlug($slug)) {
            throw new RuntimeException("Nazwa „{$slug}” jest niedozwolona.");
        }

        if (Tenant::query()->where('slug', $slug)->exists()) {
            throw new RuntimeException("Instalacja „{$slug}” już istnieje.");
        }

        $domain = Tenant::normalizeDomain($data['domain'] ?? null);

        if ($domain !== null && Tenant::query()->where('domain', $domain)->exists()) {
            throw new RuntimeException("Domena {$domain} jest już przypisana do innej instalacji.");
        }

        $plan = ! empty($data['plan_id']) ? Plan::query()->find($data['plan_id']) : null;
        $trialDays = (int) ($data['trial_days'] ?? $plan?->trial_days ?? 0);

        $tenant = new Tenant([
            'name' => $data['name'],
            'slug' => $slug,
            'domain' => $domain,
            'database' => filled($data['database'] ?? null) ? trim((string) $data['database']) : $this->defaultDatabaseName($slug),
            'db_host' => filled($data['db_host'] ?? null) ? trim((string) $data['db_host']) : null,
            'db_port' => filled($data['db_port'] ?? null) ? (int) $data['db_port'] : null,
            'db_username' => filled($data['db_username'] ?? null) ? trim((string) $data['db_username']) : null,
            'db_password' => filled($data['db_password'] ?? null) ? (string) $data['db_password'] : null,
            'customer_id' => $data['customer_id'] ?? null,
            'plan_id' => $plan?->id,
            'billing_cycle' => ($data['billing_cycle'] ?? 'monthly') === 'yearly' ? 'yearly' : 'monthly',
            'status' => $trialDays > 0 ? 'trial' : 'active',
            'trial_ends_at' => $trialDays > 0 ? today()->addDays($trialDays) : null,
            'notes' => $data['notes'] ?? null,
        ]);

        $createdDatabase = $this->prepareDatabase($tenant, (bool) ($data['use_existing_database'] ?? false));
        $tenant->save();

        $admin = null;
        $resetUrl = null;

        try {
            $tenant->execute(function () use ($tenant, $plan, $data, &$admin, &$resetUrl) {
                if (Artisan::call('migrate', ['--database' => $this->tenantConnection(), '--force' => true]) !== 0) {
                    throw new RuntimeException('Migracje nie powiodły się: '.trim(Artisan::output()));
                }

                // Przykładowe treści przed ustawieniami planu: seeder ustawia własną nazwę witryny i moduły.
                if (! empty($data['demo_content']) && ! app()->isProduction()) {
                    Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
                }

                $this->configureSite($tenant, $plan);

                if (filled($data['admin_email'] ?? null)) {
                    [$admin, $resetUrl] = $this->createAdmin($tenant, (string) (($data['admin_name'] ?? null) ?: $data['admin_email']), (string) $data['admin_email']);
                }
            });
        } catch (\Throwable $e) {
            $this->rollback($tenant, $createdDatabase);

            throw $e;
        }

        foreach ($tenant->storagePaths() as $path) {
            File::ensureDirectoryExists($path, 0775);
        }

        Activity::record('tenant.created', "Założono instalację {$tenant->slug}", $tenant, array_filter([
            'plan' => $plan?->key,
            'database' => $tenant->databaseSummary(),
        ]));

        if ($admin && ! empty($data['send_welcome'])) {
            Mail::to($admin->email)->send(new TenantWelcomeMail($tenant, (string) $admin->name, $resetUrl));
            Activity::record('tenant.welcome_sent', "Wysłano e-mail powitalny do {$admin->email}", $tenant);
        }

        return ['tenant' => $tenant->fresh(), 'admin' => $admin, 'reset_url' => $resetUrl];
    }

    /** Trwałe usunięcie instalacji z archiwum: baza, pliki i rekord (płatności zostają w historii). */
    public function purge(Tenant $tenant): void
    {
        if (! $tenant->isArchived()) {
            throw new RuntimeException('Najpierw przenieś instalację do archiwum.');
        }

        DB::purge($this->tenantConnection());
        $this->dropDatabase($tenant);

        foreach ($tenant->storagePaths() as $path) {
            File::deleteDirectory($path);
        }

        Payment::query()->where('tenant_id', $tenant->getKey())->update(['tenant_id' => null]);
        Activity::record('tenant.purged', "Usunięto trwale instalację {$tenant->slug} ({$tenant->name})", null, ['database' => $tenant->databaseSummary()]);
        $tenant->delete();
    }

    public function defaultDatabaseName(string $slug): string
    {
        $name = 'sektorcms_'.str_replace('-', '_', $slug);

        if ($this->driverFor([]) === 'sqlite') {
            return rtrim((string) config('sektorcms.sqlite_directory'), '/').'/'.$name.'.sqlite';
        }

        return $name;
    }

    public function tenantConnection(): string
    {
        return config('multitenancy.tenant_database_connection_name') ?: 'tenant';
    }

    /** @return bool czy baza została założona teraz (wtedy po błędzie ją usuwamy) */
    private function prepareDatabase(Tenant $tenant, bool $useExisting): bool
    {
        $config = $tenant->connectionConfig((array) config('database.connections.'.$this->tenantConnection()));
        $database = (string) $config['database'];

        if ($this->driverFor($config) === 'sqlite') {
            $exists = is_file($database) && filesize($database) > 0;

            if ($exists && ! $useExisting) {
                throw new RuntimeException("Plik bazy {$database} już istnieje.");
            }

            if ($exists && $this->sqliteHasTables($database)) {
                throw new RuntimeException('Wskazana baza nie jest pusta.');
            }

            if (! is_file($database)) {
                File::ensureDirectoryExists(dirname($database), 0775);
                touch($database);

                return true;
            }

            return false;
        }

        $this->assertMysqlName($database);
        $server = $this->serverConnection($config);

        try {
            $exists = DB::connection($server)->table('SCHEMATA')->where('SCHEMA_NAME', $database)->exists();

            if ($exists) {
                if (! $useExisting) {
                    throw new RuntimeException("Baza {$database} już istnieje. Zaznacz „Użyj istniejącej pustej bazy”, jeśli ma być użyta.");
                }

                $tables = DB::connection($server)->table('TABLES')->where('TABLE_SCHEMA', $database)->count();

                if ($tables > 0) {
                    throw new RuntimeException("Baza {$database} nie jest pusta (tabel: {$tables}).");
                }

                return false;
            }

            if ($useExisting) {
                throw new RuntimeException("Baza {$database} nie istnieje na tym serwerze.");
            }

            DB::connection($server)->statement("CREATE DATABASE `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            return true;
        } finally {
            DB::purge($server);
        }
    }

    private function dropDatabase(Tenant $tenant): void
    {
        $config = $tenant->connectionConfig((array) config('database.connections.'.$this->tenantConnection()));
        $database = (string) $config['database'];

        if ($this->driverFor($config) === 'sqlite') {
            if (is_file($database)) {
                unlink($database);
            }

            return;
        }

        $this->assertMysqlName($database);
        $server = $this->serverConnection($config);

        try {
            DB::connection($server)->statement("DROP DATABASE IF EXISTS `{$database}`");
        } finally {
            DB::purge($server);
        }
    }

    private function rollback(Tenant $tenant, bool $dropDatabase): void
    {
        DB::purge($this->tenantConnection());

        try {
            if ($dropDatabase) {
                $this->dropDatabase($tenant);
            }
        } catch (\Throwable $e) {
            report($e);
        }

        if ($tenant->exists) {
            $tenant->delete();
        }
    }

    private function configureSite(Tenant $tenant, ?Plan $plan): void
    {
        $modules = array_keys(SiteSetting::MODULES);
        $features = $plan?->featureList();
        $pro = $plan?->edition === Edition::PRO;

        $disabled = array_filter($modules, function (string $module) use ($pro, $features) {
            if (Edition::isFeerOnly($module)) {
                return true;
            }

            if (! Edition::isPaid($module)) {
                return false;
            }

            return ! $pro || ($features !== null && ! in_array($module, $features, true));
        });

        $settings = SiteSetting::query()->orderBy('id')->first() ?? new SiteSetting;
        $settings->fill([
            'site_name' => $tenant->name,
            'disabled_modules' => array_values($disabled),
        ])->save();
    }

    /** @return array{0: User, 1: string} */
    private function createAdmin(Tenant $tenant, string $name, string $email): array
    {
        $user = User::query()->where('email', $email)->first() ?? new User;
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make(Str::password(32)),
            'role' => User::ROLE_ADMIN,
            'local_login_allowed' => true,
            'email_verified_at' => now(),
        ])->save();

        $token = Password::broker()->createToken($user);

        return [$user, $tenant->url().'/reset-password/'.$token.'?email='.urlencode($email)];
    }

    private function driverFor(array $config): string
    {
        return (string) ($config['driver'] ?? config('database.connections.'.$this->tenantConnection().'.driver', 'mysql'));
    }

    private function assertMysqlName(string $database): void
    {
        if (! preg_match('/^[A-Za-z0-9_]{1,64}$/', $database)) {
            throw new RuntimeException('Nazwa bazy może mieć tylko litery, cyfry i podkreślenia (do 64 znaków).');
        }
    }

    /** Połączenie z serwerem bazy instalacji bez wybranej bazy (information_schema) — do zakładania i usuwania. */
    private function serverConnection(array $config): string
    {
        $name = 'sektorcms_server';
        config(["database.connections.{$name}" => array_merge($config, ['database' => 'information_schema'])]);
        DB::purge($name);

        return $name;
    }

    private function sqliteHasTables(string $path): bool
    {
        $pdo = new \PDO('sqlite:'.$path);

        return (int) $pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table'")->fetchColumn() > 0;
    }
}
