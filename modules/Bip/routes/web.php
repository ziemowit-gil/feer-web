<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
 * Trasy modułu BIP. Atrybut `module` stawia je przed trasami z routes/web.php (ModuleServiceProvider),
 * więc /bip/szukaj, /bip/dzial/… itd. nie zostaną wzięte za slug dokumentu (/bip/{bipSlug}).
 */
Route::group(['middleware' => ['web', 'module:bip'], 'module' => 'bip'], function (): void {
});
