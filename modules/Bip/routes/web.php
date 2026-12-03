<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Bip\Http\Controllers\Admin\BipArchiveController as AdminBipArchiveController;
use Modules\Bip\Http\Controllers\Admin\BipApprovalController;
use Modules\Bip\Http\Controllers\Admin\BipCategoryController as AdminBipCategoryController;
use Modules\Bip\Http\Controllers\Admin\BipEditorController;
use Modules\Bip\Http\Controllers\Admin\BipEventLogController;
use Modules\Bip\Http\Controllers\Admin\BipExportController;
use Modules\Bip\Http\Controllers\BipFeedController;
use Modules\Bip\Http\Controllers\BipArchiveController;
use Modules\Bip\Http\Controllers\BipCategoryController;
use Modules\Bip\Http\Controllers\BipSearchController;
use Modules\Bip\Http\Controllers\BipVersionController;

/*
 * Trasy modułu BIP. Atrybut `module` stawia je przed trasami z routes/web.php (ModuleServiceProvider),
 * więc /bip/szukaj, /bip/dzial/… itd. nie zostaną wzięte za slug dokumentu (/bip/{bipSlug}).
 */
Route::group(['middleware' => ['web', 'module:bip'], 'module' => 'bip'], function (): void {
    $prefix = trim((string) config('bip.path', 'bip'), '/') ?: 'bip';

    // ── Publiczne ─────────────────────────────────────────────────────────────
    Route::prefix($prefix)->name('bip.')->group(function (): void {
        Route::get('/rss.xml', BipFeedController::class)->name('feed');
        Route::get('/szukaj', [BipSearchController::class, 'index'])->name('search');
        Route::get('/archiwum', [BipArchiveController::class, 'index'])->name('archive');
        Route::get('/dzial/{categorySlug}', [BipCategoryController::class, 'show'])->name('category');
        Route::get('/{bipSlug}/wersje', [BipVersionController::class, 'index'])->name('versions');
        Route::get('/{bipSlug}/wersje/{revision}', [BipVersionController::class, 'show'])->whereNumber('revision')->name('version');
    });

    // ── Panel ─────────────────────────────────────────────────────────────────
    Route::middleware(['auth', 'verified', '2fa', 'admin-site', 'module-access:bip'])
        ->prefix(config('app.admin_prefix', 'admin'))
        ->name('admin.')
        ->group(function (): void {
            Route::resource('bip-dzialy', AdminBipCategoryController::class)
                ->parameters(['bip-dzialy' => 'category'])
                ->only(['index', 'store', 'edit', 'update', 'destroy']);
            Route::get('bip-akceptacja', [BipApprovalController::class, 'index'])->name('bip-akceptacja.index');
            Route::post('bip-akceptacja/{bipDocument}/zatwierdz', [BipApprovalController::class, 'approve'])->name('bip-akceptacja.approve');
            Route::post('bip-akceptacja/{bipDocument}/odrzuc', [BipApprovalController::class, 'reject'])->name('bip-akceptacja.reject');
            Route::get('bip-dziennik', [BipEventLogController::class, 'index'])->name('bip-dziennik.index');
            Route::get('bip-eksport', [BipExportController::class, 'index'])->name('bip-eksport.index');
            Route::post('bip-eksport', [BipExportController::class, 'download'])->name('bip-eksport.download');
            Route::get('bip-redaktorzy', [BipEditorController::class, 'index'])->name('bip-redaktorzy.index');
            Route::put('bip-redaktorzy/{user}', [BipEditorController::class, 'update'])->name('bip-redaktorzy.update');
            Route::patch('bip-dokumenty/{bipDocument}/z-archiwum', [AdminBipArchiveController::class, 'restore'])->name('bip-dokumenty.z-archiwum');
        });
});
