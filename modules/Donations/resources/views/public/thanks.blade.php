@extends('layouts.site')
@php $t = fn (string $k, array $r = []) => \Modules\Donations\Services\Texts::get($k, $r, $locale); @endphp
@section('title', $t('thanks.title') . ' — ' . ($siteSettings->site_name ?? config('app.name')))
@section('content')
@include('donations::public._style')
{!! \Modules\Donations\Services\Themes::style(\Modules\Donations\Services\Themes::resolve($campaign)) !!}
<div class="dn" lang="{{ $locale }}">
    <div class="dn-wrap" style="max-width:44rem">
        <div class="dn-card">
            @php $blocksHtml = \Modules\Donations\Services\ContentPages::html('thanks', $locale); @endphp
            {{-- Blok „Status wpłaty” w treści strony zastępuje domyślny komunikat (można go przestawić w edytorze blokowym). --}}
            @unless ($blocksHtml && str_contains($blocksHtml, 'dn-block--status'))
                @include(\Modules\Donations\Services\Layouts::section('status'))
            @endunless
        @include('donations::public._edit', ['links' => \Modules\Donations\Support\FrontEdit::forModulePage('thanks', $locale), 'label' => 'strona modułu'])
            @if ($blocksHtml)
                <div class="dn-blocks prose max-w-none">{!! $blocksHtml !!}</div>
            @endif
            @if ($payment->is_test)<p class="dn-alert dn-alert--info" role="note">{{ $t('test.banner') }}</p>@endif
            @if ($campaign && $payment->status !== 'failed' && $payment->status !== 'cancelled')
                <p><a href="{{ route('donations.show', $campaign) }}?lang={{ $locale }}">{{ $t('thanks.back') }}</a></p>
            @endif
        </div>
    </div>
</div>
@endsection
