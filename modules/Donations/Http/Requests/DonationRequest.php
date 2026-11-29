<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use Modules\Donations\Gateways\GatewayFactory;
use Modules\Donations\Models\Campaign;
use Modules\Donations\Services\DonationLicenseService;
use Modules\Donations\Services\Money;
use Modules\Donations\Services\Texts;

/** Walidacja formularza darczyńcy — komunikaty z Teksty (panel), w języku formularza. */
class DonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function campaign(): Campaign
    {
        return $this->route('campaign');
    }

    protected function prepareForValidation(): void
    {
        $campaign = $this->campaign();
        $amount = filled($this->input('custom_amount')) && $campaign->allow_custom_amount
            ? Money::toMinor($this->input('custom_amount'))
            : (int) $this->input('amount');
        $this->merge([
            'amount' => $amount,
            'frequency' => $this->input('frequency') === 'monthly' ? 'monthly' : 'one_time',
            'blik_code' => $this->boolean('use_blik') ? preg_replace('/\D/', '', (string) $this->input('blik_code')) : null,
            'email' => trim((string) $this->input('email')),
        ]);
    }

    public function rules(): array
    {
        $campaign = $this->campaign();
        $gateways = array_keys(app(GatewayFactory::class)->enabled());
        if ($campaign->gateways) {
            $gateways = array_values(array_intersect($gateways, [...$campaign->gateways, 'test']));
        }

        return [
            'amount' => ['required', 'integer', 'min:' . $campaign->min_amount, 'max:' . $campaign->max_amount],
            'frequency' => ['required', 'in:one_time,monthly'],
            'gateway' => ['required', 'in:' . implode(',', $gateways ?: ['none'])],
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'company' => ['nullable', 'string', 'max:160'],
            'address' => ['nullable', 'string', 'max:500'],
            'anonymous' => ['nullable', 'boolean'],
            'consent_terms' => ['accepted'],
            'consent_ticker' => ['nullable', 'boolean'],
            'consent_marketing' => ['nullable', 'boolean'],
            'tier_id' => ['nullable', 'integer'],
            'blik_code' => ['nullable', 'digits:6'],
            'reward' => ['nullable', 'boolean'],
            'ship_name' => ['required_if:reward,1', 'nullable', 'string', 'max:160'],
            'ship_street' => ['required_if:reward,1', 'nullable', 'string', 'max:160'],
            'ship_postcode' => ['required_if:reward,1', 'nullable', 'string', 'max:12'],
            'ship_city' => ['required_if:reward,1', 'nullable', 'string', 'max:100'],
            'ship_country' => ['nullable', 'string', 'max:60'],
            'website' => ['prohibited'], // pułapka na boty (ukryte pole)
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $campaign = $this->campaign();
            $license = app(DonationLicenseService::class);
            if ($this->input('frequency') === 'monthly') {
                $gateway = (string) $this->input('gateway');
                $supports = $gateway && isset(GatewayFactory::MAP[$gateway]) && app(GatewayFactory::class)->make($gateway)->supports('recurring');
                if (! $campaign->allow_recurring || ! $license->allowsForDonors('recurring') || ! $supports) {
                    $v->errors()->add('frequency', Texts::get('validation.recurring_unavailable'));
                }
            } elseif (! $campaign->allow_one_time) {
                $v->errors()->add('frequency', Texts::get('validation.required'));
            }
            if ($this->input('blik_code') && (! in_array($this->input('gateway'), ['tpay', 'test'], true) || ! $license->allowsForDonors('blik_level0') || $this->input('frequency') === 'monthly')) {
                $v->errors()->add('blik_code', Texts::get('validation.blik'));
            }
        });
    }

    public function messages(): array
    {
        $c = $this->campaign();
        $min = Money::format($c->min_amount, $c->currency);
        $max = Money::format($c->max_amount, $c->currency);

        return [
            'amount.required' => Texts::get('validation.amount_required'),
            'amount.integer' => Texts::get('validation.amount_required'),
            'amount.min' => Texts::get('validation.amount_min', ['min' => $min]),
            'amount.max' => Texts::get('validation.amount_max', ['max' => $max]),
            'email.required' => Texts::get('validation.email'),
            'email.email' => Texts::get('validation.email'),
            'consent_terms.accepted' => Texts::get('validation.terms'),
            'gateway.required' => Texts::get('validation.gateway'),
            'gateway.in' => Texts::get('validation.gateway'),
            'blik_code.digits' => Texts::get('validation.blik'),
            '*.required_if' => Texts::get('validation.required'),
            '*.required' => Texts::get('validation.required'),
        ];
    }
}
