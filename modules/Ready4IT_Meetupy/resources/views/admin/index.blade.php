@extends('admin.layout')

@section('title', 'Meetupy')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">Termin, miejsce i opis są w wydarzeniu. Tutaj dodasz program, informacje praktyczne i zapisy.</p>
        <a href="{{ route('admin.wydarzenia.create') }}" class="rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2"><i class="fa-solid fa-plus" aria-hidden="true"></i> Nowe wydarzenie</a>
    </div>
    @if (session('status'))<p class="mb-4 rounded-md bg-brand-light px-4 py-2 text-sm text-ink" role="status">{{ session('status') }}</p>@endif

    <div class="overflow-x-auto rounded-md bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50"><tr>
                <th scope="col" class="px-4 py-3">Wydarzenie</th><th scope="col" class="px-4 py-3">Termin</th><th scope="col" class="px-4 py-3">Zapisy</th><th scope="col" class="px-4 py-3">Uczestnicy</th><th scope="col" class="px-4 py-3"><span class="sr-only">Akcje</span></th>
            </tr></thead>
            <tbody>
                @forelse ($events as $event)
                    @php $meetup = $event->meetup?->setRelation('event', $event); @endphp
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $event->title }}{{ $event->is_published ? '' : ' (szkic)' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $event->shortDateLabel() }}</td>
                        <td class="px-4 py-3">{{ $meetup ? ($meetup->stateLabel() ?? 'Poza modułem') : 'Brak danych meetupu' }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            @if ($meetup)
                                {{ $meetup->confirmed_count }}{{ $meetup->seats ? ' z '.$meetup->seats : '' }}@if ($meetup->waiting_count), rezerwa {{ $meetup->waiting_count }}@endif
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2 whitespace-nowrap">
                                <a class="rounded px-3 py-2 font-bold text-brand-dark hover:bg-brand-light" href="{{ route('admin.meetupy.edit', $event) }}">{{ $meetup ? 'Edytuj' : 'Uzupełnij' }}<span class="sr-only">: {{ $event->title }}</span></a>
                                @if ($meetup)<a class="rounded px-3 py-2 font-bold text-brand-dark hover:bg-brand-light" href="{{ route('admin.meetupy.registrations', $event) }}">Uczestnicy<span class="sr-only">: {{ $event->title }}</span></a>@endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-muted">Dodaj pierwsze wydarzenie, a potem uzupełnij dane meetupu.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $events->links() }}</div>
@endsection
