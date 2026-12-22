<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Ready4IT_ReadyTeam\Http\Controllers\Admin\TeamController as AdminTeamController;
use Modules\Ready4IT_ReadyTeam\Http\Controllers\TeamController;

Route::middleware('web')->group(function (): void {
    Route::get('/readyteam', TeamController::class)->name('readyteam.index');

    Route::middleware(['auth', 'verified', '2fa', 'admin-site', 'module:pages', 'module-access:pages'])
        ->prefix(config('app.admin_prefix', 'admin').'/readyteam')->name('admin.readyteam.')
        ->group(function (): void {
            Route::get('/', [AdminTeamController::class, 'index'])->name('index');
            Route::put('grupy', [AdminTeamController::class, 'groups'])->name('groups');
            Route::get('dodaj', [AdminTeamController::class, 'create'])->name('create');
            Route::post('/', [AdminTeamController::class, 'store'])->name('store');
            Route::get('{member}', [AdminTeamController::class, 'edit'])->name('edit')->whereNumber('member');
            Route::put('{member}', [AdminTeamController::class, 'update'])->name('update')->whereNumber('member');
            Route::delete('{member}', [AdminTeamController::class, 'destroy'])->name('destroy')->whereNumber('member');
        });
});
