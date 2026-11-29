@extends('layouts.site')
@php
    use Modules\Donations\Services\Money;
    $t = fn (string $k, array $r = []) => \Modules\Donations\Services\Texts::get($k, $r, $locale);
@endphp
@section('title', $t('manage.list') . ' — ' . ($siteSettings->site_name ?? config('app.name')))
@section('content')
@include('donations::public._style')
{!! \Modules\Donations\Services\Themes::style(\Modules\Donations\Services\Themes::resolve()) !!}
<div class="dn" lang="{{ $locale }}">
    <div class="dn-wrap" style="max-width:48rem">
        <h1>{{ $t('manage.list') }}</h1>
        @if (session('dn_status'))<p class="dn-alert dn-alert--ok" role="status" tabindex="-1" x-data x-init="$el.focus()">{{ session('dn_status') }}</p>@endif
        @include('donations::public._edit', ['links' => \Modules\Donations\Support\FrontEdit::forModulePage('manage', $locale), 'label' => 'strona modułu'])
        @if ($blocksHtml = \Modules\Donations\Services\ContentPages::html('manage', $locale))
            <div class="dn-blocks prose max-w-none">{!! $blocksHtml !!}</div>
        @endif
        @php $visible = $subscriptions->where('status', '!=', 'pending'); @endphp
        @forelse ($visible as $sub)
            <section class="dn-card" aria-labelledby="sub-{{ $sub->id }}">
                <h2 id="sub-{{ $sub->id }}">{{ $sub->campaign?->tr('title', $locale) ?? '—' }} — {{ Money::format($sub->amount, $sub->currency) }} {{ $t('form.per_month') }}</h2>
                <dl class="dn-acct" style="padding:0;border:0"><div style="display:grid;grid-template-columns:auto 1fr;gap:.25rem .75rem">
                    <dt style="font-weight:700">{{ $t('manage.status') }}</dt><dd style="margin:0">{{ $t('manage.status_' . $sub->status) }}</dd>
                    @if ($sub->next_charge_at && $sub->status !== 'cancelled')<dt style="font-weight:700">{{ $t('manage.next') }}</dt><dd style="margin:0">{{ $sub->next_charge_at->format('d.m.Y') }}</dd>@endif
                    @if ($sub->card_last4)<dt style="font-weight:700">{{ $t('manage.card') }}</dt><dd style="margin:0">{{ trim($sub->card_brand . ' •••• ' . $sub->card_last4) }}@if ($sub->card_expires_at) ({{ $sub->card_expires_at->format('m/Y') }})@endif</dd>@endif
                </div></dl>
                @if (in_array($sub->status, ['active', 'past_due'], true))
                    <form method="POST" action="{{ route('donations.manage.amount', $sub) }}" class="dn-row" style="align-items:end;margin-top:1rem">
                        @csrf
                        <div class="dn-field"><label for="amt-{{ $sub->id }}">{{ $t('manage.amount') }} ({{ $sub->currency }})</label>
                            <input class="dn-input" id="amt-{{ $sub->id }}" name="amount" inputmode="decimal" required value="{{ rtrim(rtrim(number_format($sub->amount / 100, 2, ',', ''), '0'), ',') }}"></div>
                        <div class="dn-field"><button class="dn-btn dn-btn--ghost" type="submit">{{ $t('manage.change') }}</button></div>
                    </form>
                    <form method="POST" action="{{ route('donations.manage.card', $sub) }}" style="margin-top:.5rem">
                        @csrf
                        <p class="dn-muted" id="card-hint-{{ $sub->id }}">{{ $t('manage.update_card_hint') }}</p>
                        <button class="dn-btn dn-btn--ghost" type="submit" aria-describedby="card-hint-{{ $sub->id }}">{{ $t('manage.update_card') }}</button>
                    </form>
                    <form method="POST" action="{{ route('donations.manage.cancel', $sub) }}" style="margin-top:1rem" onsubmit="return confirm(@js($t('manage.cancel_confirm')))">
                        @csrf
                        <button class="dn-btn dn-btn--ghost" type="submit" style="color:#991B1B;border-color:#991B1B">{{ $t('manage.cancel') }}</button>
                    </form>
                @endif
            </section>
        @empty
            <p class="dn-alert dn-alert--info">{{ $t('manage.none') }}</p>
        @endforelse
    </div>
</div>
@endsection
