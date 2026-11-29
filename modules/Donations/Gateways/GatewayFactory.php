<?php

declare(strict_types=1);

namespace Modules\Donations\Gateways;

use Modules\Donations\Gateways\Contracts\PaymentGatewayInterface;
use Modules\Donations\Models\GatewayConfig;
use Modules\Donations\Services\DonationLicenseService;

/** Tworzy adaptery operatorów z konfiguracji w panelu i pilnuje limitu bramek planu basic. */
final class GatewayFactory
{
    public const MAP = [
        'payu' => PayUGateway::class,
        'tpay' => TpayGateway::class,
        'p24' => Przelewy24Gateway::class,
        'test' => TestGateway::class,
    ];

    /** @var array<string, PaymentGatewayInterface> wstrzyknięte atrapy (testy) */
    private array $fakes = [];

    public function __construct(private readonly DonationLicenseService $license) {}

    public function make(string $code, ?GatewayConfig $config = null): PaymentGatewayInterface
    {
        if (isset($this->fakes[$code])) {
            return $this->fakes[$code];
        }
        $class = self::MAP[$code] ?? throw new GatewayException("Nieznana bramka [{$code}].");

        return new $class($config ?? GatewayConfig::for($code));
    }

    public function fake(string $code, PaymentGatewayInterface $gateway): void
    {
        $this->fakes[$code] = $gateway;
    }

    /**
     * Bramki dostępne dla darczyńców: włączone w panelu, w kolejności. W planie bez `multi_gateway`
     * tylko pierwsza (limit basic_gateway_limit) — ale nigdy zero, jeśli jakaś jest włączona.
     *
     * @return array<string, GatewayConfig>
     */
    public function enabled(): array
    {
        $configs = GatewayConfig::query()->where('is_enabled', true)->where('code', '!=', 'test')->orderBy('sort')->orderBy('id')->get()
            ->filter(fn (GatewayConfig $c) => isset(self::MAP[$c->code]))
            ->keyBy('code')->all();
        if (! $this->license->allowsForDonors('multi_gateway')) {
            $configs = array_slice($configs, 0, max(1, (int) config('donations.basic_gateway_limit', 1)), true);
        }
        // Tryb testowy: bramka testowa na początku listy, poza limitem planu.
        if (\Modules\Donations\Services\Settings::get('test_mode')) {
            $configs = ['test' => new GatewayConfig(['code' => 'test', 'mode' => 'sandbox', 'is_enabled' => true])] + $configs;
        }

        return $configs;
    }
}
