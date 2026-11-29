<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Licencja modułu darowizn — osobna od licencji weCMS.
 *
 * Klucz jest powiązany z domeną (host z APP_URL albo bieżącego żądania). Serwer licencji
 * odpowiada {valid, plan, expires_at, message}. Wynik trzymamy w cache (cache_hours), a ostatnią
 * udaną weryfikację trwale w dn_settings — gdy serwer jest nieosiągalny, przez grace_days dni
 * moduł działa w ostatnio potwierdzonym planie (okres karencji).
 *
 * Zasada nadrzędna: licencja NIGDY nie blokuje wpłat darczyńców w aktywnej zbiórce. Bez ważnej
 * licencji wyłączone są tylko funkcje w panelu (nowe kampanie, funkcje pro), a formularz działa
 * dalej w zakresie, który był ustawiony — patrz {@see acceptsDonations()}.
 */
final class DonationLicenseService
{
    public const STATUS_VALID = 'valid';
    public const STATUS_GRACE = 'grace';
    public const STATUS_INVALID = 'invalid';
    public const STATUS_MISSING = 'missing';
    public const STATUS_EXPIRED_GRACE = 'grace_over';

    private const CACHE_KEY = 'donations.license.state';

    private ?array $state = null;

    public function host(): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: '';
        if ($host === '' && app()->bound('request')) {
            $host = request()->getHost();
        }

