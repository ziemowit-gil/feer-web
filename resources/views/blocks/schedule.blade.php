{{-- Blok „Harmonogram projektu” (App\Support\Blocks\Types\ScheduleBlock): lista uporządkowana, daty w <time>, status = kropka + tekst. --}}
@php
    use App\Support\Blocks\Types\ScheduleBlock;
    $tag = 'h'.$a['level'];
    $taskTag = 'h'.min(6, (int) $a['level'] + ($a['title'] !== '' ? 1 : 0));
@endphp
<div class="content-schedule">
    @if($a['title'] !== '')
        <{{ $tag }} class="content-schedule-title">{{ $a['title'] }}</{{ $tag }}>
    @endif
    <ol class="content-schedule-list">
        @foreach($a['items'] as $item)
            @php($status = $a['show_status'] ? ScheduleBlock::status($item) : null)
            <li @class(['content-schedule-item', 'is-'.$status => $status !== null])>
                <{{ $taskTag }} class="content-schedule-task">{{ $item['task'] }}</{{ $taskTag }}>
                @if($item['start'] !== '' || $item['end'] !== '' || $status !== null)
                    <p class="content-schedule-meta">
                        @if($item['start'] !== '' && $item['end'] !== '')
                            <span class="content-schedule-dates"><time datetime="{{ $item['start'] }}">{{ ScheduleBlock::formatDate($item['start']) }}</time> – <time datetime="{{ $item['end'] }}">{{ ScheduleBlock::formatDate($item['end']) }}</time></span>
                        @elseif($item['start'] !== '')
                            <span class="content-schedule-dates">od <time datetime="{{ $item['start'] }}">{{ ScheduleBlock::formatDate($item['start']) }}</time></span>
                        @elseif($item['end'] !== '')
                            <span class="content-schedule-dates">do <time datetime="{{ $item['end'] }}">{{ ScheduleBlock::formatDate($item['end']) }}</time></span>
                        @endif
                        @if($status !== null)
                            <span class="content-schedule-status"><span class="content-schedule-dot" aria-hidden="true"></span><span class="sr-only">Status: </span>{{ ScheduleBlock::STATUSES[$status] }}</span>
                        @endif
                    </p>
                @endif
                @if($item['text'] !== '')
                    @foreach(preg_split('/\n{2,}/', $item['text']) as $para)
                        <p class="content-schedule-text">{!! nl2br(e($para), false) !!}</p>
                    @endforeach
                @endif
                @if($item['owner'] !== '')
                    <p class="content-schedule-owner">Realizuje: {{ $item['owner'] }}</p>
                @endif
            </li>
        @endforeach
    </ol>
</div>
