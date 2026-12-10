{{-- Blok „Logotypy UE” (App\Support\Blocks\Types\EuFundingBlock): zestawienie znaków na białym tle i dane projektu jako lista opisów. --}}
@php
    $details = array_filter([
        'Tytuł projektu' => $a['project'],
        'Beneficjent' => $a['beneficiary'],
        'Program' => $a['program'],
        'Wartość projektu' => $a['value'],
        'Wkład Funduszy Europejskich' => $a['contribution'],
    ], fn ($v) => $v !== '');
@endphp
<section class="content-eufunding" aria-label="Informacja o dofinansowaniu z Funduszy Europejskich">
    <div class="content-eufunding-logos">
        <img src="{{ $a['logos'] }}" alt="{{ $a['alt'] }}" data-no-lazy>
    </div>
    @if($details !== [] || $a['goal'] !== '' || $a['effects'] !== '')
        <dl class="content-eufunding-data">
            @foreach($details as $label => $value)
                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
            @endforeach
            @foreach(['goal' => 'Cel projektu', 'effects' => 'Planowane efekty'] as $key => $label)
                @if($a[$key] !== '')
                    <div class="is-wide"><dt>{{ $label }}</dt><dd>@foreach(preg_split('/\n{2,}/', $a[$key]) as $para)<p>{!! nl2br(e($para), false) !!}</p>@endforeach</dd></div>
                @endif
            @endforeach
        </dl>
    @endif
    @if($a['link'] !== '')
        <p class="content-eufunding-link"><a href="{{ $a['link'] }}">Więcej o projekcie<span class="sr-only">{{ $a['project'] !== '' ? ': '.$a['project'] : '' }}</span></a></p>
    @endif
</section>