        return strtolower((string) $host);
    }

    public function key(): string
    {
        return trim((string) (Settings::get('license_key') ?: config('donations.license.key', '')));
    }

    /**
     * Stan licencji: ['status', 'plan', 'expires_at', 'message', 'verified_at', 'grace_until'].
     */
    public function state(bool $refresh = false): array
    {
        if ($this->state !== null && ! $refresh) {
            return $this->state;
        }

        if ($forced = $this->forcedState()) {
            return $this->state = $forced;
        }

        if ($refresh) {
            Cache::forget(self::CACHE_KEY);
        }

        $hours = (int) config('donations.license.cache_hours', 12);

        return $this->state = Cache::remember(self::CACHE_KEY, now()->addHours($hours), fn () => $this->verify());
    }

    public function plan(): ?string
    {
        $state = $this->state();

        return in_array($state['status'], [self::STATUS_VALID, self::STATUS_GRACE], true) ? $state['plan'] : null;
    }

    public function features(): array
    {
        $plan = $this->plan();

        return $plan ? (array) config('donations.plans.' . $plan, []) : [];
    }

    public function allows(string $feature): bool
    {
        return in_array($feature, $this->features(), true);
    }

    /** Czy panel pozwala zakładać i zmieniać kampanie (ważna licencja lub karencja). */
    public function canManage(): bool
    {
        return $this->plan() !== null;
    }

    /**
     * Czy formularz przyjmuje wpłaty. Zawsze tak — brak licencji ani błąd serwera licencji nie mogą
     * zatrzymać trwającej zbiórki. Metoda istnieje, żeby ta decyzja była zapisana w jednym miejscu.
     */
    public function acceptsDonations(): bool
    {
        return true;
    }

    /**
     * Funkcja w formularzu publicznym: jeśli była dostępna przy ostatniej udanej weryfikacji,
     * zostaje dostępna dla darczyńców także po wygaśnięciu karencji (nie psujemy trwającej zbiórki).
     */
    public function allowsForDonors(string $feature): bool
    {
        if ($this->allows($feature)) {
            return true;
        }
        $lastPlan = Settings::get('license_last_plan');

        return $lastPlan && in_array($feature, (array) config('donations.plans.' . $lastPlan, []), true);
    }

    /** Pyta serwer licencji. Publiczne dla testów i przycisku „Sprawdź teraz”. */
    public function verify(): array
    {
        $key = $this->key();
        if ($key === '') {
            return $this->result(self::STATUS_MISSING, null, 'Brak klucza licencji modułu darowizn.');
        }

        try {
            $response = Http::timeout((int) config('donations.license.timeout', 5))
                ->acceptJson()
                ->post((string) config('donations.license.check_url'), [
                    'key' => $key,
                    'host' => $this->host(),
                    'module' => 'donations',
                    'version' => '1.0.0',
                ]);
        } catch (\Throwable $e) {
            return $this->offline('Brak połączenia z serwerem licencji: ' . $e->getMessage());
        }

        if ($response->serverError() || $response->status() === 429 || ! is_array($response->json())) {
            return $this->offline('Serwer licencji odpowiedział błędem HTTP ' . $response->status() . '.');
        }

        $data = $response->json();
        if (! ($data['valid'] ?? false)) {
            Settings::setMany(['license_last_verified_at' => null]);

            return $this->result(self::STATUS_INVALID, null, (string) ($data['message'] ?? 'Klucz licencji jest nieprawidłowy dla tej domeny.'));
        }

        $plan = in_array($data['plan'] ?? null, ['basic', 'pro'], true) ? $data['plan'] : 'basic';
        $expires = $data['expires_at'] ?? null;
        if ($expires && CarbonImmutable::parse($expires)->endOfDay()->isPast()) {
            return $this->result(self::STATUS_INVALID, null, 'Licencja wygasła ' . $expires . '.');
        }

        Settings::setMany([
            'license_last_verified_at' => now()->toIso8601String(),
            'license_last_plan' => $plan,
            'license_expires_at' => $expires,
        ]);

        return $this->result(self::STATUS_VALID, $plan, (string) ($data['message'] ?? 'Licencja aktywna.'), $expires);
    }

    /** Serwer niedostępny — okres karencji od ostatniej udanej weryfikacji. */
    private function offline(string $reason): array
    {
        $verifiedAt = Settings::get('license_last_verified_at');
        $plan = Settings::get('license_last_plan');
        if (! $verifiedAt || ! $plan) {
            return $this->result(self::STATUS_EXPIRED_GRACE, null, $reason . ' Licencja nie była jeszcze potwierdzona.');
        }

        $graceUntil = CarbonImmutable::parse($verifiedAt)->addDays((int) config('donations.license.grace_days', 14));
        if ($graceUntil->isFuture()) {
            $state = $this->result(self::STATUS_GRACE, $plan, $reason . ' Okres karencji do ' . $graceUntil->format('d.m.Y H:i') . '.', Settings::get('license_expires_at'));
            $state['grace_until'] = $graceUntil->toIso8601String();

            return $state;
        }

        return $this->result(self::STATUS_EXPIRED_GRACE, null, $reason . ' Okres karencji minął ' . $graceUntil->format('d.m.Y') . '.');
    }

    private function forcedState(): ?array
    {
        foreach ((array) config('donations.license.always_pro_hosts', []) as $full) {
            $host = $this->host();
            if ($host === $full || str_ends_with($host, '.' . $full)) {
                return $this->result(self::STATUS_VALID, 'pro', 'Instalacja FEER — pełny plan bez klucza.');
            }
        }
        if ($manual = $this->manualState()) {
            return $manual;
        }
        foreach ((array) config('donations.license.host_grants', []) as $grantHost => $grant) {
            $host = $this->host();
            if ($host !== $grantHost && ! str_ends_with($host, '.' . $grantHost)) {
                continue;
            }
            $expires = $grant['expires_at'] ?? null;
            if ($expires && CarbonImmutable::parse($expires)->endOfDay()->isPast()) {
                continue; // licencja domeny wygasła — dalej zwykła weryfikacja klucza
            }
            $plan = in_array($grant['plan'] ?? null, ['basic', 'pro'], true) ? $grant['plan'] : 'basic';
            Settings::setMany(['license_last_verified_at' => now()->toIso8601String(), 'license_last_plan' => $plan, 'license_expires_at' => $expires]);

            return $this->result(self::STATUS_VALID, $plan, 'Licencja przypisana do domeny ' . $grantHost . ($expires ? ', ważna do ' . CarbonImmutable::parse($expires)->format('d.m.Y') : '') . '.', $expires);
        }
        $forced = config('donations.license.forced_plan');
        if (in_array($forced, ['basic', 'pro'], true) && ! app()->isProduction()) {
            return $this->result(self::STATUS_VALID, $forced, 'Plan wymuszony w konfiguracji (DONATIONS_PLAN).');
        }

        return null;
    }

    public function panelOverrideAllowed(): bool
    {
        return (bool) config('donations.license.panel_override', false);
    }

    /** Plan ustawiony ręcznie w panelu (gdy dozwolone) — ma pierwszeństwo przed kluczem i licencją domeny. */
    private function manualState(): ?array
    {
        $plan = Settings::get('manual_plan');
        if (! $this->panelOverrideAllowed() || ! in_array($plan, ['basic', 'pro'], true)) {
            return null;
        }
        $expires = Settings::get('manual_expires_at') ?: null;
        if ($expires && CarbonImmutable::parse($expires)->endOfDay()->isPast()) {
            return null; // wygasło — dalej licencja domeny albo klucz
        }
        Settings::setMany(['license_last_verified_at' => now()->toIso8601String(), 'license_last_plan' => $plan, 'license_expires_at' => $expires]);
        $note = trim((string) Settings::get('manual_note'));

        return $this->result(self::STATUS_VALID, $plan, 'Plan ustawiony w panelu' . ($expires ? ', ważny do ' . CarbonImmutable::parse($expires)->format('d.m.Y') : ', bez daty końca') . ($note !== '' ? ' (' . $note . ')' : '') . '.', $expires);
    }

    private function result(string $status, ?string $plan, string $message, ?string $expires = null): array
    {
        return [
            'status' => $status,
            'plan' => $plan,
            'message' => $message,
            'expires_at' => $expires,
            'verified_at' => Settings::get('license_last_verified_at'),
            'grace_until' => null,
            'checked_at' => now()->toIso8601String(),
        ];
    }

    public function forget(): void
    {
        $this->state = null;
        Cache::forget(self::CACHE_KEY);
    }
}
