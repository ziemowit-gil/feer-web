<?php

namespace App\Providers;

use App\Http\Controllers\DemoPanelController;
use App\Http\Middleware\DemoReadOnly;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/** Ogólnodostępne demo: trasa /demo-panel i blokada zapisu dla wszystkich żądań (także API i MCP). */
class DemoServiceProvider extends ServiceProvider
{
    public function boot(Kernel $kernel): void
    {
        $kernel->pushMiddleware(DemoReadOnly::class);

        if (! $this->app->routesAreCached()) {
            Route::middleware(['web', 'throttle:30,1'])->get('/demo-panel', DemoPanelController::class)->name('demo.panel');
        }
    }
}
