<?php

namespace App\SaaS;

use App\Multitenancy\Tenant;
use App\SaaS\Models\Activity;
use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Czy własna domena instalacji działa: pobiera <domena>/.well-known/sektorcms-domain (odpowiada MountTenant tokenem
 * instalacji) pod tym samym schematem co adres centralny, czyli na produkcji przez HTTPS z ważnym certyfikatem.
 * Dopiero wtedy domena jest głównym adresem i app.sektorcms.pl/<slug> przekierowuje na nią. Działa też za proxy
 * (np. Cloudflare), bo sprawdza odpowiedź aplikacji, a nie rekordy DNS. DNS zbieramy tylko jako podpowiedź.
 * Potwierdzona domena traci ten stan dopiero po dwóch nieudanych sprawdzeniach z rzędu.
 */
class DomainVerifier
{
    public const PROBE_PATH = '/.well-known/sektorcms-domain';

    private const FAILURES_BEFORE_LOSS = 2;

    private static ?Closure $resolver = null;

    /** Podmiana zapytań DNS (testy). */
    public static function resolveUsing(?callable $resolver): void
    {
        self::$resolver = $resolver ? Closure::fromCallable($resolver) : null;
    }

    /** Adresy IP domeny centralnej: na nie ma wskazywać rekord A/AAAA własnej domeny. @return list<string> */
    public function centralAddresses(): array
    {
        $central = (string) config('sektorcms.central_domain');

        if (self::$resolver) {
            return $this->ips($central);
        }

        return Cache::remember('sektorcms:central-addresses', 600, fn () => $this->ips($central));
    }

    /** @return array{ok: bool, http: bool, dns: bool, addresses: list<string>, error: ?string, failures: int} */
    public function check(Tenant $tenant): array
    {
        $token = $tenant->ensureVerificationToken();
        $url = (string) $tenant->domainUrl();
        $error = null;

        $ok = $this->probe($url, $token, true, $error);
        $reachable = $ok || (str_starts_with($url, 'https://') && $this->probe('http://'.substr($url, 8), $token, false));
        $previous = (array) $tenant->domain_check;

        return [
            'ok' => $ok,
            'http' => $reachable,
            'dns' => $this->pointsToCentral((string) $tenant->domain),
            'addresses' => $this->ips((string) $tenant->domain),
            'error' => $ok ? null : $error,
            'failures' => $ok ? 0 : ((int) ($previous['failures'] ?? 0) + 1),
        ];
    }

    /** Sprawdza domenę i zapisuje wynik. Zwraca, czy domena jest teraz głównym adresem instalacji. */
    public function verify(Tenant $tenant): bool
    {
        if (! $tenant->domain) {
            return false;
        }

        $check = $this->check($tenant);
        $wasVerified = $tenant->domain_verified_at !== null;
        $verified = $check['ok'] || ($wasVerified && $check['failures'] < self::FAILURES_BEFORE_LOSS);

        $tenant->forceFill([
            'domain_check' => $check,
            'domain_checked_at' => now(),
            'domain_verified_at' => $verified ? ($tenant->domain_verified_at ?? now()) : null,
        ])->save();

        if ($verified !== $wasVerified) {
            Activity::record(
                $verified ? 'domain.verified' : 'domain.lost',
                $verified
                    ? "Domena {$tenant->domain} działa i jest głównym adresem instalacji"
                    : "Domena {$tenant->domain} przestała działać, instalacja wraca pod adres ze ścieżką",
                $tenant,
            );
        }

        return $verified;
    }

    private function probe(string $origin, string $token, bool $strict, ?string &$error = null): bool
    {
        try {
            $request = Http::timeout(8)->connectTimeout(5)->withHeaders(['User-Agent' => 'SektorCMS domain check']);
            $request = $strict
                ? $request->withoutRedirecting()
                : $request->withoutVerifying()->withOptions(['allow_redirects' => ['max' => 3]]);
            $response = $request->get($origin.self::PROBE_PATH);
        } catch (\Throwable $e) {
            $error = Str::limit($e->getMessage(), 200);

            return false;
        }

        if (! $response->successful()) {
            $error = 'Odpowiedź HTTP '.$response->status();

            return false;
        }

        if (! hash_equals($token, trim($response->body()))) {
            $error = 'Domena odpowiada, ale nie prowadzi do tej instalacji SektorCMS';

            return false;
        }

        return true;
    }

    private function pointsToCentral(string $domain): bool
    {
        $central = (string) config('sektorcms.central_domain');

        foreach ($this->records($domain, DNS_CNAME) as $record) {
            if (rtrim(strtolower((string) ($record['target'] ?? '')), '.') === $central) {
                return true;
            }
        }

        $centralIps = $this->centralAddresses();

        return $centralIps !== [] && array_intersect($this->ips($domain), $centralIps) !== [];
    }

    /** @return list<string> */
    private function ips(string $host): array
    {
        if ($host === '') {
            return [];
        }

        $records = array_merge($this->records($host, DNS_A), $this->records($host, DNS_AAAA));

        return array_values(array_unique(array_filter(array_map(fn (array $r) => $r['ip'] ?? $r['ipv6'] ?? null, $records))));
    }

    private function records(string $host, int $type): array
    {
        $resolver = self::$resolver ?? fn (string $h, int $t) => @dns_get_record($h, $t) ?: [];

        try {
            return (array) $resolver($host, $type);
        } catch (\Throwable) {
            return [];
        }
    }
}
