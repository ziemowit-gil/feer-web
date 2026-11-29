<?php

declare(strict_types=1);

namespace Modules\Donations\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Modules\Donations\Console\ChargeRecurringDonations;
use Modules\Donations\Console\CheckDonationsLicense;
use Modules\Donations\Console\NotifyExpiringCards;
use Modules\Donations\Gateways\GatewayFactory;
use Modules\Donations\Services\DonationLicenseService;

/**
 * Moduł Darowizny i zbiórki. Rejestrowany przez ModuleManager tylko, gdy moduł jest aktywny
 * (Instalacja modułów), więc trasy, harmonogram i migracje nie istnieją w instalacjach bez niego.
 */
final class DonationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Scalanie rekurencyjne: nadpisanie jednego klucza (np. donations.license.key) nie kasuje reszty sekcji.
        if (! $this->app->configurationIsCached()) {
            $this->app['config']->set('donations', array_replace_recursive(require __DIR__ . '/../config/donations.php', (array) $this->app['config']->get('donations', [])));
        }
        $this->app->singleton(DonationLicenseService::class);
        $this->app->singleton(GatewayFactory::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'donations');
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'donations');
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');

        // Bloki modułu w edytorze blokowym i wstawki [zbiorka…] na stronach CMS.
        \Modules\Donations\Support\ModuleBlocks::register();

        // Pasek zbiórki na stronie głównej / wszystkich stronach (Ustawienia modułu → Pasek zbiórki).
        // W jądrze HTTP (nie tylko w routerze): jądro przy obsłudze żądania nadpisuje grupy routera swoimi.
        $kernel = $this->app->make(\Illuminate\Contracts\Http\Kernel::class);
        if (method_exists($kernel, 'appendMiddlewareToGroup')) {
            $kernel->appendMiddlewareToGroup('web', \Modules\Donations\Http\Middleware\InjectCampaignBar::class);
        }
        $this->app['router']->pushMiddlewareToGroup('web', \Modules\Donations\Http\Middleware\InjectCampaignBar::class);

        if ($this->app->runningInConsole()) {
            $this->commands([ChargeRecurringDonations::class, NotifyExpiringCards::class, CheckDonationsLicense::class]);

            $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
                $schedule->command('donations:charge-recurring')->hourly()->withoutOverlapping();
                $schedule->command('donations:notify-expiring-cards')->dailyAt('09:30');
                $schedule->command('donations:license-check')->twiceDaily(4, 16);
            });
        }
    }
}
