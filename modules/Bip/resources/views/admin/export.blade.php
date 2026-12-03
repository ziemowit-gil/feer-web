@extends('admin.layout')

@section('title', 'BIP — eksport i kopie')

@section('content')
    @include('bip::admin.nav-tabs')
    <div class="space-y-4">
        <section class="rounded-md bg-white p-6" aria-labelledby="ex-h">
            <h2 id="ex-h" class="text-base font-bold text-ink">Eksport całego BIP</h2>
            <p class="mt-2 text-sm text-gray-700">Paczka ZIP: <strong>bip.xml</strong> (podmiot, menu przedmiotowe, wszystkie dokumenty z metryczką, wersjami i powodami zmian, także archiwalne), <strong>html/</strong> (kopia do przeglądania bez CMS) i <strong>pliki/</strong> (załączniki). Eksport trafia do dziennika zdarzeń.</p>
            <form method="POST" action="{{ route('admin.bip-eksport.download') }}" class="mt-3">
                @csrf
                <button type="submit" class="rounded bg-brand-dark px-5 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">
                    <i class="fa-solid fa-file-zipper" aria-hidden="true"></i> Pobierz eksport BIP (ZIP)
                </button>
            </form>
            <p class="mt-3 text-xs text-gray-700">Z wiersza poleceń: <code>php artisan bip:export</code> (opcja <code>--site=</code> dla witryny sieci).</p>
        </section>
        <section class="rounded-md bg-white p-6" aria-labelledby="bk-h">
            <h2 id="bk-h" class="text-base font-bold text-ink">Kopie zapasowe</h2>
            <p class="mt-2 text-sm text-gray-700">Pełne kopie bazy i plików (także BIP) robi moduł Kopie zapasowe — automatycznie według harmonogramu i na żądanie.</p>
            @if (\Illuminate\Support\Facades\Route::has('admin.kopie.index') && auth()->user()?->isAdmin())
                <p class="mt-2"><a href="{{ route('admin.kopie.index') }}" class="text-sm font-bold text-brand-dark underline">Przejdź do kopii zapasowych</a></p>
            @endif
        </section>
    </div>
@endsection
