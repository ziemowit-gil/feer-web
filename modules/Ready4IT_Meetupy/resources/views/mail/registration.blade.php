@php
    $waiting = $registration->status === \Modules\Ready4IT_Meetupy\Models\MeetupRegistration::WAITING;
    $cancelled = $registration->status === \Modules\Ready4IT_Meetupy\Models\MeetupRegistration::CANCELLED;
@endphp
<div style="font-family:Arial,sans-serif;font-size:16px;line-height:1.6;color:#0b1228;max-width:600px">
    <p>Cześć!</p>
    @if ($cancelled)
        <p>Twój zapis na spotkanie <strong>{{ $event->title }}</strong> jest anulowany. Jeśli zmienisz zdanie, zapisz się ponownie na <a href="{{ route('events.show', $event) }}" style="color:#b93e00">stronie wydarzenia</a>.</p>
    @else
        @if ($waiting)
            <p>Wszystkie miejsca na <strong>{{ $event->title }}</strong> są zajęte, więc jesteś na liście rezerwowej. Napiszemy, gdy zwolni się miejsce.</p>
        @elseif ($promoted)
            <p>Zwolniło się miejsce i jest Twoje. Do zobaczenia na <strong>{{ $event->title }}</strong>!</p>
        @else
            <p>Masz miejsce na <strong>{{ $event->title }}</strong>. Do zobaczenia!</p>
        @endif
        <p>
            <strong>Termin:</strong> {{ $event->dateRangeLabel() }}<br>
            <strong>Miejsce:</strong> {{ $event->location ?: $event->modeLabel() }}
        </p>
        @if (! $waiting && $registration->meetup->directions)
            <p><strong>Dojazd i wejście:</strong><br>{!! nl2br(e($registration->meetup->directions)) !!}</p>
        @endif
        @if (! $waiting && $registration->meetup->to_bring)
            <p><strong>Co zabrać:</strong><br>{!! nl2br(e($registration->meetup->to_bring)) !!}</p>
        @endif
        <p>Nie możesz przyjść? <a href="{{ $registration->manageUrl() }}" style="color:#b93e00">Zwolnij miejsce</a>, ktoś inny z niego skorzysta.</p>
    @endif
    <p>{{ \App\Models\SiteSetting::current()->site_name }}</p>
</div>
