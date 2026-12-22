@extends('layouts.site')

@php $event = $registration->meetup->event; $active = $registration->status !== \Modules\Ready4IT_Meetupy\Models\MeetupRegistration::CANCELLED; @endphp

@section('title', 'Twój zapis: ' . $event->title)

@section('content')
<section class="mx-auto w-full max-w-3xl px-5 py-16" aria-labelledby="mt-manage-title">
    <h1 id="mt-manage-title" class="text-4xl font-bold text-ink">{{ $event->title }}</h1>
    <p class="mt-5 text-lg" role="status">
        @if (! $active)
            Twój zapis jest anulowany.
        @elseif ($registration->status === \Modules\Ready4IT_Meetupy\Models\MeetupRegistration::WAITING)
            Jesteś na liście rezerwowej. Napiszemy, gdy zwolni się miejsce.
        @else
            Masz miejsce na tym spotkaniu.
        @endif
    </p>
    <p class="mt-3 text-lg">{{ $event->dateRangeLabel() }}<br>{{ $event->location ?: $event->modeLabel() }}</p>
    @if ($active && ! $event->isPast())
        <form method="POST" action="{{ \Illuminate\Support\Facades\URL::signedRoute('meetupy.cancel', ['registration' => $registration->uuid]) }}" class="mt-8">
            @csrf
            <button type="submit" class="inline-flex min-h-12 items-center rounded-full bg-ink px-6 font-bold text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4">Zwolnij miejsce</button>
        </form>
    @endif
    <p class="mt-8"><a class="font-bold underline underline-offset-4" href="{{ route('events.show', $event) }}">Strona wydarzenia</a></p>
</section>
@endsection
