<?php

namespace App\Providers;

use App\Http\Middleware\EnsureCmsAjaxRequest;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Makro Route::cmsAjax($uri, Kontroler::class): punkt wejścia handlerów `on…` kontrolera z traitem
 * App\Http\Concerns\HandlesCmsAjax (silnik data-request, resources/js/wecms-ajax.js).
 */
class CmsAjaxServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::macro('cmsAjax', function (string $uri, string $controller) {
            return Route::post($uri, [$controller, 'cmsAjax'])->middleware(EnsureCmsAjaxRequest::class);
        });
    }
}
