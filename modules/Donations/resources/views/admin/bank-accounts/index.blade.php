@extends('admin.layout')
@section('title', 'Rachunki bankowe')
@section('content')
    @include('donations::admin.partials.nav')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">Rachunki do wpłat bez prowizji. Dla rachunków w PLN strona kampanii pokazuje kod QR przelewu (standard ZBP).</p>
        <a href="{{ route('admin.donations_module.rachunki.create') }}" class="rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink"><i class="fa-solid fa-plus" aria-hidden="true"></i> Nowy rachunek</a>
    </div>
    <div class="overflow-x-auto rounded-md bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-100 text-xs font-bold uppercase text-muted"><tr><th class="px-3 py-3">Nazwa</th><th class="px-3 py-3">Waluta</th><th class="px-3 py-3">Numer</th><th class="px-3 py-3">Odbiorca</th><th class="px-3 py-3">Stan</th></tr></thead>
            <tbody>
            @forelse ($accounts as $a)
                <tr class="border-t border-gray-100"><td class="px-3 py-2"><a class="font-bold text-brand-dark hover:underline" href="{{ route('admin.donations_module.rachunki.edit', $a) }}">{{ $a->tr('label', 'pl') }}</a></td><td class="px-3 py-2">{{ $a->currency }}</td>
                    <td class="px-3 py-2 font-mono text-xs">{{ $a->formattedIban() }}</td><td class="px-3 py-2">{{ $a->recipient }}</td><td class="px-3 py-2">{{ $a->is_active ? 'aktywny' : 'ukryty' }}</td></tr>
            @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-muted">Brak rachunków.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
