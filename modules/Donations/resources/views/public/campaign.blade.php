@extends('layouts.site')
@php
    use Modules\Donations\Services\Money;
    use Modules\Donations\Services\Texts;
    $t = fn (string $k, array $r = []) => Texts::get($k, $r, $locale);
    $M = fn (int $v) => Money::format($v, $campaign->currency);
    $title = $campaign->tr('title', $locale);
    $open = $campaign->isOpen() || $preview;
    $isWizard = $features['wizard'];
    $tiers = $campaign->impactTiers->map(fn ($tier) => [
        'id' => $tier->id, 'amount' => $tier->amount, 'label' => $M($tier->amount), 'frequency' => $tier->frequency,
        'description' => $features['impact'] ? $tier->tr('description', $locale) : '',
        'icon' => $features['impact'] ? $tier->icon : null, 'image' => $features['impact'] ? $tier->image_url : null,
    ])->values();
    $defaultFrequency = old('frequency', $features['recurring'] && ($campaign->default_frequency === 'monthly' || ! $campaign->allow_one_time) ? 'monthly' : 'one_time');
    $defaultTier = $campaign->impactTiers->firstWhere('is_default', true) ?? $campaign->impactTiers->first();
    $defaultAmount = (int) old('amount', $defaultTier?->amount ?? 0);
    $gatewayDefault = old('gateway', array_key_first($gateways));
    $errorFields = $errors->keys();
    $fieldOrder = ['frequency', 'amount', 'custom_amount', 'first_name', 'last_name', 'email', 'company', 'address', 'ship_name', 'ship_street', 'ship_postcode', 'ship_city', 'gateway', 'blik_code', 'consent_terms'];
    // Pole formularza z obsługą błędu: atrybuty aria dla pola o nazwie $f i id elementu z podpowiedzią.
    $aria = function (string $f, ?string $hint = null) use ($errors) {
        $ids = array_filter([$hint, $errors->has($f) ? 'err-' . $f : null]);
        return ($ids ? 'aria-describedby="' . implode(' ', $ids) . '"' : '') . ($errors->has($f) ? ' aria-invalid="true"' : '');
    };
    $err = fn (string $f) => $errors->has($f) ? '<span class="dn-error" id="err-' . $f . '">' . e($errors->first($f)) . '</span>' : '';
    $embedSrc = null;
    if ($campaign->payment_mode === 'embed' && $features['embed'] && $campaign->embed_code) {
        $candidate = preg_match('/src=["\']([^"\']+)["\']/i', $campaign->embed_code, $m) ? $m[1] : trim($campaign->embed_code);
        $host = parse_url($candidate, PHP_URL_HOST) ?: '';
        if (str_starts_with($candidate, 'https://') && ($host === 'wplacam.ngo.pl' || str_ends_with($host, '.wplacam.ngo.pl'))) {
            $embedSrc = $candidate;
        }
    }
@endphp
@section('title', $title . ' — ' . ($siteSettings->site_name ?? config('app.name')))
@if ($campaign->tr('lead', $locale))
    @section('meta_description', \Illuminate\Support\Str::limit($campaign->tr('lead', $locale), 160))
@endif

