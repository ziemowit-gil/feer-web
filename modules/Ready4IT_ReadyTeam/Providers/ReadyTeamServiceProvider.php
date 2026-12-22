<?php

declare(strict_types=1);

namespace Modules\Ready4IT_ReadyTeam\Providers;

use App\Support\Performance\CacheInvalidator;
use Illuminate\Support\ServiceProvider;
use Modules\Ready4IT_ReadyTeam\Models\TeamGroup;
use Modules\Ready4IT_ReadyTeam\Models\TeamMember;

/** Moduł Ready4IT ReadyTeam: strona zespołu /readyteam i jej obsługa w panelu. Rejestrowany, gdy moduł jest aktywny. */
final class ReadyTeamServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'readyteam');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        foreach ([TeamGroup::class, TeamMember::class] as $model) {
            $flush = fn ($instance) => $this->app->make(CacheInvalidator::class)->modelChanged($instance);
            $model::saved($flush);
            $model::deleted($flush);
        }
    }
}
