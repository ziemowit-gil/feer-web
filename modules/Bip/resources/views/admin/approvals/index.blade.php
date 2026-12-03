@extends('admin.layout')

@section('title', 'BIP — do zatwierdzenia')

@section('content')
    @include('bip::admin.nav-tabs')
    @if (session('status'))
        <div role="status" class="mb-4 rounded-md bg-brand-light px-4 py-3 text-sm text-ink">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="mb-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-800"><ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <p class="mb-4 text-sm text-gray-700">Dokumenty i zmiany zgłoszone przez redaktorów wprowadzających. Zatwierdzenie publikuje je i wpisuje Cię w metryczce jako zatwierdzającego.</p>

    @forelse ($documents as $doc)
        @php $changes = json_decode((string) $doc->pending_changes, true) ?: []; @endphp
        <article class="mb-4 rounded-md bg-white p-5" aria-labelledby="ap-{{ $doc->id }}">
            <h2 id="ap-{{ $doc->id }}" class="text-base font-bold text-ink">{{ $changes['title'] ?? $doc->title }}</h2>
            <p class="mt-1 text-sm text-gray-700">
                {{ $changes ? 'Zmiana opublikowanego dokumentu' : 'Nowy dokument do publikacji' }}
                · dział: {{ $doc->categoryLabel() }}
                · zgłosił(a): {{ $doc->submittedBy?->name ?? '—' }}, {{ $doc->updated_at->format('d.m.Y H:i') }}
            </p>
            @if (! empty($changes['_reason']))
                <p class="mt-1 text-sm text-ink"><strong>Powód zmiany:</strong> {{ $changes['_reason'] }}</p>
            @endif
            @if ($changes)
                <details class="mt-2 text-sm">
                    <summary class="cursor-pointer font-bold">Zmienione pola</summary>
                    <ul class="mt-2 list-inside list-disc text-gray-700">
                        @foreach ($changes as $field => $value)
                            @continue($field === '_reason' || (string) $value === (string) $doc->getRawOriginal($field))
                            <li>{{ $field }}: {{ \Illuminate\Support\Str::limit(strip_tags((string) $value), 200) }}</li>
                        @endforeach
                    </ul>
                </details>
            @endif
            <div class="mt-3 flex flex-wrap items-end gap-3">
                <a href="{{ route('admin.bip-dokumenty.edit', $doc) }}" class="text-sm font-bold text-brand-dark underline">Otwórz dokument<span class="sr-only"> {{ $doc->title }}</span></a>
                <form method="POST" action="{{ route('admin.bip-akceptacja.approve', $doc) }}">
                    @csrf
                    <button type="submit" class="rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">Zatwierdź i opublikuj<span class="sr-only"> {{ $doc->title }}</span></button>
                </form>
                <form method="POST" action="{{ route('admin.bip-akceptacja.reject', $doc) }}" class="flex flex-wrap items-end gap-2">
                    @csrf
                    <div>
                        <label for="rj-{{ $doc->id }}" class="mb-1 block text-xs font-bold">Powód odrzucenia</label>
                        <input type="text" id="rj-{{ $doc->id }}" name="reason" required maxlength="500" class="rounded border-gray-500 text-sm focus-visible:ring-2 focus-visible:ring-brand-dark">
                    </div>
                    <button type="submit" class="rounded border-2 border-ink px-4 py-1.5 text-sm font-bold text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">Odrzuć<span class="sr-only"> {{ $doc->title }}</span></button>
                </form>
            </div>
        </article>
    @empty
        <p class="rounded-md bg-white p-6 text-sm text-gray-700">Nic nie czeka na zatwierdzenie.</p>
    @endforelse
@endsection
