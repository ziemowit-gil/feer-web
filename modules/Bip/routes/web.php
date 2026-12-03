<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Bip\Http\Controllers\BipVersionController;

/*
 * Trasy modułu BIP. Atrybut `module` stawia je przed trasami z routes/web.php (ModuleServiceProvider),
 * więc /bip/szukaj, /bip/dzial/… itd. nie zostaną wzięte za slug dokumentu (/bip/{bipSlug}).
 */
Route::group(['middleware' => ['web', 'module:bip'], 'module' => 'bip'], function (): void {
    $prefix = trim((string) config('bip.path', 'bip'), '/') ?: 'bip';

    Route::prefix($prefix)->name('bip.')->group(function (): void {
        Route::get('/{bipSlug}/wersje', [BipVersionController::class, 'index'])->name('versions');
        Route::get('/{bipSlug}/wersje/{revision}', [BipVersionController::class, 'show'])->whereNumber('revision')->name('version');
    });
});
