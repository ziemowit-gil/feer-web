<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\Edition;
use App\Support\LicenseValidator;
use App\Support\SuperAdminCertificate;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Throwable;

class InstallController extends Controller
{
    const STEPS = [
        'welcome'      => ['title' => 'Witamy',        'icon' => 'fa-house'],
        'edition'      => ['title' => 'Wersja',        'icon' => 'fa-tags'],
        'requirements' => ['title' => 'Wymagania',     'icon' => 'fa-list-check'],
        'configure'    => ['title' => 'Konfiguracja',  'icon' => 'fa-sliders'],
        'done'         => ['title' => 'Gotowe',         'icon' => 'fa-circle-check'],
    ];

    public function index()
    {
        $step = session('install_step', 'welcome');
        return $this->render($step);
    }

    /**
     * Jednorazowe pobranie certyfikatu .pfx wygenerowanego podczas instalacji.
     * Plik istnieje wyłącznie w sesji — po pobraniu jest z niej natychmiast usuwany.
     */
    public function downloadCertificate(Request $request): Response
    {
        $pfx = $request->session()->pull('install_pfx');
        $filename = $request->session()->pull('install_pfx_filename', 'super-admin.pfx');

        abort_if(! $pfx, 404);

        return response(base64_decode($pfx), 200, [
            'Content-Type' => 'application/x-pkcs12',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function post(Request $request)
    {
        $step = $request->input('_step', 'welcome');

        return match ($step) {
            'welcome'      => $this->handleWelcome($request),
            'edition'      => $this->handleEdition($request),
            'requirements' => $this->handleRequirements($request),
            'configure'    => $this->handleConfigure($request),
            'demo'         => $this->handleDemo($request),
            default        => redirect()->route('install.index'),
        };
    }

    // ─── Step handlers ───────────────────────────────────────────────────────

    private function handleWelcome(Request $request)
    {
        session(['install_step' => 'edition']);
        return redirect()->route('install.index');
    }

    private function handleEdition(Request $request)
    {
        $request->validate(['edition' => ['required', Rule::in([Edition::FREE, Edition::PRO])]]);

        session(['install_step' => 'requirements', 'install_edition' => $request->input('edition')]);

        return redirect()->route('install.index');
    }

    private function handleRequirements(Request $request)
    {
        $checks = $this->requirements();
        $failed = collect($checks)->where('pass', false)->count();

        if ($failed > 0) {
            session(['install_step' => 'requirements']);
            return redirect()->route('install.index')
                ->withErrors(['requirements' => 'Napraw błędy wymagań przed kontynuowaniem.']);
        }

        session(['install_step' => 'configure']);
        return redirect()->route('install.index');
    }

    private function handleConfigure(Request $request)
    {
        $chosenEdition = self::chosenEdition();
        $licenseKey = $chosenEdition === Edition::PRO ? trim((string) $request->input('license_key', '')) : '';

        // Wersja płatna: klucz wymagany (pomijane w trybie dev, gdy LICENSE_PUBLIC_KEY nie ustawiony).
        if ($chosenEdition === Edition::PRO && ! LicenseValidator::isDevMode()) {
            $licenseError = LicenseValidator::errorMessage(
                $licenseKey,
                $request->input('app_url', config('app.url'))
            );
            if ($licenseError) {
                return back()->withInput()->withErrors(['license_key' => $licenseError]);
            }
        }

        $edition = self::editionFromKey($chosenEdition, $licenseKey);
        $templateKeys = array_keys(SiteSetting::SITE_TEMPLATES);
        if ($edition === Edition::FREE) {
            $templateKeys = array_values(array_diff($templateKeys, self::paidTemplates()));
        }

        $request->validate([
            'db_type'          => ['required', 'in:sqlite,mysql'],
            'db_host'          => ['required_if:db_type,mysql', 'nullable', 'string'],
            'db_port'          => ['required_if:db_type,mysql', 'nullable', 'integer'],
            'db_name'          => ['required_if:db_type,mysql', 'nullable', 'string'],
            'db_user'          => ['required_if:db_type,mysql', 'nullable', 'string'],
            'db_pass'          => ['nullable', 'string'],
            'admin_name'       => ['required', 'string', 'max:100'],
            'admin_email'      => ['required', 'email'],
            'admin_password'   => ['required', 'confirmed', Password::min(8)],
            'site_name'        => ['required', 'string', 'max:120'],
            'site_tagline'     => ['nullable', 'string', 'max:200'],
            'site_template'    => ['required', Rule::in($templateKeys)],
            'modules'          => ['nullable', 'array'],
            'modules.*'        => ['string', 'in:'.implode(',', array_keys(SiteSetting::MODULES))],
            'super_admin_cert_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        foreach (SiteSetting::blockableOptionGroups() as $group => $options) {
            $request->validate([
                "allowed_{$group}" => ['nullable', 'array'],
                "allowed_{$group}.*" => ['string', 'in:'.implode(',', array_keys($options))],
            ]);
        }

        try {
            // 1. Klucz aplikacji
            if (empty(config('app.key'))) {
                Artisan::call('key:generate', ['--force' => true]);
            }

            // 2. Konfiguracja bazy danych
            if ($request->db_type === 'sqlite') {
                $dbPath = database_path('database.sqlite');
                if (! file_exists($dbPath)) {
                    touch($dbPath);
                }
                $this->setEnvValue('DB_CONNECTION', 'sqlite');
                $this->setEnvValue('DB_DATABASE', $dbPath);
            } else {
                $this->setEnvValue('DB_CONNECTION', 'mysql');
                $this->setEnvValue('DB_HOST', $request->db_host);
                $this->setEnvValue('DB_PORT', $request->db_port ?? '3306');
                $this->setEnvValue('DB_DATABASE', $request->db_name);
                $this->setEnvValue('DB_USERNAME', $request->db_user);
                $this->setEnvValue('DB_PASSWORD', $request->db_pass ?? '');
            }

            // Klucz licencji — z niego App\Support\Edition ustala edycję (darmowa/płatna).
            // W wersji bezpłatnej klucza nie zapisujemy — przejście na płatną to dopisanie LICENSE_KEY.
            if ($licenseKey !== '') {
                $this->setEnvValue('LICENSE_KEY', $licenseKey);
            }

            // 3. Migracje
            Artisan::call('migrate', ['--force' => true]);

            // 4. Konto admina
            $admin = User::create([
                'name'     => $request->admin_name,
                'email'    => $request->admin_email,
                'password' => Hash::make($request->admin_password),
                'role'     => 'admin',
            ]);

            // 4b. Certyfikat klienta (.pfx) dla głównego administratora — logowanie pod /super.
            // Serwer zapamiętuje wyłącznie odcisk certyfikatu; sam plik (z kluczem
            // prywatnym) trafia do wdrażającego jednorazowo, do pobrania na kroku "done".
            $certificate = SuperAdminCertificate::generate(
                $request->admin_email,
                $request->site_name,
                $request->string('super_admin_cert_password')->value()
            );
            $admin->forceFill([
                'is_super_admin' => true,
                'certificate_fingerprint' => $certificate['fingerprint'],
            ])->save();
            session([
                'install_pfx' => base64_encode($certificate['pfx']),
                'install_pfx_filename' => \Illuminate\Support\Str::slug($request->site_name).'-super-admin.pfx',
            ]);

            // 5. Moduły, dozwolone warianty (nagłówek/typy podstron/kontakt) i ustawienia serwisu
            $enabledModules = $request->input('modules', array_keys(SiteSetting::MODULES));
            if ($edition === Edition::FREE) {
                $enabledModules = array_values(array_diff($enabledModules, self::paidModules()));
            }
            $enabledModules = array_values(array_diff($enabledModules, self::feerOnly()));
            $disabledModules = array_values(array_diff(array_keys(SiteSetting::MODULES), $enabledModules));

            $blockedOptions = [];
            foreach (SiteSetting::blockableOptionGroups() as $group => $options) {
                $allowed = $request->input("allowed_{$group}", array_keys($options));
                $blockedOptions[$group] = array_values(array_diff(array_keys($options), $allowed));
            }

            $settings = SiteSetting::first() ?? new SiteSetting();
            $settings->fill([
                'site_name'     => $request->site_name,
                'tagline'       => $request->site_tagline,
                'site_template' => $request->site_template,
                'disabled_modules' => $disabledModules,
                'blocked_options' => $blockedOptions,
            ])->save();

            // 6. Dane demonstracyjne (opcjonalne)
            if ($request->boolean('seed_demo')) {
                Artisan::call('db:seed', ['--class' => 'DemoSeeder', '--force' => true]);
            }

            // 7. Plik blokady
            file_put_contents(
                storage_path('app/installed.lock'),
                date('c')
            );

            Artisan::call('config:clear');
            Artisan::call('view:clear');

            session([
                'install_step' => 'done',
                'install_error' => null,
                'install_demo_seeded' => $request->boolean('seed_demo'),
                'install_edition_result' => $edition,
            ]);
            return redirect()->route('install.index');

        } catch (Throwable $e) {
            return redirect()->route('install.index')
                ->withErrors(['install' => $e->getMessage()]);
        }
    }

    private function handleDemo(Request $request)
    {
        try {
            Artisan::call('db:seed', [
                '--class' => 'DemoSeeder',
                '--force' => true,
            ]);
        } catch (Throwable $e) {
            return redirect()->route('install.index')
                ->withErrors(['demo' => $e->getMessage()]);
        }

        return redirect()->route('install.index')->with('demo_done', true);
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    /** Wersja wybrana na kroku „Wersja” (domyślnie płatna — jak przed wprowadzeniem wyboru). */
    public static function chosenEdition(): string
    {
        return session('install_edition') === Edition::FREE ? Edition::FREE : Edition::PRO;
    }

    /** Klucz z polem „x” = free daje wersję bezpłatną, mimo wyboru płatnej. */
    private static function editionFromKey(string $chosen, string $licenseKey): string
    {
        if ($chosen === Edition::FREE) {
            return Edition::FREE;
        }

        $payload = $licenseKey !== '' ? LicenseValidator::validate($licenseKey) : null;

        return ($payload['x'] ?? null) === Edition::FREE ? Edition::FREE : Edition::PRO;
    }

    /** @return list<string> moduły z SiteSetting::MODULES, które są funkcją płatną */
    public static function paidModules(): array
    {
        return array_values(array_filter(array_keys(SiteSetting::MODULES), fn ($m) => Edition::isPaid($m)));
    }

    /** @return list<string> rozwiązania tylko dla FEER — w instalatorze ukryte i wyłączone (poza instalacją FEER) */
    public static function feerOnly(): array
    {
        return Edition::isFeerInstall() ? [] : array_values((array) config('editions.feer_only', []));
    }

    /** @return array<string, string> funkcje płatne do pokazania w kreatorze (bez rozwiązań tylko dla FEER) */
    public static function paidFeatureLabels(): array
    {
        return array_diff_key((array) config('editions.features', []), array_flip(self::feerOnly()));
    }

    /** @return list<string> */
    public static function paidTemplates(): array
    {
        return (array) config('editions.paid_templates', []);
    }

    private function render(string $step)
    {
        $steps        = self::STEPS;
        $stepKeys     = array_keys($steps);
        $currentIdx   = array_search($step, $stepKeys);
        $requirements = $step === 'requirements' ? $this->requirements() : null;
        $demoMode     = (bool) request()->query('demo', session('install_demo_mode', false));
        $demoSeeded   = session('install_demo_seeded', false);

        if ($demoMode) {
            session(['install_demo_mode' => true]);
        }

        return view('install.wizard', compact(
            'step', 'steps', 'stepKeys', 'currentIdx', 'requirements', 'demoMode', 'demoSeeded'
        ));
    }

    private function requirements(): array
    {
        return [
            ['label' => 'PHP ≥ 8.3',             'pass' => version_compare(PHP_VERSION, '8.3.0', '>='), 'detail' => PHP_VERSION],
            ['label' => 'Rozszerzenie PDO',       'pass' => extension_loaded('pdo'),         'detail' => null],
            ['label' => 'PDO SQLite',             'pass' => extension_loaded('pdo_sqlite'),   'detail' => null],
            ['label' => 'OpenSSL',                'pass' => extension_loaded('openssl'),      'detail' => null],
            ['label' => 'Mbstring',               'pass' => extension_loaded('mbstring'),     'detail' => null],
            ['label' => 'Tokenizer',              'pass' => extension_loaded('tokenizer'),    'detail' => null],
            ['label' => 'XML',                    'pass' => extension_loaded('xml'),          'detail' => null],
            ['label' => 'Fileinfo',               'pass' => extension_loaded('fileinfo'),     'detail' => null],
            ['label' => 'GD lub Imagick',         'pass' => extension_loaded('gd') || extension_loaded('imagick'), 'detail' => null],
            ['label' => 'storage/ zapisywalny',   'pass' => is_writable(storage_path()),      'detail' => storage_path()],
            ['label' => 'bootstrap/cache/ zapis', 'pass' => is_writable(base_path('bootstrap/cache')), 'detail' => null],
            ['label' => '.env zapisywalny',        'pass' => is_writable(base_path('.env')),  'detail' => null],
        ];
    }

    private function setEnvValue(string $key, string $value): void
    {
        $envPath = base_path('.env');
        $content = file_get_contents($envPath);

        if (preg_match("/^{$key}=.*/m", $content)) {
            $content = preg_replace("/^{$key}=.*/m", "{$key}={$value}", $content);
        } else {
            $content .= PHP_EOL . "{$key}={$value}";
        }

        file_put_contents($envPath, $content);

        // Odśwież runtime
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}
