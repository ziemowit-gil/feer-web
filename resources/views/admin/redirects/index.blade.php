@extends('admin.layout')

@section('title', 'Przekierowania 301')

@section('content')
    {{-- data-request-url: wspólny adres handlerów AJAX (HandlesCmsAjax) dla formularza, filtra i przycisków listy. --}}
    <div class="max-w-4xl space-y-6" data-request-url="{{ route('admin.przekierowania.ajax') }}">
        <p class="text-sm text-muted">Stałe przekierowania (301) — przydatne po zmianie adresów lub przeprowadzce. Ścieżka źródłowa to adres na tej stronie (np. <code>/stary-adres</code>), cel to ścieżka <code>/nowy</code> lub pełny URL. Przekierowania wchodzą też do paczki eksportu treści.</p>

        {{-- Dodawanie --}}
        <form method="POST" action="{{ route('admin.przekierowania.store') }}" class="p-5 rounded-md bg-white"
            data-request="onCreate"
            data-request-include="#redirects-q"
            data-request-update="#redirects-rows: 'admin.redirects.partials.list', #redirects-count: 'admin.redirects.partials.count'"
            data-request-reset>
            @csrf
            <div class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                <div>
                    <label for="from_path" class="mb-1 block text-sm font-bold">Ścieżka źródłowa</label>
                    <input type="text" id="from_path" name="from_path" value="{{ old('from_path') }}" placeholder="/stary-adres" required
                        class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                    @error('from_path') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="to_url" class="mb-1 block text-sm font-bold">Cel</label>
                    <input type="text" id="to_url" name="to_url" value="{{ old('to_url') }}" placeholder="/nowy-adres lub https://…" required
                        class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                    @error('to_url') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="rounded bg-brand-dark px-5 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">Dodaj</button>
            </div>
        </form>

        {{-- CSV import/eksport --}}
        <div class="flex flex-wrap items-center gap-3 p-4 rounded-md bg-white">
            <a href="{{ route('admin.przekierowania.export') }}" class="inline-flex items-center gap-2 rounded-md px-4 py-2 text-sm font-bold text-ink hover:text-brand-dark bg-gray-100 hover:bg-brand-light">
                <i class="fa-solid fa-file-csv" aria-hidden="true"></i> Eksport CSV
            </a>
            <form method="POST" action="{{ route('admin.przekierowania.import') }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                @csrf
                <input type="file" name="file" accept=".csv,text/csv" required
                    class="text-sm text-muted file:mr-2 file:cursor-pointer file:rounded file:border-0 file:bg-brand-dark file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-white hover:file:bg-brand-dark">
                <button type="submit" class="rounded border border-brand-dark px-4 py-2 text-sm font-bold text-brand-dark hover:bg-brand-light">Importuj CSV</button>
            </form>
            <span class="text-xs text-muted">Kolumny CSV: <code>from_path, to_url, is_active</code>.</span>
        </div>

        {{-- Filtr: lista odświeża się podczas pisania (onFilter), wynik ogłasza region statusu. --}}
        <div class="flex flex-wrap items-end gap-3">
            <div class="grow">
                <label for="redirects-q" class="mb-1 block text-sm font-bold">Szukaj przekierowań</label>
                <input type="search" id="redirects-q" name="q" autocomplete="off" placeholder="np. /stary-adres"
                    class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark"
                    data-request="onFilter"
                    data-request-update="#redirects-rows: 'admin.redirects.partials.list', #redirects-count: 'admin.redirects.partials.count'">
            </div>
            <p id="redirects-count" role="status" aria-live="polite" class="pb-2 text-sm text-muted">@include('admin.redirects.partials.count')</p>
        </div>

        {{-- Lista --}}
        <div class="overflow-x-auto rounded-md bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-100 text-xs font-bold uppercase text-muted">
                    <tr>
                        <th class="px-4 py-3">Ze ścieżki</th>
                        <th class="px-4 py-3">Do</th>
                        <th class="px-4 py-3">Aktywne</th>
                        <th class="px-4 py-3">Trafienia</th>
                        <th class="px-4 py-3 text-right">Akcje</th>
                    </tr>
                </thead>
                <tbody id="redirects-rows" class="divide-y divide-gray-100">
                    @include('admin.redirects.partials.list')
                </tbody>
            </table>
        </div>
    </div>
@endsection
