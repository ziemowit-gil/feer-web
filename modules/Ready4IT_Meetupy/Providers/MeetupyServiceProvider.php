<?php

declare(strict_types=1);

namespace Modules\Ready4IT_Meetupy\Providers;

use App\Models\Event;
use App\Support\Performance\CacheInvalidator;
use Illuminate\Support\ServiceProvider;
use Modules\Ready4IT_Meetupy\Models\Meetup;
use Modules\Ready4IT_Meetupy\Models\MeetupRegistration;
use Modules\Ready4IT_Meetupy\Models\MeetupTalk;

/** Moduł Ready4IT Meetupy: dane spotkania i zapisy dopięte do wydarzeń. Rejestrowany, gdy moduł jest aktywny. */
final class MeetupyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'meetupy');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');

        Event::resolveRelationUsing('meetup', fn (Event $event) => $event->hasOne(Meetup::class));

        // Zmiana liczby miejsc albo programu odświeża zapisane strony (cache stron), bo widać na nich stan zapisów.
        foreach ([Meetup::class, MeetupTalk::class, MeetupRegistration::class] as $model) {
            $flush = fn ($instance) => $this->app->make(CacheInvalidator::class)->modelChanged($instance);
            $model::saved($flush);
            $model::deleted($flush);
        }
    }
}
