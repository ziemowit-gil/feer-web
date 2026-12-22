{{-- Program i informacje praktyczne meetupu na stronie wydarzenia (szablon „ready4it”). Zmienna: $meetup. --}}
@if ($meetup->talks->isNotEmpty())
    <section class="r4-block"><h2>Program</h2>
        <ol class="r4-talks">
            @foreach ($meetup->talks as $talk)
                <li>
                    <div class="r4-talk-when">@if ($talk->starts_at)<strong>{{ $talk->starts_at }}</strong>@endif<span>{{ \Modules\Ready4IT_Meetupy\Models\MeetupTalk::KINDS[$talk->kind] ?? '' }}@if ($talk->room), {{ $talk->room }}@endif</span></div>
                    <div>
                        <h3>{{ $talk->title }}</h3>
                        @if ($talk->speaker)
                            <p class="r4-talk-who">@if ($talk->speaker_url)<a href="{{ $talk->speaker_url }}" target="_blank" rel="noopener">{{ $talk->speaker }}<span class="sr-only"> (otwiera się w nowej karcie)</span></a>@else{{ $talk->speaker }}@endif{{ $talk->speaker_role ? ', '.$talk->speaker_role : '' }}</p>
                        @endif
                        @if ($talk->description)<p class="whitespace-pre-line">{{ $talk->description }}</p>@endif
                    </div>
                </li>
            @endforeach
        </ol>
    </section>
@endif
@foreach (['directions' => 'Dojazd i wejście', 'to_bring' => 'Co zabrać', 'minors_info' => 'Dla osób poniżej 18 lat'] as $field => $label)
    @if ($meetup->$field)
        <section class="r4-block"><h2>{{ $label }}</h2><p class="r4-prose mt-4 whitespace-pre-line">{{ $meetup->$field }}</p></section>
    @endif
@endforeach
@if ($meetup->event->isPast() && ($meetup->recording_url || $meetup->materials_url))
    <section class="r4-block"><h2>Po spotkaniu</h2>
        <ul class="r4-linklist mt-4">
            @if ($meetup->recording_url)<li><a href="{{ $meetup->recording_url }}">Nagranie <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></li>@endif
            @if ($meetup->materials_url)<li><a href="{{ $meetup->materials_url }}">Prezentacje i materiały <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></li>@endif
        </ul>
    </section>
@endif
