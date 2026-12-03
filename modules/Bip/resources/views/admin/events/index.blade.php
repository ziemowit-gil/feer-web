@extends('admin.layout')

@section('title', 'BIP — dziennik zdarzeń')

@section('content')
    @include('bip::admin.nav-tabs')
    @php $inputCls = 'rounded border-gray-500 text-sm focus-visible:ring-2 focus-visible:ring-brand-dark'; @endphp

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-3 rounded-md bg-white p-4" aria-label="Filtry dziennika zdarzeń">
        <div>
            <label for="ev-typ" class="mb-1 block text-xs font-bold">Rodzaj</label>
            <select id="ev-typ" name="typ" class="{{ $inputCls }}">
                <option value="">Wszystkie</option>
                @foreach (\Modules\Bip\Http\Controllers\Admin\BipEventLogController::TYPES as $k => $label)
                    <option value="{{ $k }}" @selected(($filters['typ'] ?? '') === $k)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="ev-od" class="mb-1 block text-xs font-bold">Od</label>
            <input type="date" id="ev-od" name="od" value="{{ $filters['od'] ?? '' }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label for="ev-do" class="mb-1 block text-xs font-bold">Do</label>
            <input type="date" id="ev-do" name="do" value="{{ $filters['do'] ?? '' }}" class="{{ $inputCls }}">
        </div>
        <button type="submit" class="rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">Pokaż</button>
    </form>

    <div class="overflow-x-auto rounded-md bg-white">
        <table class="w-full text-left text-sm">
            <caption class="sr-only">Dziennik zdarzeń BIP, od najnowszych</caption>
            <thead class="bg-gray-100 text-xs font-bold uppercase text-gray-700">
                <tr>
                    <th scope="col" class="px-4 py-3">Data i godzina</th>
                    <th scope="col" class="px-4 py-3">Zdarzenie</th>
                    <th scope="col" class="px-4 py-3">Dotyczy</th>
                    <th scope="col" class="px-4 py-3">Osoba</th>
                    <th scope="col" class="px-4 py-3">Adres IP</th>
                    <th scope="col" class="px-4 py-3">Szczegóły</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($entries as $e)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-3"><time datetime="{{ $e->created_at->toIso8601String() }}">{{ $e->created_at->format('d.m.Y H:i:s') }}</time></td>
                        <td class="px-4 py-3 font-semibold text-ink">{{ \Modules\Bip\Http\Controllers\Admin\BipEventLogController::LABELS[$e->event] ?? $e->eventLabel() }}</td>
                        <td class="px-4 py-3">{{ $e->subject_type ? $e->subjectLabel().': ' : '' }}{{ $e->subject_label ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $e->user_name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $e->properties?->get('ip') ?? '—' }}</td>
                        <td class="px-4 py-3 text-gray-700">
                            @if ($reason = $e->properties?->get('reason'))<span class="block">Powód: {{ $reason }}</span>@endif
                            @foreach (array_slice($e->changes(), 0, 4) as $c)
                                <span class="block">{{ $c['field'] }}: {{ is_scalar($c['old']) ? $c['old'] : '—' }} → {{ is_scalar($c['new']) ? $c['new'] : '—' }}</span>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-700">Brak zdarzeń.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($entries->hasPages())<div class="mt-4">{{ $entries->links() }}</div>@endif
@endsection
