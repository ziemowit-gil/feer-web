<?php

namespace App\Support\Performance;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Czyszczenie cache Cloudflare przez API (purge_cache). Działa tylko z CLOUDFLARE_PURGE=true, strefą i tokenem
 * z uprawnieniem „Zone.Cache Purge”. Błędy API tylko logujemy — zapis treści w panelu nie może przez nie paść.
 */
class CloudflarePurger
{
    private const API = 'https://api.cloudflare.com/client/v4/zones/%s/purge_cache';

    /** Cloudflare przyjmuje najwyżej 30 adresów w jednym żądaniu (plan Free/Pro). */
    private const BATCH = 30;

    public function enabled(): bool
    {
        return (bool) config('performance.cdn.cloudflare.enabled')
            && filled(config('performance.cdn.cloudflare.zone_id'))
            && filled(config('performance.cdn.cloudflare.token'));
    }

    /** @param  list<string>  $urls */
    public function purgeUrls(array $urls): bool
    {
        $urls = array_values(array_unique(array_filter($urls, fn ($url) => is_string($url) && str_starts_with($url, 'http'))));
        if (! $this->enabled() || $urls === []) {
            return false;
        }

        $ok = true;
        foreach (array_chunk($urls, self::BATCH) as $chunk) {
            $ok = $this->send(['files' => $chunk]) && $ok;
        }

        return $ok;
    }

    public function purgeEverything(): bool
    {
        return $this->enabled() && $this->send(['purge_everything' => true]);
    }

    private function send(array $payload): bool
    {
        try {
            $response = Http::withToken((string) config('performance.cdn.cloudflare.token'))
                ->acceptJson()
                ->timeout(5)
                ->post(sprintf(self::API, config('performance.cdn.cloudflare.zone_id')), $payload);

            if ($response->successful() && $response->json('success') === true) {
                return true;
            }

            Log::warning('Cloudflare purge nieudany', ['status' => $response->status(), 'errors' => $response->json('errors')]);
        } catch (\Throwable $e) {
            Log::warning('Cloudflare purge: '.$e->getMessage());
        }

        return false;
    }
}
