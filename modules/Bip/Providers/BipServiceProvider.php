<?php

declare(strict_types=1);

namespace Modules\Bip\Providers;

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Support\ServiceProvider;
use Modules\Bip\Http\Middleware\EnsureBipActive;

/**
 * Moduł BIP (Biuletyn Informacji Publicznej), zbudowany jak moduł bloga: własna konfiguracja, widoki `bip::`,
 * trasy (z pierwszeństwem przed catch-allem stron), kontrolery publiczne i panelu, polecenia.
 * Podstawowe trasy /bip, /bip/rejestr-zmian, /bip/{dokument} i model App\Models\BipDocument są w aplikacji.
 */
final class BipServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/bip-module.php', 'bip-module');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'bip');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        if ($this->app->runningInConsole()) {
            $this->commands([\Modules\Bip\Console\ExportBipCommand::class]);
        }

        // „Uruchom BIP podmiotu” z panelu usługi weCMS — sprawdzane dla wszystkich tras BIP, także tych z routes/web.php.
        $kernel = $this->app->make(HttpKernel::class);
        if ($kernel instanceof \Illuminate\Foundation\Http\Kernel) {
            $kernel->appendMiddlewareToGroup('web', EnsureBipActive::class);
        }
    }
}
