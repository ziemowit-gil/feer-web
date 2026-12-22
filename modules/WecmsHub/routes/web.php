<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\WecmsHub\Http\Controllers\HubController;
use Modules\WecmsHub\Http\Controllers\DemoController;
use Modules\WecmsHub\Http\Controllers\SsoController;
use Modules\WecmsHub\Http\Controllers\SyncNowController;

Route::middleware(['web', 'auth', 'verified', '2fa', 'admin-site', 'admin'])
    ->prefix(config('app.admin_prefix', 'admin').'/licencje-i-platnosci')
    ->name('admin.wecms-hub.')
    ->group(function (): void {
        Route::get('/', [HubController::class, 'index'])->name('index');
        Route::post('polacz', [HubController::class, 'connect'])->name('connect');
        Route::post('rozlacz', [HubController::class, 'disconnect'])->name('disconnect');
        Route::post('odswiez', [HubController::class, 'sync'])->name('sync');
        Route::post('samodzielna', [HubController::class, 'selfAdmin'])->name('self-admin');
        Route::post('przywroc-dostep', [HubController::class, 'restoreAccess'])->name('restore-access');
        Route::post('zamow', [HubController::class, 'order'])->middleware('throttle:10,1')->name('order');
    });

// Logowanie administratora z usługi weCMS (link jednorazowy). Bez tokenu witryny zawsze 403.
Route::middleware(['web', 'throttle:20,1'])->get('wecms-hub/sso', SsoController::class)->name('wecms-hub.sso');

// Synchronizacja na prośbę usługi (podpisany link jednorazowy).
Route::middleware(['throttle:20,1'])->get('wecms-hub/sync-now', SyncNowController::class)->name('wecms-hub.sync-now');

// Wersja demo: wejście po wpisaniu loginu i hasła (strona „To jest wersja demo”).
Route::middleware(['web', 'throttle:10,1'])->post('wersja-demo', DemoController::class)->name('wecms-hub.demo');
