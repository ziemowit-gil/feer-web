<?php

namespace App\Providers;

use App\Console\Commands\PerformanceCacheClear;
use App\Http\Middleware\FullPageCache;
use App\Http\Middleware\OptimizeHtmlMedia;
use App\Support\Performance\CacheInvalidator;
use App\Support\Performance\CloudflarePurger;
use App\Support\Performance\FragmentCache;
use App\Support\Performance\PageCache;
use App\Support\Performance\TaggedCache;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Warstwy wydajności z config/performance.php: full-page cache i optymalizacja HTML na końcu grupy „web”,
 * inwalidacja po zdarzeniach modeli, dyrektywa @cacheFragment, polecenie perf:clear. Opis: docs/wydajnosc-cache.md.
 */
class PerformanceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TaggedCache::class, fn () => new TaggedCache(config('performance.page_cache.store')));
        $this->app->singleton(PageCache::class);
        $this->app->singleton(FragmentCache::class);
        $this->app->singleton(CloudflarePurger::class);
        $this->app->singleton(CacheInvalidator::class);
    }

    public function boot(): void
    {
        // Przez Kernel, nie Router: Kernel przy synchronizacji nadpisuje grupy routera swoimi.
        // Kolejność: FullPageCache na zewnątrz, OptimizeHtmlMedia w środku — do cache trafia poprawiony HTML.
        $kernel = $this->app->make(HttpKernel::class);
        if (method_exists($kernel, 'appendMiddlewareToGroup')) {
            $kernel->appendMiddlewareToGroup('web', FullPageCache::class);
            $kernel->appendMiddlewareToGroup('web', OptimizeHtmlMedia::class);
        }

        foreach ((array) config('performance.invalidate_on', []) as $model) {
            foreach (['saved', 'deleted', 'restored'] as $event) {
                Event::listen("eloquent.{$event}: {$model}", fn ($instance) => $this->app->make(CacheInvalidator::class)->modelChanged($instance));
            }
        }

        Blade::directive('cacheFragment', fn (string $expression) => "<?php if (app(\\App\\Support\\Performance\\FragmentCache::class)->begin({$expression})): ?>");
        Blade::directive('endCacheFragment', fn () => '<?php endif; echo app(\\App\\Support\\Performance\\FragmentCache::class)->end(); ?>');

        if ($this->app->runningInConsole()) {
            $this->commands([PerformanceCacheClear::class]);
        }
    }
}
