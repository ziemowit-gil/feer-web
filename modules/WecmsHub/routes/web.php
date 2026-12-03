<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\WecmsHub\Http\Controllers\HubController;

Route::middleware(['web', 'auth', 'verified', '2fa', 'admin-site', 'admin'])
    ->prefix(config('app.admin_prefix', 'admin').'/licencje-i-platnosci')
    ->name('admin.wecms-hub.')
    ->group(function (): void {
        Route::get('/', [HubController::class, 'index'])->name('index');
        Route::post('polacz', [HubController::class, 'connect'])->name('connect');
        Route::post('rozlacz', [HubController::class, 'disconnect'])->name('disconnect');
        Route::post('odswiez', [HubController::class, 'sync'])->name('sync');
        Route::post('zamow', [HubController::class, 'order'])->middleware('throttle:10,1')->name('order');
    });
