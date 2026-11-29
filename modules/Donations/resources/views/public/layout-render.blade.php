{{--
    Składa stronę zbiórki z sekcji według układu ($dnLayout, Modules\Donations\Services\Layouts).
    Kolejność w kodzie strony = kolejność wzrokowa (czytniki ekranu czytają w tej samej kolejności).
    Dla osób, które mogą edytować kampanię, dochodzi edytor na żywo (_live): ukryte sekcje są wtedy w kodzie
    z atrybutem hidden, żeby dało się je pokazać bez przeładowania.
    Nadpisanie w szablonie witryny: templates/<szablon>/donations/layout-render.blade.php
--}}
@php
    use Modules\Donations\Services\Layouts;
    $dnL = $dnLayout ?? Layouts::standard();
    $dnLive = auth()->check() && \Modules\Donations\Services\ModuleAccess::can(auth()->user(), 'campaigns.manage')
        && app(\Modules\Donations\Services\DonationLicenseService::class)->canManage();
    $dnHidden = $dnL['hidden'] ?? [];
    $dnHero = [];
    if ($dnL['type'] === 'hero') {
        $dnHero = array_values(array_diff(array_intersect(['intro', 'progress'], array_merge($dnL['main'], $dnL['side'])), $dnHidden));
    }
    // Kolumny: wszystkie sekcje (ukryte tylko w trybie edycji), bez tych z banera.
    $dnCol = fn (string $c) => array_values(array_filter($dnL[$c] ?? [], fn ($s) => ! in_array($s, $dnHero, true) && ($dnLive || ! in_array($s, $dnHidden, true))));
    $dnMain = $dnCol('main');
    $dnSide = $dnCol('side');
    $dnHasIntro = in_array('intro', array_diff(array_merge($dnL['main'], $dnL['side']), $dnHidden), true);
    $dnOne = in_array($dnL['type'], ['single', 'minimal', 'blocks'], true) || $dnSide === [];
@endphp
@if ($dnLive)
    @include('donations::public._live', ['dnL' => $dnL])
@endif
@unless ($dnHasIntro)<h1 class="dn-sr">{{ $title }}</h1>@endunless
@if ($dnHero !== [])
    <div class="dn-hero" data-dn-col="hero">
        @foreach ($dnHero as $s)<div class="dn-sec dn-sec--{{ $s }}" data-dn-sec="{{ $s }}">@include(Layouts::section($s))</div>@endforeach
    </div>
@endif
@if ($dnOne)
    <div class="dn-single" data-dn-col="main">
        @foreach (array_merge($dnMain, $dnSide) as $s)
            <div class="dn-sec dn-sec--{{ $s }}" data-dn-sec="{{ $s }}" @if (in_array($s, $dnHidden, true)) hidden data-dn-hidden="1" @endif>@include(Layouts::section($s))</div>
        @endforeach
    </div>
@else
    <div class="dn-grid {{ $dnL['type'] === 'columns_left' ? 'dn-grid--left' : '' }}">
        @foreach ($dnL['type'] === 'columns_left' ? ['side' => $dnSide, 'main' => $dnMain] : ['main' => $dnMain, 'side' => $dnSide] as $col => $list)
            <div data-dn-col="{{ $col }}">
                @foreach ($list as $s)
                    <div class="dn-sec dn-sec--{{ $s }}" data-dn-sec="{{ $s }}" @if (in_array($s, $dnHidden, true)) hidden data-dn-hidden="1" @endif>@include(Layouts::section($s))</div>
                @endforeach
            </div>
        @endforeach
    </div>
@endif
