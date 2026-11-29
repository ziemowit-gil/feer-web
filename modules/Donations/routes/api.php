<?php

declare(strict_types=1);

use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Modules\Donations\Http\Controllers\Public\WebhookController;

// Powiadomienia operatorów (IPN). Bez grupy `web`: bez sesji, ciasteczek i CSRF — podpis weryfikuje adapter bramki.
Route::post('api/donations/webhook/{gateway}', WebhookController::class)
    ->whereIn('gateway', ['payu', 'tpay', 'p24'])
    ->middleware([SubstituteBindings::class, 'throttle:240,1'])
    ->name('donations.webhook');
