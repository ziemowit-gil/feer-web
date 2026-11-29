@extends('layouts.site')
@php $t = fn (string $k, array $r = []) => \Modules\Donations\Services\Texts::get($k, $r, $locale); @endphp
@section('title', $t('test.simulator_title'))
@section('content')
@include('donations::public._style')
{!! \Modules\Donations\Services\Themes::style(\Modules\Donations\Services\Themes::resolve($payment->campaign)) !!}
<div class="dn" lang="{{ $locale }}">
    <div class="dn-wrap" style="max-width:40rem">
        <div class="dn-card">
            <h1>{{ $t('test.simulator_title') }}</h1>
            <p class="dn-alert dn-alert--info" role="note">{{ $t('test.banner') }}</p>
            <p>{{ $t('test.simulator_text', ['amount' => $amount, 'campaign' => $payment->campaign?->tr('title', $locale) ?? '']) }}</p>
            <form method="POST" action="{{ route('donations.test.decide', $payment->uuid) }}" style="display:flex;flex-wrap:wrap;gap:.75rem">
                @csrf
                <button class="dn-btn" type="submit" name="outcome" value="success">{{ $t('test.pay_ok') }}</button>
                <button class="dn-btn dn-btn--ghost" type="submit" name="outcome" value="failure">{{ $t('test.pay_fail') }}</button>
            </form>
        </div>
    </div>
</div>
@endsection
