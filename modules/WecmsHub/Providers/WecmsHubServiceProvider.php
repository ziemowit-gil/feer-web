<?php

declare(strict_types=1);

namespace Modules\WecmsHub\Providers;

use App\Support\Edition;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Modules\WecmsHub\Console\SyncCommand;
use Modules\WecmsHub\Support\HubState;
use Throwable;

/**
 * Moduł „Licencje i płatności (weCMS)”: połączenie instalacji z usługą weCMS (cmslicense.feer.org.pl).
 *
 * Klucze z usługi stosujemy tylko wtedy, gdy instalacja nie ma własnych w .env (LICENSE_KEY,
 * LICENSE_PUBLIC_KEY, DONATIONS_LICENSE_KEY) — .env zawsze wygrywa. Klucz WCMS dalej przechodzi przez
 * LicenseValidator (podpis, domena, termin), a klucz Darowizn przez DonationLicenseService.
 */
class WecmsHubServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/wecms-hub.php', 'wecms-hub');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'wecms-hub');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        // Wersja demo (login i hasło na stronie zamiast HTTP Basic) — działa tylko, gdy są ustawione dane.
        // Przez jądro HTTP, nie router: jądro przy synchronizacji nadpisuje grupy routera (jak w module Blog).
        $kernel = $this->app->make(\Illuminate\Contracts\Http\Kernel::class);
        if ($kernel instanceof \Illuminate\Foundation\Http\Kernel) {
            $kernel->appendMiddlewareToGroup('web', \Modules\WecmsHub\Http\Middleware\DemoGateMiddleware::class);
        }

        if (config('wecms-hub.apply_keys')) {
            $this->applyKeys();
        }
        $this->applyDemoBar();

        if ($this->app->runningInConsole()) {
            $this->commands([SyncCommand::class]);
            $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
                $schedule->command('wecms-hub:sync')->dailyAt('05:40')->withoutOverlapping();
            });
        }
    }

    /** Napis paska „Wersja demo” z panelu cmslicense (snapshot demo.bar) ma pierwszeństwo przed APP_PREVIEW_BAR; pusty = bez paska. */
    private function applyDemoBar(): void
    {
        try {
            $demo = (HubState::snapshot() ?? [])['demo'] ?? null;
        } catch (Throwable) {
            return;
        }
        if (is_array($demo) && array_key_exists('bar', $demo)) {
            config(['app.preview_bar' => filled($demo['bar']) ? (string) $demo['bar'] : null]);
        }
    }

    private function applyKeys(): void
    {
        try {
            $snapshot = HubState::snapshot();
        } catch (Throwable) {
            return;
        }
        if (! $snapshot) {
            return;
        }

        $license = $snapshot['license'] ?? null;
        if (is_array($license) && ! empty($license['key']) && blank(config('editions.license_key'))) {
            config(['editions.license_key' => (string) $license['key']]);
            if (blank(config('license.public_key')) && ! empty($license['public_key'])) {
                config(['license.public_key' => (string) $license['public_key']]);
            }
            Edition::flush();
        }

        $donationsKey = $snapshot['module_keys']['donations'] ?? null;
        if ($donationsKey && blank(config('donations.license.key'))) {
            config(['donations.license.key' => (string) $donationsKey]);
            // Darowizny sprawdzają klucz w tej samej usłudze, jeśli nie wskazano innej.
            if (blank(env('DONATIONS_LICENSE_URL'))) {
                config(['donations.license.check_url' => config('wecms-hub.url').'/api/v1/modules/donations/check']);
            }
        }
    }
}
