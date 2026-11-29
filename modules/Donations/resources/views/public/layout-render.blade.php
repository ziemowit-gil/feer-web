{{--
    Składa stronę zbiórki z sekcji według układu ($dnLayout, Modules\Donations\Services\Layouts).
    Kolejność w kodzie strony = kolejność wzrokowa (czytniki ekranu czytają w tej samej kolejności).
    Nadpisanie w szablonie witryny: templates/<szablon>/donations/layout-render.blade.php
--}}
@php
    use Modules\Donations\Services\Layouts;
    $dnL = $dnLayout ?? Layouts::standard();
    $dnMain = Layouts::visible($dnL, 'main');
    $dnSide = Layouts::visible($dnL, 'side');
    $dnHero = [];
    if ($dnL['type'] === 'hero') {
        $dnHero = array_values(array_intersect(['intro', 'progress'], array_merge($dnMain, $dnSide)));
        $dnMain = array_values(array_diff($dnMain, $dnHero));
        $dnSide = array_values(array_diff($dnSide, $dnHero));
    }
    $dnHasIntro = in_array('intro', array_merge($dnMain, $dnSide, $dnHero), true);
    $dnOne = in_array($dnL['type'], ['single', 'minimal', 'blocks'], true) || $dnSide === [];
@endphp
@php $dnEdit = fn (string $sec) => \Modules\Donations\Support\FrontEdit::forSection($sec, $campaign, $locale); @endphp
@if ($dnPageLinks = $dnEdit('page'))
    <div class="dn-edit dn-edit--page" role="group" aria-label="Edytuj stronę zbiórki"><span class="dn-edit__label" aria-hidden="true">✎</span> <strong>Edytuj stronę zbiórki:</strong>@foreach ($dnPageLinks as $l)<a href="{{ $l['url'] }}">{{ $l['label'] }}</a>@endforeach</div>
@endif
@unless ($dnHasIntro)<h1 class="dn-sr">{{ $title }}</h1>@endunless
@if ($dnHero !== [])
    <div class="dn-hero">
        @foreach ($dnHero as $dnSec)@include('donations::public._edit', ['links' => $dnEdit($dnSec), 'label' => Layouts::SECTIONS[$dnSec]])@include(Layouts::section($dnSec))@endforeach
    </div>
@endif
@if ($dnOne)
    <div class="dn-single">
        @foreach (array_merge($dnMain, $dnSide) as $dnSec)<div class="dn-sec dn-sec--{{ $dnSec }}">@include('donations::public._edit', ['links' => $dnEdit($dnSec), 'label' => Layouts::SECTIONS[$dnSec]])@include(Layouts::section($dnSec))</div>@endforeach
    </div>
@else
    <div class="dn-grid {{ $dnL['type'] === 'columns_left' ? 'dn-grid--left' : '' }}">
        @if ($dnL['type'] === 'columns_left')
            <div>@foreach ($dnSide as $dnSec)<div class="dn-sec dn-sec--{{ $dnSec }}">@include('donations::public._edit', ['links' => $dnEdit($dnSec), 'label' => Layouts::SECTIONS[$dnSec]])@include(Layouts::section($dnSec))</div>@endforeach</div>
            <div>@foreach ($dnMain as $dnSec)<div class="dn-sec dn-sec--{{ $dnSec }}">@include('donations::public._edit', ['links' => $dnEdit($dnSec), 'label' => Layouts::SECTIONS[$dnSec]])@include(Layouts::section($dnSec))</div>@endforeach</div>
        @else
            <div>@foreach ($dnMain as $dnSec)<div class="dn-sec dn-sec--{{ $dnSec }}">@include('donations::public._edit', ['links' => $dnEdit($dnSec), 'label' => Layouts::SECTIONS[$dnSec]])@include(Layouts::section($dnSec))</div>@endforeach</div>
            <div>@foreach ($dnSide as $dnSec)<div class="dn-sec dn-sec--{{ $dnSec }}">@include('donations::public._edit', ['links' => $dnEdit($dnSec), 'label' => Layouts::SECTIONS[$dnSec]])@include(Layouts::section($dnSec))</div>@endforeach</div>
        @endif
    </div>
@endif
