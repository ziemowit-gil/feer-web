<?php

declare(strict_types=1);

namespace Modules\TechnicalPages\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\TechnicalPages\Support\Registry;

/**
 * Moduł „Strony techniczne”: widoki (grupa w drzewie Stron, opis nad listą) i ochrona stron technicznych
 * przed publikacją, zmianą ustawień i usunięciem (Page::saving / Page::deleting).
 */
class TechnicalPagesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'technical-pages');
        Registry::guard();
    }
}
