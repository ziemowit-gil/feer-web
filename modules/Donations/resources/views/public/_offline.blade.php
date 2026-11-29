@php use Modules\Donations\Services\ZbpQr; $t = fn (string $k, array $r = []) => \Modules\Donations\Services\Texts::get($k, $r, $locale); @endphp
<section class="dn-card" aria-labelledby="dn-offline-h" x-data="{ copied: '' }">
    <h2 id="dn-offline-h">{{ $t('offline.heading') }}</h2>
    @foreach ($bankAccounts as $acc)
        @php $titleText = $acc->tr('transfer_title', $locale) ?: $t('offline.title_default'); @endphp
        <div class="dn-acct">
            <h3>{{ $acc->tr('label', $locale) }} ({{ $acc->currency }})</h3>
            <dl>
                <dt>{{ $t('offline.recipient') }}</dt><dd>{{ $acc->recipient }}</dd>
                <dt>{{ $t('offline.account') }}</dt><dd class="dn-iban" id="dn-iban-{{ $acc->id }}">{{ $acc->formattedIban() }}</dd>
                @if ($acc->swift)<dt>{{ $t('offline.swift') }}</dt><dd>{{ $acc->swift }}</dd>@endif
                <dt>{{ $t('offline.title') }}</dt><dd>{{ $titleText }}</dd>
            </dl>
            <button type="button" class="dn-btn dn-btn--ghost dn-btn--small" aria-describedby="dn-iban-{{ $acc->id }}"
                    @click="navigator.clipboard?.writeText(@js($acc->compactIban())).then(() => { copied = ''; $nextTick(() => copied = @js($t('offline.copied'))) })">
                <i class="fa-regular fa-copy" aria-hidden="true"></i> {{ $t('offline.copy') }}</button>
            @if ($acc->currency === 'PLN' && str_starts_with($acc->compactIban(), 'PL'))
                <div class="dn-qr">
                    <span role="img" aria-label="{{ $t('offline.qr_alt', ['account' => $acc->formattedIban(), 'recipient' => $acc->recipient]) }}">{!! ZbpQr::svg(ZbpQr::payload($acc->compactIban(), $acc->recipient, $titleText, 0, $acc->recipient_nip)) !!}</span>
                    <p class="dn-muted" style="margin:0">{{ $t('offline.qr') }}</p>
                </div>
            @endif
        </div>
    @endforeach
    @if ($campaign->blik_phone)
        <div class="dn-acct">
            <h3>{{ $t('offline.blik_phone_heading') }}</h3>
            <p>{{ $t('offline.blik_phone_text') }}</p>
            <p class="dn-iban" id="dn-blik-phone">{{ $campaign->blik_phone }}@if ($campaign->blik_phone_name) <span class="dn-muted">({{ $campaign->blik_phone_name }})</span>@endif</p>
            <button type="button" class="dn-btn dn-btn--ghost dn-btn--small" aria-describedby="dn-blik-phone"
                    @click="navigator.clipboard?.writeText(@js(preg_replace('/\s+/', '', $campaign->blik_phone))).then(() => { copied = ''; $nextTick(() => copied = @js($t('offline.copied_phone'))) })">
                <i class="fa-regular fa-copy" aria-hidden="true"></i> {{ $t('offline.copy_phone') }}</button>
        </div>
    @endif
    <p class="dn-live" role="status" aria-live="polite" x-text="copied"></p>
</section>
