<?php

namespace App\Support\Performance;

use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Model;

/**
 * Inwalidacja cache po zmianie treści (zdarzenia modeli z config('performance.invalidate_on')). Czyszczenie grupy to jeden
 * zapis nowego numeru generacji (TaggedCache), więc robimy je od razu; Cloudflare — po wysłaniu odpowiedzi:
 *  - model z site_id → strony i fragmenty tej witryny (grupa site:{id}),
 *  - SiteSetting → jego witryna (menu, stopka, szablon),
 *  - model bez witryny → strony i fragmenty całej sieci.
 * Model może mieć metodę cdnPurgeUrls(): list<string> — te adresy czyścimy też w Cloudflare.
 */
class CacheInvalidator
{
    /** @var array<string, true> */
    private array $pendingUrls = [];

    private bool $scheduled = false;

    public function __construct(private TaggedCache $cache, private CloudflarePurger $cdn)
    {
    }

    public function modelChanged(Model $model): void
    {
        $siteId = $model instanceof SiteSetting ? $model->getKey() : $model->getAttribute('site_id');
        $this->cache->flush(...($siteId ? ['site:'.$siteId] : ['pages', 'fragments']));

        if (method_exists($model, 'cdnPurgeUrls')) {
            foreach ((array) $model->cdnPurgeUrls() as $url) {
                $this->pendingUrls[(string) $url] = true;
            }
            $this->schedulePurge();
        }
    }

    public function flushSite(int $siteId): void
    {
        $this->cache->flush('site:'.$siteId);
    }

    public function flushPages(): void
    {
        $this->cache->flush('pages');
    }

    /** Wszystkie strony, fragmenty i dane z grupami; z $cdn = true także cały Cloudflare. */
    public function flushEverything(bool $cdn = true): void
    {
        $this->cache->flush('pages', 'fragments', 'data');
        if ($cdn) {
            $this->cdn->purgeEverything();
        }
    }

    /** Wysyła zaległe czyszczenie Cloudflare od razu. */
    public function purgePendingUrls(): void
    {
        if ($this->pendingUrls) {
            $this->cdn->purgeUrls(array_keys($this->pendingUrls));
        }

        $this->pendingUrls = [];
        $this->scheduled = false;
    }

    private function schedulePurge(): void
    {
        if ($this->scheduled || ! $this->cdn->enabled()) {
            return;
        }
        $this->scheduled = true;

        app()->terminating(fn () => $this->purgePendingUrls());
    }
}
