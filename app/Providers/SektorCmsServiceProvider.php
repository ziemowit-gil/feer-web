<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Trasy SektorCMS z wieloma instalacjami: panel na domenie centralnej i logowanie z panelu do instalacji.
 * Rejestrowane przed routes/web.php (ten provider startuje przed providerem tras), bo trasy CMS w rodzaju
 * /{strona}/logowanie przejęłyby /panel/logowanie.
 */
class SektorCmsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(\App\SaaS\Ksef\KsefGateway::class, \App\SaaS\Ksef\KsefClientGateway::class);
    }

    public function boot(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::group([], base_path('routes/saas.php'));
    }
}
