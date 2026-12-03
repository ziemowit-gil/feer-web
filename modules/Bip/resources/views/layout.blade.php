{{--
    Wspólny układ podstron modułu BIP: nagłówek BIP, menu boczne i treść (jak bip/show i bip/changelog).
    Sekcje: bip_title (nagłówek pasa), bip_sub, bip_body.
--}}
@extends('layouts.site')

@section('minimal_header', '1')

@section('content')
    @php $feer = ($siteSettings->site_template ?? 'default') === 'feer'; @endphp
    @include('bip._head', ['bipTitle' => trim($__env->yieldContent('bip_title')), 'bipSub' => trim($__env->yieldContent('bip_sub'))])
    <div class="bip-wrap">
        <aside class="{{ $feer ? '' : 'lg:border-r lg:border-gray-100 lg:pr-6' }}">
            @include('bip._sidebar')
        </aside>
        <div class="min-w-0">
            @yield('bip_body')
        </div>
    </div>
@endsection
