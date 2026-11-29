@extends('layouts.site')
@php $t = fn (string $k, array $r = []) => \Modules\Donations\Services\Texts::get($k, $r, $locale); @endphp
@section('title', $t('thanks.title') . ' — ' . ($siteSettings->site_name ?? config('app.name')))
@section('content')
@include('donations::public._style')
{!! \Modules\Donations\Services\Themes::style(\Modules\Donations\Services\Themes::resolve($campaign)) !!}
<div class="dn" lang="{{ $locale }}">
    <div class="dn-wrap" style="max-width:44rem">
        <div class="dn-card">
            @if ($payment->status === 'completed')
                <h1>{{ $t('thanks.title') }}</h1>
                <p class="dn-alert dn-alert--ok" role="status">{{ $t('thanks.completed', ['amount' => $amount, 'email' => $payment->snapshot('email')]) }}</p>
                @if ($campaign?->tr('thank_you', $locale))
                    @foreach (preg_split('/\n\s*\n/', trim($campaign->tr('thank_you', $locale))) as $para)<p>{!! nl2br(e($para)) !!}</p>@endforeach
                @endif
            @elseif ($payment->status === 'pending')
                <h1>{{ $t('thanks.title') }}</h1>
                <p class="dn-alert dn-alert--info" role="status">{{ $t('thanks.pending') }}</p>
            @else
                <h1>{{ $t('thanks.failed') }}</h1>
                <p class="dn-alert dn-alert--error" role="alert">{{ $t('thanks.failed') }}</p>
                @if ($campaign)<p><a class="dn-btn" href="{{ route('donations.show', $campaign) }}?lang={{ $locale }}">{{ $t('thanks.retry') }}</a></p>@endif
            @endif
        @include('donations::public._edit', ['links' => \Modules\Donations\Support\FrontEdit::forModulePage('thanks', $locale), 'label' => 'strona modułu'])
            @if ($blocksHtml = \Modules\Donations\Services\ContentPages::html('thanks', $locale))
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
