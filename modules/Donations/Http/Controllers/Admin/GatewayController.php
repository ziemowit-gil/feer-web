<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Donations\Gateways\GatewayFactory;
use Modules\Donations\Models\GatewayConfig;

/** Operatorzy płatności: osobne klucze sandbox i produkcyjne, przełącznik trybu, test połączenia. */
class GatewayController extends AdminController
{
    public function index(GatewayFactory $factory): View
    {
        $configs = collect(array_keys(GatewayFactory::MAP))->reject(fn ($c) => $c === 'test')->mapWithKeys(fn ($code) => [$code => GatewayConfig::for($code)]);

        return view('donations::admin.gateways', [
            'configs' => $configs,
            'multi' => $this->license->allows('multi_gateway'),
            'limit' => (int) config('donations.basic_gateway_limit', 1),
            'active' => array_keys($factory->enabled()),
            'testMode' => (bool) \Modules\Donations\Services\Settings::get('test_mode'),
        ]);
    }

    /** Testowy dostawca płatności = tryb testowy modułu (symulator, bez pieniędzy). */
    public function testProvider(Request $request): RedirectResponse
    {
        $on = $request->boolean('enabled');
        \Modules\Donations\Services\Settings::set('test_mode', $on);

        return back()->with('status', $on
            ? 'Testowy dostawca płatności włączony: w formularzach jest „Płatność testowa”, wpłaty testowe nie liczą się do zbiórek.'
            : 'Testowy dostawca płatności wyłączony.');
    }

    public function update(Request $request, string $code): RedirectResponse
    {
        $config = GatewayConfig::for($code);
        $fields = array_keys((array) config("donations.gateways.{$code}.fields", []));
        $secret = (array) config("donations.gateways.{$code}.secret_fields", []);
        $request->validate([
            'mode' => ['required', 'in:sandbox,live'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:99'],
            'sandbox.*' => ['nullable', 'string', 'max:500'],
            'live.*' => ['nullable', 'string', 'max:500'],
        ]);

        $merge = function (array $current, array $input) use ($fields, $secret): array {
            $out = [];
            foreach ($fields as $f) {
                $value = trim((string) ($input[$f] ?? ''));
                // Puste pole sekretu = zostaw zapisany (sekretów nie odsyłamy do przeglądarki).
                $out[$f] = $value === '' && in_array($f, $secret, true) ? ($current[$f] ?? '') : $value;
            }

            return $out;
        };

        $enable = $request->boolean('is_enabled');
        if ($enable && ! $this->license->allows('multi_gateway')) {
            $others = GatewayConfig::query()->where('is_enabled', true)->where('code', '!=', $code)->count();
            if ($others >= (int) config('donations.basic_gateway_limit', 1)) {
                return back()->with('error', 'Plan basic pozwala włączyć jedną bramkę. Najpierw wyłącz drugą albo przejdź na plan pro.');
            }
        }

        $config->fill([
            'mode' => $request->input('mode'),
            'is_enabled' => $enable,
            'sort' => (int) $request->input('sort', 0),
            'credentials_sandbox' => $merge((array) $config->credentials_sandbox, (array) $request->input('sandbox', [])),
            'credentials_live' => $merge((array) $config->credentials_live, (array) $request->input('live', [])),
        ])->save();

        return back()->with('status', $config->label() . ': ustawienia zapisane.');
    }

    public function test(string $code, GatewayFactory $factory): RedirectResponse
    {
        $config = GatewayConfig::for($code);
        $result = $factory->make($code, $config)->testConnection();
        $config->forceFill(['last_test_at' => now(), 'last_test_ok' => $result->ok, 'last_test_message' => mb_substr($result->message, 0, 500)])->save();

        return back()->with($result->ok ? 'status' : 'error', $result->message);
    }
}
