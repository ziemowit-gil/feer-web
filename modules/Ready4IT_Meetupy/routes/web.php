<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Ready4IT_Meetupy\Http\Controllers\Admin\MeetupController;
use Modules\Ready4IT_Meetupy\Http\Controllers\Admin\RegistrationController;
use Modules\Ready4IT_Meetupy\Http\Controllers\SignupController;

Route::middleware('web')->group(function (): void {
    Route::middleware('module:events')->group(function (): void {
        Route::post('/wydarzenia/{event:slug}/zapis', [SignupController::class, 'store'])->name('meetupy.signup')->middleware('throttle:6,1');
        Route::get('/wydarzenia/{event:slug}/kalendarz.ics', [SignupController::class, 'calendar'])->name('meetupy.ics');
    });

    // Link z wiadomości (podpisany) działa także po wyłączeniu modułu wydarzeń: wypis musi być zawsze możliwy.
    Route::middleware('signed')->group(function (): void {
        Route::get('/meetup/zapis/{registration:uuid}', [SignupController::class, 'manage'])->name('meetupy.manage');
        Route::post('/meetup/zapis/{registration:uuid}/wypis', [SignupController::class, 'cancel'])->name('meetupy.cancel')->middleware('throttle:10,1');
    });

    Route::middleware(['auth', 'verified', '2fa', 'admin-site', 'module:events', 'module-access:events'])
        ->prefix(config('app.admin_prefix', 'admin').'/meetupy')->name('admin.meetupy.')
        ->group(function (): void {
            Route::get('/', [MeetupController::class, 'index'])->name('index');
            Route::get('{event:slug}', [MeetupController::class, 'edit'])->name('edit');
            Route::put('{event:slug}', [MeetupController::class, 'update'])->name('update');
            Route::get('{event:slug}/zapisy', [RegistrationController::class, 'index'])->name('registrations');
            Route::get('{event:slug}/zapisy.csv', [RegistrationController::class, 'export'])->name('registrations.export');
            Route::delete('{event:slug}/zapisy', [RegistrationController::class, 'purge'])->name('registrations.purge');
            Route::post('{event:slug}/zapisy/{registration}/obecnosc', [RegistrationController::class, 'attendance'])->name('registrations.attendance');
            Route::post('{event:slug}/zapisy/{registration}/wypis', [RegistrationController::class, 'cancel'])->name('registrations.cancel');
            Route::delete('{event:slug}/zapisy/{registration}', [RegistrationController::class, 'destroy'])->name('registrations.destroy');
        });
});
