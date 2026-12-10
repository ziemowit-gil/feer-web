<?php

namespace App\Support\Performance;

use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;

/**
 * Grupy kluczy cache („tagi”) działające na każdym magazynie, także database i file, które nie znają Cache::tags().
 * Każda grupa ma numer generacji; klucz zawiera numery wszystkich swoich grup, więc flush() jednej grupy
 * (zwiększenie numeru) unieważnia naraz wszystkie jej klucze. Stare wpisy wygasają same z TTL.
 *
 * Grupy: site:{id} (cała witryna), pages, fragments, data, global.
 */
class TaggedCache
{
    private const GEN_PREFIX = 'perf:gen:';

    /** @var array<string, string> generacje odczytane w tym żądaniu */
    private array $generations = [];

    public function __construct(private ?string $storeName = null)
    {
    }

    public function store(): Repository
    {
        return Cache::store($this->storeName);
    }

    /** @param  list<string>  $tags */
    public function key(array $tags, string $key): string
    {
        sort($tags);
        $stamp = implode('.', array_map(fn (string $tag) => $this->generation($tag), $tags));

        return 'perf:'.substr(sha1(implode('|', $tags).'#'.$stamp), 0, 16).':'.$key;
    }

    /** @param  list<string>  $tags */
    public function get(array $tags, string $key, mixed $default = null): mixed
    {
        return $this->store()->get($this->key($tags, $key), $default);
    }

    /** @param  list<string>  $tags */
    public function put(array $tags, string $key, mixed $value, int $ttl): void
    {
        $this->store()->put($this->key($tags, $key), $value, $ttl);
    }

    /** @param  list<string>  $tags */
    public function remember(array $tags, string $key, int $ttl, Closure $callback): mixed
    {
        return $this->store()->remember($this->key($tags, $key), $ttl, $callback);
    }

    /** Unieważnia wszystkie klucze z tymi grupami. */
    public function flush(string ...$tags): void
    {
        foreach ($tags as $tag) {
            $value = bin2hex(random_bytes(6));
            $this->store()->forever(self::GEN_PREFIX.$tag, $value);
            $this->generations[$tag] = $value;
        }
    }

    private function generation(string $tag): string
    {
        if (! isset($this->generations[$tag])) {
            $this->generations[$tag] = (string) $this->store()->rememberForever(
                self::GEN_PREFIX.$tag,
                fn () => bin2hex(random_bytes(6)),
            );
        }

        return $this->generations[$tag];
    }
}
