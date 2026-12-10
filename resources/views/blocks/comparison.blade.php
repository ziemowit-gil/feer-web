{{-- Blok „Tabela porównawcza” (App\Support\Blocks\Types\ComparisonBlock): nagłówki kolumn i wierszy z zakresem, „tak”/„nie” jako znacznik + tekst. --}}
@php($tag = 'h'.$a['level'])
<div class="content-comparison">
    @if($a['title'] !== '')
        <{{ $tag }} class="content-comparison-title">{{ $a['title'] }}</{{ $tag }}>
    @endif
    <div class="content-comparison-scroll" role="region" aria-label="{{ $a['caption'] }}" tabindex="0">
        <table class="content-comparison-table">
            <caption class="sr-only">{{ $a['caption'] }}</caption>
            <thead>
                <tr>
                    <td></td>
                    @foreach($a['columns'] as $col)
                        <th scope="col"@if($col['highlight']) class="is-highlight"@endif>{{ $col['name'] }}@if($col['highlight'])<span class="sr-only"> (polecany wariant)</span>@endif</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($a['rows'] as $row)
                    <tr>
                        <th scope="row">{{ $row['feature'] }}</th>
                        @foreach($row['cells'] as $i => $cell)
                            @php($kind = \App\Support\Blocks\Types\ComparisonBlock::cellKind($cell))
                            <td @class(['is-highlight' => $a['columns'][$i]['highlight'] ?? false, 'is-yes' => $kind === 'yes', 'is-no' => $kind === 'no'])>
                                @if($kind === 'yes')
                                    <span class="content-comparison-mark" aria-hidden="true">✓</span><span class="sr-only">Tak</span>
                                @elseif($kind === 'no')
                                    <span class="content-comparison-mark" aria-hidden="true">—</span><span class="sr-only">Nie</span>
                                @else
                                    {{ $cell }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
