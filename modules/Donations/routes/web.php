<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Donations\Http\Controllers\Admin;
use Modules\Donations\Http\Controllers\Public\DonationController;
use Modules\Donations\Http\Controllers\Public\ManageController;
use Modules\Donations\Http\Middleware\EnsureDonationsAccess;

Route::middleware('web')->group(function (): void {
    // ── Publiczne ─────────────────────────────────────────────────────────────
    Route::prefix('wesprzyj')->name('donations.')->group(function (): void {
        // Samoobsługa wpłat cyklicznych (stałe adresy przed {campaign}).
        Route::get('moje-wplaty', [ManageController::class, 'requestForm'])->name('manage.request');
        Route::post('moje-wplaty', [ManageController::class, 'sendLink'])->name('manage.send')->middleware('throttle:5,10');
        Route::get('moje-wplaty/{donor}', [ManageController::class, 'show'])->name('manage')->middleware('signed');
        Route::post('moje-wplaty/subskrypcja/{subscription:uuid}/anuluj', [ManageController::class, 'cancel'])->name('manage.cancel');
        Route::post('moje-wplaty/subskrypcja/{subscription:uuid}/kwota', [ManageController::class, 'amount'])->name('manage.amount');
        Route::post('moje-wplaty/subskrypcja/{subscription:uuid}/karta', [ManageController::class, 'card'])->name('manage.card');

        Route::get('platnosc/{uuid}/symulator', [\Modules\Donations\Http\Controllers\Public\TestPaymentController::class, 'show'])->name('test.show')->whereUuid('uuid');
        Route::post('platnosc/{uuid}/symulator', [\Modules\Donations\Http\Controllers\Public\TestPaymentController::class, 'decide'])->name('test.decide')->whereUuid('uuid')->middleware('throttle:20,1');
        Route::get('platnosc/{uuid}', [DonationController::class, 'return'])->name('return')->whereUuid('uuid');
        Route::get('platnosc/{uuid}/status', [DonationController::class, 'status'])->name('status')->whereUuid('uuid')->middleware('throttle:90,1');

        Route::get('{campaign}', [DonationController::class, 'show'])->name('show');
        Route::post('{campaign}', [DonationController::class, 'store'])->name('store')->middleware('throttle:10,1');
    });

    // ── Panel ──────────────────────────────────────────────────────────────────
    // Administrator albo użytkownik z dostępem nadanym w module (ModuleAccess), niezależnie od roli.
    Route::middleware(['auth', 'verified', '2fa', 'admin-site', EnsureDonationsAccess::class])
        ->prefix(config('app.admin_prefix', 'admin') . '/zbiorki-online')
        ->name('admin.donations_module.')
        ->group(function (): void {
            Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

            Route::resource('kampanie', Admin\CampaignController::class)->parameters(['kampanie' => 'campaign'])->names('campaigns')->except('show');
            Route::post('kampanie/{campaign}/zewnetrzne', [Admin\ExternalContributionController::class, 'store'])->name('external.store');
            Route::post('kampanie/{campaign}/zewnetrzne/import', [Admin\ExternalContributionController::class, 'import'])->name('external.import');
            Route::delete('kampanie/{campaign}/zewnetrzne/{contribution}', [Admin\ExternalContributionController::class, 'destroy'])->name('external.destroy');

            Route::get('wplaty', [Admin\PaymentController::class, 'index'])->name('payments.index');
            Route::get('wplaty/eksport/{format}', [Admin\PaymentController::class, 'export'])->name('payments.export')->whereIn('format', ['csv', 'xlsx']);
            Route::get('wplaty/{payment}', [Admin\PaymentController::class, 'show'])->name('payments.show');
            Route::get('wplaty/{payment}/pdf', [Admin\PaymentController::class, 'pdf'])->name('payments.pdf');
            Route::post('wplaty/{payment}/status', [Admin\PaymentController::class, 'status'])->name('payments.status');

            Route::get('subskrypcje', [Admin\SubscriptionController::class, 'index'])->name('subscriptions.index');
            Route::post('subskrypcje/{subscription}/anuluj', [Admin\SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');

            Route::get('bramki', [Admin\GatewayController::class, 'index'])->name('gateways.index');
            Route::put('bramki/testowy-dostawca', [Admin\GatewayController::class, 'testProvider'])->name('gateways.test_provider');
            Route::put('bramki/{code}', [Admin\GatewayController::class, 'update'])->name('gateways.update')->whereIn('code', ['payu', 'tpay', 'p24']);
            Route::post('bramki/{code}/test', [Admin\GatewayController::class, 'test'])->name('gateways.test')->whereIn('code', ['payu', 'tpay', 'p24']);

            Route::resource('rachunki', Admin\BankAccountController::class)->parameters(['rachunki' => 'account'])->except('show');

            Route::get('tresc/{owner}/{locale}', [Admin\BlockContentController::class, 'edit'])->name('content.edit')
                ->where('owner', 'thanks|manage|campaign:[0-9]+')->whereIn('locale', ['pl', 'en', 'uk']);
            Route::post('tryb-testowy/usun', [Admin\SettingsController::class, 'purgeTest'])->name('settings.purge_test');

            Route::get('teksty', [Admin\TextController::class, 'edit'])->name('texts.edit');
            Route::put('teksty', [Admin\TextController::class, 'update'])->name('texts.update');

            Route::get('ustawienia', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('ustawienia', [Admin\SettingsController::class, 'update'])->name('settings.update');
            Route::post('ustawienia/licencja', [Admin\SettingsController::class, 'checkLicense'])->name('settings.license');
            // Nadawanie dostępu — tylko administrator (osoba z dostępem nie nadaje go dalej).
            Route::put('ustawienia/plan', [Admin\SettingsController::class, 'plan'])->name('settings.plan')->middleware('admin');
            Route::put('ustawienia/dostep', [Admin\SettingsController::class, 'access'])->name('settings.access')->middleware('admin');
        });
});
