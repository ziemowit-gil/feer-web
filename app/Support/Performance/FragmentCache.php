<?php

namespace App\Support\Performance;

use App\Models\SiteSetting;
use Closure;

/**
 * Cache fragmentów widoku (menu, stopka, widgety) i danych z osobnym TTL, w grupach fragments/data + site:{id},
 * więc CacheInvalidator czyści je razem ze stronami witryny.
 *
 * Blade:  @cacheFragment('stopka', 3600) ... @endCacheFragment
 * PHP:    FragmentCache::data('drzewo-stron', 600, fn () => Page::tree());
 *
 * Klucz fragmentu zawiera witrynę i to, czy ktoś jest zalogowany (panelowe linki „Edytuj” nie trafią do gości).
 * Token CSRF zapisujemy jako znacznik i przy wyświetleniu wstawiamy token bieżącej sesji.
 */
class FragmentCache
{
    /** @var list<array{0: string, 1?: string, 2?: int}> */
    private array $stack = [];

    public function __construct(private TaggedCache $cache)
    {
    }

    public static function data(string $key, int $ttl, Closure $callback): mixed
    {
        return app(TaggedCache::class)->remember(['data', 'site:'.self::siteId()], 'data:'.$key, $ttl, $callback);
    }

    /** Zwraca true, gdy treść fragmentu trzeba wyrenderować (brak w cache). */
    public function begin(string $key, ?int $ttl = null): bool
    {
        if (! config('performance.fragments.enabled', true)) {
            $this->stack[] = ['off'];

            return true;
        }

        $fullKey = 'fragment:'.$key.':'.(auth()->check() ? 'u' : 'g');
        $cached = $this->cache->get($this->tags(), $fullKey);
        if (is_string($cached)) {
            $this->stack[] = ['hit', $cached];

            return false;
        }

        ob_start();
        $this->stack[] = ['miss', $fullKey, $ttl ?? (int) config('performance.fragments.ttl', 3600)];

        return true;
    }

    public function end(): string
    {
        $frame = array_pop($this->stack) ?? ['off'];

        if ($frame[0] === 'hit') {
            return str_replace(PageCache::CSRF_PLACEHOLDER, csrf_token() ?? '', $frame[1]);
        }
        if ($frame[0] === 'off') {
            return '';
        }

        $html = (string) ob_get_clean();
        $token = (string) csrf_token();
        $this->cache->put($this->tags(), $frame[1], $token !== '' ? str_replace($token, PageCache::CSRF_PLACEHOLDER, $html) : $html, $frame[2]);

        return $html;
    }

    /** @return list<string> */
    private function tags(): array
    {
        return ['fragments', 'site:'.self::siteId()];
    }

    private static function siteId(): int
    {
        try {
            return (int) (SiteSetting::current()->id ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }
}
