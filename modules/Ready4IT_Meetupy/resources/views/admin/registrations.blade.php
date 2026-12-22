@extends('admin.layout')

@section('title', 'Uczestnicy: ' . $event->title)

@php
    $confirmed = $registrations->where('status', 'confirmed');
    $btn = 'rounded px-3 py-2 text-sm font-bold hover:bg-gray-100';
@endphp

@section('content')
    @if (session('status'))<p class="mb-4 rounded-md bg-brand-light px-4 py-2 text-sm text-ink" role="status">{{ session('status') }}</p>@endif
    <p class="mb-4 flex flex-wrap gap-4 text-sm font-bold">
        <a class="text-brand-dark underline" href="{{ route('admin.meetupy.index') }}">Wszystkie meetupy</a>
        <a class="text-brand-dark underline" href="{{ route('admin.meetupy.edit', $event) }}">Dane meetupu</a>
        @if ($registrations->isNotEmpty())<a class="text-brand-dark underline" href="{{ route('admin.meetupy.registrations.export', $event) }}">Pobierz CSV</a>@endif
    </p>
    <p class="mb-4">{{ $event->dateRangeLabel() }}. Potwierdzeni: <strong>{{ $confirmed->count() }}{{ $meetup->seats ? ' z '.$meetup->seats : '' }}</strong>, lista rezerwowa: <strong>{{ $registrations->where('status', 'waitlist')->count() }}</strong>, obecni: <strong>{{ $confirmed->whereNotNull('attended_at')->count() }}</strong>.</p>

    <div class="overflow-x-auto rounded-md bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50"><tr>
                <th scope="col" class="px-4 py-3">Osoba</th><th scope="col" class="px-4 py-3">Szkoła, uczelnia lub firma</th><th scope="col" class="px-4 py-3">Uwagi</th><th scope="col" class="px-4 py-3">Status</th><th scope="col" class="px-4 py-3"><span class="sr-only">Akcje</span></th>
            </tr></thead>
            <tbody>
                @forelse ($registrations as $r)
                    <tr>
                        <td class="px-4 py-3"><strong>{{ $r->name }}</strong><br><a class="text-brand-dark underline" href="mailto:{{ $r->email }}">{{ $r->email }}</a></td>
                        <td class="px-4 py-3">{{ $r->affiliation }}</td>
                        <td class="px-4 py-3">{{ collect([$r->is_minor ? 'Poniżej 18 lat' : null, $r->needs])->filter()->implode('. ') }}</td>
                        <td class="whitespace-nowrap px-4 py-3">{{ $r->statusLabel() }}{{ $r->attended_at ? ', na miejscu' : '' }}</td>
                        <td class="px-4 py-3"><div class="flex justify-end gap-1 whitespace-nowrap">
                            @if ($r->status === 'confirmed')
                                <form method="POST" action="{{ route('admin.meetupy.registrations.attendance', [$event, $r->id]) }}">@csrf<button class="{{ $btn }} text-brand-dark">{{ $r->attended_at ? 'Cofnij obecność' : 'Obecność' }}<span class="sr-only">: {{ $r->name }}</span></button></form>
                            @endif
                            @if ($r->status !== 'cancelled')
                                <form method="POST" action="{{ route('admin.meetupy.registrations.cancel', [$event, $r->id]) }}" onsubmit="return confirm('Wypisać tę osobę? Dostanie wiadomość.')">@csrf<button class="{{ $btn }} text-ink">Wypisz<span class="sr-only">: {{ $r->name }}</span></button></form>
                            @endif
                            <form method="POST" action="{{ route('admin.meetupy.registrations.destroy', [$event, $r->id]) }}" onsubmit="return confirm('Usunąć zapis i dane tej osoby? Tego nie można cofnąć.')">@csrf @method('DELETE')<button class="{{ $btn }} text-red-700">Usuń<span class="sr-only">: {{ $r->name }}</span></button></form>
                        </div></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-muted">Nikt się jeszcze nie zapisał.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($event->isPast() && $registrations->isNotEmpty())
        <form class="mt-6" method="POST" action="{{ route('admin.meetupy.registrations.purge', $event) }}" onsubmit="return confirm('Usunąć dane wszystkich uczestników? Tego nie można cofnąć. Jeśli potrzebujesz listy, najpierw pobierz CSV.')">@csrf @method('DELETE')
            <button class="rounded bg-red-700 px-4 py-2 text-sm font-bold text-white hover:bg-red-800">Usuń dane wszystkich uczestników</button>
        </form>
    @endif
@endsection
