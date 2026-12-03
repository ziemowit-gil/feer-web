@extends('admin.layout')

@section('title', 'Działy BIP — menu przedmiotowe')

@section('content')
    @include('bip::admin.nav-tabs')

    @if (session('status'))
        <div role="status" class="mb-4 rounded-md bg-brand-light px-4 py-3 text-sm text-ink">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <p class="mb-4 text-sm text-muted">Menu przedmiotowe Biuletynu według rozporządzenia w sprawie BIP. Dokument przypisujesz do działu w jego formularzu. Pusty dział można usunąć; dział z dokumentami (także archiwalnymi) — nie.</p>

    @php
        $render = function ($nodes, $depth) use (&$render, $counts) {
            foreach ($nodes as $node) {
                echo view('bip::admin.categories.row', ['node' => $node, 'depth' => $depth, 'count' => $counts[$node->id] ?? 0])->render();
                $render($node->children, $depth + 1);
            }
        };
    @endphp
    <div class="overflow-x-auto rounded-md bg-white">
        <table class="w-full text-left text-sm">
            <caption class="sr-only">Działy menu przedmiotowego BIP</caption>
            <thead class="bg-gray-100 text-xs font-bold uppercase text-gray-700">
                <tr>
                    <th scope="col" class="px-4 py-3">Dział</th>
                    <th scope="col" class="px-4 py-3">Opublikowane</th>
                    <th scope="col" class="px-4 py-3">Wymagany</th>
                    <th scope="col" class="px-4 py-3 text-right">Akcje</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @php $render($tree, 0); @endphp
            </tbody>
        </table>
    </div>

    <form method="POST" action="{{ route('admin.bip-dzialy.store') }}" class="mt-6 space-y-4 rounded-md bg-white p-6">
        @csrf
        <h2 class="text-base font-bold text-ink">Dodaj dział</h2>
        @include('bip::admin.categories.fields')
        <button type="submit" class="rounded bg-brand-dark px-5 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">Dodaj dział</button>
    </form>
@endsection
