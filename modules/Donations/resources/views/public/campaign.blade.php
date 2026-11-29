@extends($dnMaster ?? 'layouts.site')
@php
    // Zmienne sekcji (tytuł, kafelki, pomocnicze funkcje błędów…) liczy Modules\Donations\Support\CampaignViewData.
    extract(\Modules\Donations\Support\CampaignViewData::make(compact('campaign', 'locale', 'features', 'gateways', 'preview')));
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

    @if (count(\Modules\Donations\Services\Locale::enabled()) > 1)
    <nav aria-label="{{ $t('form.lang_switch') }}">
        <ul class="dn-lang">
            @foreach (\Modules\Donations\Services\Locale::enabled() as $code => $label)
                <li><a href="{{ $baseUrl }}?lang={{ $code }}{{ $preview ? '&podglad=1' : '' }}" hreflang="{{ $code }}" lang="{{ $code }}" @if ($code === $locale) aria-current="true" @endif>{{ $label }}</a></li>
            @endforeach
        </ul>
    </nav>
    @endif

    @include(\Modules\Donations\Services\Layouts::view('layout-render'))
</div>
</div>
@include('donations::public._form-script')
@endsection