@section('content')
@include('donations::public._style')
{!! \Modules\Donations\Services\Themes::style($themeKey ?? \Modules\Donations\Services\Themes::resolve($campaign)) !!}
<div class="dn" lang="{{ $locale === 'uk' ? 'uk' : $locale }}">
<div class="dn-wrap">
    @if ($testMode)
        <p class="dn-alert dn-alert--info" role="note"><strong>{{ $t('test.banner_title') }}</strong> {{ $t('test.banner') }}</p>
    @endif
    @if ($preview)
        <p class="dn-alert dn-alert--info" role="status">Podgląd kampanii w stanie „{{ \Modules\Donations\Models\Campaign::STATUSES[$campaign->status] }}” — widzisz go, bo jesteś zalogowany jako administrator.</p>
    @endif

    <nav aria-label="{{ $t('form.lang_switch') }}">
        <ul class="dn-lang">
            @foreach (config('donations.locales') as $code => $label)
                <li><a href="{{ $baseUrl }}?lang={{ $code }}{{ $preview ? '&podglad=1' : '' }}" hreflang="{{ $code }}" lang="{{ $code }}" @if ($code === $locale) aria-current="true" @endif>{{ $label }}</a></li>
            @endforeach
        </ul>
    </nav>

    <div class="dn-grid">
        <div>
            <h1>{{ $title }}</h1>
            @if ($campaign->tr('lead', $locale))<p class="dn-lead">{{ $campaign->tr('lead', $locale) }}</p>@endif
            @if ($campaign->image_url)
                <img class="dn-hero-img" src="{{ $campaign->image_url }}" alt="{{ $campaign->tr('image_alt', $locale) }}">
            @endif

            @if ($campaign->isGoal())
                <div class="dn-progress">
                    <label for="dn-progress" class="dn-sr">{{ $t('campaign.progress_label') }}</label>
                    <progress id="dn-progress" max="100" value="{{ $campaign->progressPercent() }}">{{ $campaign->progressPercent() }}%</progress>
                    <p class="dn-progress-figures"><span>{{ $t('campaign.raised', ['raised' => $M($campaign->raised_amount), 'goal' => $M($campaign->goal_amount)]) }} ({{ $campaign->progressPercent() }}%)</span>
                        @if ($campaign->show_donors_count)<span>{{ Texts::choice('campaign.donors', $campaign->donors_count, [], $locale) }}</span>@endif</p>
                    @if ($campaign->ends_at)<p class="dn-muted">{{ $t('campaign.ends', ['date' => $campaign->ends_at->format('d.m.Y')]) }}</p>@endif
                </div>
            @elseif ($campaign->show_donors_count && $campaign->raised_amount > 0)
                <p class="dn-muted">{{ $t('campaign.raised_nogoal', ['raised' => $M($campaign->raised_amount)]) }} · {{ Texts::choice('campaign.donors', $campaign->donors_count, [], $locale) }}</p>
            @endif

            @if ($blocksHtml)
                <div class="dn-blocks prose max-w-none">{!! $blocksHtml !!}</div>
            @elseif ($campaign->tr('body', $locale))
                <div class="dn-body">
                    @foreach (preg_split('/\n\s*\n/', trim($campaign->tr('body', $locale))) as $para)
                        <p>{!! nl2br(e($para)) !!}</p>
                    @endforeach
                </div>
            @endif

            @if ($ticker->isNotEmpty())
                <section class="dn-card" aria-labelledby="dn-ticker-h">
                    <h2 id="dn-ticker-h">{{ $t('ticker.heading') }}</h2>
                    <ul class="dn-ticker">
                        @foreach ($ticker as $row)
                            <li><span>{{ $t('ticker.item', ['name' => $row->is_anonymous || ! $row->ticker_name ? $t('ticker.anonymous') : $row->ticker_name, 'amount' => Money::format($row->amount, $row->currency)]) }}</span>
                                <span class="dn-muted"><time datetime="{{ $row->paid_at?->toIso8601String() }}">{{ $row->paid_at?->format('d.m.Y') }}</time></span></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        <div>
            @if (! $open)
                <div class="dn-card"><p class="dn-alert dn-alert--info" role="status">{{ $t('form.closed') }}</p></div>
            @elseif ($campaign->payment_mode === 'embed')
                <section class="dn-card" aria-labelledby="dn-embed-h">
                    <h2 id="dn-embed-h">{{ $t('form.heading') }}</h2>
                    @if ($embedSrc)
                        <iframe class="dn-embed" src="{{ $embedSrc }}" title="{{ $t('embed.title') }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                    @endif
                    @if ($campaign->external_url)<p><a href="{{ $campaign->external_url }}" target="_blank" rel="noopener">{{ $t('external.button') }} <span class="dn-sr">{{ $t('external.new_window') }}</span></a></p>@endif
                </section>
            @elseif ($campaign->payment_mode === 'external')
                <section class="dn-card" aria-labelledby="dn-ext-h">
                    <h2 id="dn-ext-h">{{ $t('external.heading') }}</h2>
                    <a class="dn-btn dn-btn--block" href="{{ $campaign->external_url }}" target="_blank" rel="noopener">{{ $t('external.button') }} <span class="dn-sr">{{ $t('external.new_window') }}</span></a>
                </section>
            @elseif ($campaign->payment_mode === 'online')
                <section class="dn-card" aria-labelledby="dn-form-h">
                    <h2 id="dn-form-h">{{ $t('form.heading') }}</h2>

                    @if (session('dn_error'))
                        <div class="dn-alert dn-alert--error" role="alert" tabindex="-1" id="dn-server-error">{{ session('dn_error') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="dn-alert dn-alert--error" role="alert" tabindex="-1" id="dn-error-summary">
                            <p><strong>{{ $t('validation.summary', ['count' => $errors->count()]) }}</strong></p>
                            <ul>
                                @foreach (collect($fieldOrder)->filter(fn ($f) => $errors->has($f))->merge(collect($errorFields)->diff($fieldOrder)) as $f)
                                    <li><a href="#{{ $f === 'amount' ? ($tiers->isEmpty() ? 'dn-custom_amount' : 'dn-amount-first') : ($f === 'frequency' ? 'dn-freq-first' : ($f === 'gateway' ? 'dn-gw-first' : 'dn-' . $f)) }}">{{ $errors->first($f) }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (empty($gateways))
                        <p class="dn-alert dn-alert--info">{{ $t('form.no_gateway') }}</p>
                    @else
                    <form method="POST" action="{{ route('donations.store', $campaign) }}" novalidate
                          x-data="dnForm(@js([
                              'tiers' => $tiers, 'frequency' => $defaultFrequency, 'amount' => $defaultAmount, 'custom' => old('custom_amount', ''),
                              'gateway' => $gatewayDefault, 'recurringGateways' => $recurringGateways, 'currency' => $campaign->currency, 'locale' => $locale,
                              'wizard' => $isWizard, 'step' => $isWizard && $errors->any() ? (collect(['first_name', 'last_name', 'email', 'company', 'address', 'ship_name', 'ship_street', 'ship_postcode', 'ship_city'])->intersect($errorFields)->isNotEmpty() ? 2 : (collect(['gateway', 'blik_code', 'consent_terms'])->intersect($errorFields)->isNotEmpty() ? 3 : 1)) : 1,
                              'reward' => (bool) old('reward'), 'rewardMin' => $campaign->reward_min_amount, 'useBlik' => (bool) old('use_blik'),
                              'min' => $campaign->min_amount, 'max' => $campaign->max_amount,
                              'texts' => [
                                  'submit' => $t('form.submit', ['amount' => '__A__']), 'submitMonthly' => $t('form.submit_monthly', ['amount' => '__A__']),
                                  'submitting' => $t('form.submitting'), 'blikWaiting' => $t('blik.waiting'), 'blikSuccess' => $t('blik.success'),
                                  'blikFailed' => $t('blik.failed'), 'blikTimeout' => $t('blik.timeout'), 'impactCustom' => $t('impact.custom'),
                                  'stepOf' => $t('wizard.step', ['current' => '__C__', 'total' => 3]), 'gatewayError' => $t('validation.gateway_error'),
                              ],
                          ]))"
                          @submit="submit($event)">
                        @csrf
                        <div class="dn-hp" aria-hidden="true"><label for="dn-website">Website</label><input id="dn-website" name="website" tabindex="-1" autocomplete="off"></div>
                        <input type="hidden" name="tier_id" :value="tierId">

                        @if ($isWizard)
                            <ol class="dn-steps" aria-label="{{ $t('wizard.step', ['current' => 1, 'total' => 3]) }}" x-show="wizard">
                                @foreach ([1 => $t('wizard.step1'), 2 => $t('wizard.step2'), 3 => $t('wizard.step3')] as $n => $label)
                                    <li :aria-current="step === {{ $n }} ? 'step' : null" :class="step > {{ $n }} ? 'is-done' : ''">{{ $n }}. {{ $label }}</li>
                                @endforeach
                            </ol>
                            <p class="dn-sr" aria-live="polite" x-text="stepAnnouncement"></p>
                        @endif

                        {{-- KROK 1: cel i kwota --}}
                        <div x-show="!wizard || step === 1" data-step="1">
                            @if ($isWizard)<h3 tabindex="-1" x-ref="step1">{{ $t('wizard.step1') }}</h3>@endif

                            @if ($features['recurring'] && $campaign->allow_one_time)
                                <fieldset @if ($errors->has('frequency')) aria-describedby="err-frequency" @endif>
                                    <legend>{{ $t('form.frequency_legend') }}</legend>
                                    <div class="dn-tiles dn-tiles--2">
                                        <label class="dn-tile"><input type="radio" id="dn-freq-first" name="frequency" value="one_time" x-model="frequency" @checked($defaultFrequency === 'one_time')><span>{{ $t('form.one_time') }}</span></label>
                                        <label class="dn-tile"><input type="radio" name="frequency" value="monthly" x-model="frequency" @checked($defaultFrequency === 'monthly') aria-describedby="dn-monthly-hint"><span>{{ $t('form.monthly') }}</span></label>
                                    </div>
                                    <p class="dn-hint" id="dn-monthly-hint">{{ $t('form.monthly_hint') }}</p>
                                    {!! $err('frequency') !!}
                                </fieldset>
                            @else
                                <input type="hidden" name="frequency" value="{{ $features['recurring'] && ! $campaign->allow_one_time ? 'monthly' : 'one_time' }}">
                            @endif

                            <fieldset @if ($errors->has('amount')) aria-describedby="err-amount" @endif>
                                <legend>{{ $t('form.amount_legend') }}</legend>
                                @if ($tiers->isNotEmpty())
                                    <div class="dn-tiles">
                                        @foreach ($tiers as $i => $tier)
                                            <label class="dn-tile" x-show="tierVisible({{ $tier['id'] }})">
                                                <input type="radio" name="amount" value="{{ $tier['amount'] }}" @if ($i === 0) id="dn-amount-first" @endif
                                                       :disabled="!tierVisible({{ $tier['id'] }})" @change="chooseTier({{ $tier['id'] }})" :checked="tierId === {{ $tier['id'] }}"
                                                       @checked($defaultAmount === $tier['amount'] && ! old('custom_amount'))>
                                                <span>{{ $tier['label'] }}<small x-show="frequency === 'monthly'">{{ $t('form.per_month') }}</small></span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif
                                @if ($campaign->allow_custom_amount || $tiers->isEmpty())
                                    <div class="dn-field" style="margin-top:.9rem">
                                        <label for="dn-custom_amount">{{ $t('form.custom_amount') }} ({{ $campaign->currency }})</label>
                                        <input class="dn-input" id="dn-custom_amount" name="custom_amount" inputmode="decimal" autocomplete="off" x-model="custom" @input="chooseCustom()"
                                               value="{{ old('custom_amount') }}" {!! $aria('custom_amount', 'dn-custom-hint') !!}>
                                        <span class="dn-hint" id="dn-custom-hint">{{ $t('form.custom_amount_hint', ['min' => $M($campaign->min_amount), 'max' => $M($campaign->max_amount)]) }}</span>
                                    </div>
                                @endif
                                {!! $err('amount') !!}
                                @if ($features['impact'] && $tiers->contains(fn ($x) => filled($x['description'])))
                                    <div class="dn-impact" aria-live="polite" aria-atomic="true">
                                        <template x-if="impact && impact.image"><img :src="impact.image" alt=""></template>
                                        <template x-if="impact && impact.icon && !impact.image"><i :class="'fa-solid ' + impact.icon" aria-hidden="true"></i></template>
                                        <p style="margin:0"><strong class="dn-sr">{{ $t('impact.heading') }}: </strong><span x-text="impactText">{{ $defaultTier ? $defaultTier->tr('description', $locale) : '' }}</span></p>
                                    </div>
                                @endif
                            </fieldset>

                            @if ($campaign->rewards_enabled && $campaign->isGoal())
                                <fieldset>
                                    <legend>{{ $t('reward.legend') }}</legend>
                                    @if ($campaign->tr('reward_description', $locale))<p class="dn-muted">{{ $campaign->tr('reward_description', $locale) }}</p>@endif
                                    <div class="dn-check"><input type="checkbox" id="dn-reward" name="reward" value="1" x-model="reward" @checked(old('reward'))>
                                        <label for="dn-reward">{{ $t('reward.checkbox', ['min' => $M((int) $campaign->reward_min_amount)]) }}</label></div>
                                    <div x-show="reward">
                                        @foreach (['ship_name' => 'reward.name', 'ship_street' => 'reward.street'] as $f => $k)
                                            <div class="dn-field"><label for="dn-{{ $f }}">{{ $t($k) }} <span class="dn-req">*</span></label>
                                                <input class="dn-input" id="dn-{{ $f }}" name="{{ $f }}" value="{{ old($f) }}" :required="reward" autocomplete="{{ $f === 'ship_name' ? 'shipping name' : 'shipping street-address' }}" {!! $aria($f) !!}>{!! $err($f) !!}</div>
                                        @endforeach
                                        <div class="dn-row">
                                            <div class="dn-field"><label for="dn-ship_postcode">{{ $t('reward.postcode') }} <span class="dn-req">*</span></label><input class="dn-input" id="dn-ship_postcode" name="ship_postcode" value="{{ old('ship_postcode') }}" :required="reward" autocomplete="shipping postal-code" {!! $aria('ship_postcode') !!}>{!! $err('ship_postcode') !!}</div>
                                            <div class="dn-field"><label for="dn-ship_city">{{ $t('reward.city') }} <span class="dn-req">*</span></label><input class="dn-input" id="dn-ship_city" name="ship_city" value="{{ old('ship_city') }}" :required="reward" autocomplete="shipping address-level2" {!! $aria('ship_city') !!}>{!! $err('ship_city') !!}</div>
                                        </div>
                                        <div class="dn-field"><label for="dn-ship_country">{{ $t('reward.country') }}</label><input class="dn-input" id="dn-ship_country" name="ship_country" value="{{ old('ship_country', 'Polska') }}" autocomplete="shipping country-name"></div>
                                    </div>
                                </fieldset>
                            @endif

                            @if ($isWizard)
                                <div class="dn-step-nav" x-show="wizard"><span></span><button type="button" class="dn-btn" @click="next(1)">{{ $t('wizard.next') }}</button></div>
                            @endif
                        </div>

                        {{-- KROK 2: dane darczyńcy --}}
                        <div x-show="!wizard || step === 2" data-step="2">
                            <fieldset>
                                <legend @if ($isWizard) tabindex="-1" x-ref="step2" @endif>{{ $t('form.donor_legend') }}</legend>
                                <div class="dn-row">
                                    <div class="dn-field"><label for="dn-first_name">{{ $t('form.first_name') }}</label><input class="dn-input" id="dn-first_name" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" maxlength="100" {!! $aria('first_name') !!}>{!! $err('first_name') !!}</div>
                                    <div class="dn-field"><label for="dn-last_name">{{ $t('form.last_name') }}</label><input class="dn-input" id="dn-last_name" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" maxlength="100" {!! $aria('last_name') !!}>{!! $err('last_name') !!}</div>
                                </div>
                                <div class="dn-field"><label for="dn-email">{{ $t('form.email') }} <span class="dn-req" aria-hidden="true">*</span><span class="dn-sr">({{ $t('form.required') }})</span></label>
                                    <input class="dn-input" type="email" id="dn-email" name="email" value="{{ old('email') }}" required autocomplete="email" maxlength="190" {!! $aria('email', 'dn-email-hint') !!}>
                                    <span class="dn-hint" id="dn-email-hint">{{ $t('form.email_hint') }}</span>{!! $err('email') !!}</div>
                                <div class="dn-field"><label for="dn-company">{{ $t('form.company') }}</label><input class="dn-input" id="dn-company" name="company" value="{{ old('company') }}" autocomplete="organization" maxlength="160"></div>
                                <div class="dn-field"><label for="dn-address">{{ $t('form.address') }}</label><textarea class="dn-input" id="dn-address" name="address" rows="2" autocomplete="street-address" maxlength="500" {!! $aria('address', 'dn-address-hint') !!}>{{ old('address') }}</textarea>
                                    <span class="dn-hint" id="dn-address-hint">{{ $t('form.address_hint') }}</span></div>
                                <div class="dn-check"><input type="checkbox" id="dn-anonymous" name="anonymous" value="1" @checked(old('anonymous'))><label for="dn-anonymous">{{ $t('form.anonymous') }}</label></div>
                            </fieldset>
                            @if ($isWizard)
                                <div class="dn-step-nav" x-show="wizard"><button type="button" class="dn-btn dn-btn--ghost" @click="back()">{{ $t('wizard.back') }}</button><button type="button" class="dn-btn" @click="next(2)">{{ $t('wizard.next') }}</button></div>
                            @endif
                        </div>

                        {{-- KROK 3: płatność --}}
                        <div x-show="!wizard || step === 3" data-step="3">
                            <fieldset @if ($errors->has('gateway')) aria-describedby="err-gateway" @endif>
                                <legend @if ($isWizard) tabindex="-1" x-ref="step3" @endif>{{ $t('form.method_legend') }}</legend>
                                <div class="dn-radio-list">
                                    @foreach ($gateways as $code => $cfg)
                                        <label class="dn-radio" x-show="frequency !== 'monthly' || recurringGateways.includes('{{ $code }}')">
                                            <input type="radio" name="gateway" value="{{ $code }}" x-model="gateway" @if ($loop->first) id="dn-gw-first" @endif @checked($gatewayDefault === $code)
                                                   :disabled="frequency === 'monthly' && !recurringGateways.includes('{{ $code }}')">
                                            <span>{{ $t('form.gateway_' . $code) }}@if ($cfg->isSandbox())<span class="dn-muted"> — tryb testowy</span>@endif</span>
                                        </label>
                                    @endforeach
                                </div>
                                {!! $err('gateway') !!}
                                @if ($features['blik'])
                                    <div class="dn-blik" x-show="['tpay', 'test'].includes(gateway) && frequency === 'one_time'">
                                        <div class="dn-check"><input type="checkbox" id="dn-use_blik" name="use_blik" value="1" x-model="useBlik" @checked(old('use_blik'))><label for="dn-use_blik">{{ $t('blik.use') }}</label></div>
                                        <div class="dn-field" x-show="useBlik">
                                            <label for="dn-blik_code">{{ $t('blik.code') }}</label>
                                            <input class="dn-input dn-blik-code" id="dn-blik_code" name="blik_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" :required="useBlik && ['tpay', 'test'].includes(gateway)" {!! $aria('blik_code', 'dn-blik-hint') !!}>
                                            <span class="dn-hint" id="dn-blik-hint">{{ $t('blik.hint') }}</span>{!! $err('blik_code') !!}
                                        </div>
                                    </div>
                                @endif
                            </fieldset>

                            <fieldset>
                                <legend class="dn-sr">{{ $t('consent.terms_link') }}</legend>
                                <div class="dn-check"><input type="checkbox" id="dn-consent_terms" name="consent_terms" value="1" required @checked(old('consent_terms')) {!! $aria('consent_terms') !!}>
                                    <label for="dn-consent_terms">{{ $t('consent.terms') }} <a href="{{ $t('consent.terms_url') }}" target="_blank" rel="noopener">{{ $t('consent.terms_link') }} <span class="dn-sr">{{ $t('external.new_window') }}</span></a> <span class="dn-req" aria-hidden="true">*</span></label></div>
                                {!! $err('consent_terms') !!}
                                @if ($campaign->ticker_enabled)
                                    <div class="dn-check"><input type="checkbox" id="dn-consent_ticker" name="consent_ticker" value="1" @checked(old('consent_ticker'))><label for="dn-consent_ticker">{{ $t('consent.ticker') }}</label></div>
                                @endif
                                <div class="dn-check"><input type="checkbox" id="dn-consent_marketing" name="consent_marketing" value="1" @checked(old('consent_marketing'))><label for="dn-consent_marketing">{{ $t('consent.marketing') }}</label></div>
                                <p class="dn-muted">{{ $t('consent.rodo_info', ['org_name' => $orgName]) }}</p>
                            </fieldset>

                            <div class="dn-live" aria-live="polite" aria-atomic="true"><p x-show="liveMessage" x-text="liveMessage" :class="blikState === 'failed' ? 'dn-alert dn-alert--error' : (blikState === 'success' ? 'dn-alert dn-alert--ok' : 'dn-alert dn-alert--info')"></p></div>

                            <div @if ($isWizard) class="dn-step-nav" @endif>
                                @if ($isWizard)<button type="button" class="dn-btn dn-btn--ghost" x-show="wizard" @click="back()">{{ $t('wizard.back') }}</button>@endif
                                <button type="submit" class="dn-btn {{ $isWizard ? '' : 'dn-btn--block' }}" :disabled="submitting" :aria-disabled="submitting ? 'true' : 'false'">
                                    <span x-text="submitLabel">{{ $t('form.submit', ['amount' => $defaultAmount ? $M($defaultAmount) : '']) }}</span>
                                </button>
                            </div>
                            <p class="dn-muted" style="margin-top:.75rem">{{ $t('form.secure') }}</p>
                        </div>
                    </form>
                    @endif
                    @if ($features['recurring'])
                        <p class="dn-muted" style="margin-top:1rem"><a href="{{ route('donations.manage.request') }}?lang={{ $locale }}">{{ $t('form.manage_link') }}</a></p>
                    @endif
                </section>
            @endif

            @if ($open && ($bankAccounts->isNotEmpty() || $campaign->blik_phone))
                @include('donations::public._offline')
            @endif
        </div>
    </div>
</div>
</div>
@include('donations::public._form-script')
@endsection
