@extends('layouts.site')
@php $t = fn (string $k, array $r = []) => \Modules\Donations\Services\Texts::get($k, $r, $locale); @endphp
@section('title', $t('manage.title') . ' — ' . ($siteSettings->site_name ?? config('app.name')))
@section('content')
@include('donations::public._style')
{!! \Modules\Donations\Services\Themes::style(\Modules\Donations\Services\Themes::resolve()) !!}
<div class="dn" lang="{{ $locale }}">
    <div class="dn-wrap" style="max-width:40rem">
        <div class="dn-card">
            <h1>{{ $t('manage.title') }}</h1>
            @if (session('dn_status'))<p class="dn-alert dn-alert--ok" role="status">{{ session('dn_status') }}</p>@endif
        @include('donations::public._edit', ['links' => \Modules\Donations\Support\FrontEdit::forModulePage('manage', $locale), 'label' => 'strona modułu'])
        @if ($blocksHtml = \Modules\Donations\Services\ContentPages::html('manage', $locale))
            <div class="dn-blocks prose max-w-none">{!! $blocksHtml !!}</div>
        @endif
            <p>{{ $t('manage.intro') }}</p>
            <form method="POST" action="{{ route('donations.manage.send') }}" novalidate>
                @csrf
                <div class="dn-field">
                    <label for="dn-m-email">{{ $t('manage.email') }}</label>
                    <input class="dn-input" type="email" id="dn-m-email" name="email" required autocomplete="email" value="{{ old('email') }}"
                           @error('email') aria-invalid="true" aria-describedby="err-m-email" @enderror>
                    @error('email')<span class="dn-error" id="err-m-email">{{ $message }}</span>@enderror
                </div>
                <button class="dn-btn" type="submit">{{ $t('manage.send') }}</button>
            </form>
        </div>
    </div>
</div>
@endsection
