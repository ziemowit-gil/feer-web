@extends('admin.layout')

@section('title', 'BIP — dokumenty publiczne')

@section('content')
    @include('bip::admin.nav-tabs')

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">
            Dokumenty Biuletynu Informacji Publicznej (strona <a href="{{ \App\Models\SiteSetting::current()->bipHref() ?? route('bip') }}" target="_blank" rel="noopener" class="text-brand-dark underline">{{ \App\Models\SiteSetting::current()->isBipSite() ? 'BIP' : '/bip' }}</a>).
        </p>
        <a href="{{ route('admin.bip-dokumenty.create') }}"
            class="rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">
            <i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj dokument
        </a>
    </div>

    @if (session('status'))
        <div role="status" class="mb-4 rounded-md bg-brand-light px-4 py-3 text-sm text-ink">
            {{ session('status') }}
        </div>
    @endif

    <div class="overflow-x-auto rounded-md bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-100 text-xs font-bold uppercase text-muted">
                <tr>
                    <th class="px-4 py-3">Tytuł</th>
                    <th class="px-4 py-3">Kategoria</th>
                    <th class="px-4 py-3">Widoczność</th>
                    <th class="px-4 py-3">Pliki</th>
                    <th class="px-4 py-3">Dodał/-a</th>
                    <th class="px-4 py-3">Data dodania</th>
                    <th class="px-4 py-3 text-right">Akcje</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($documents as $document)
                    <tr>
                        <th scope="row" class="px-4 py-3 font-semibold text-ink">
                            <a href="{{ route('admin.bip-dokumenty.edit', $document) }}" class="hover:text-brand-dark hover:underline">
                                {{ $document->title }}
                            </a>
                        </th>
                        <td class="px-4 py-3">
                            <span class="text-xs font-bold text-ink"><i class="fa-solid fa-circle-info mr-1 text-brand-dark" aria-hidden="true"></i>
                                {{ $document->categoryLabel() }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @if (\Modules\Bip\Support\BipSchema::document('pending_approval') && $document->pending_approval)
                                <span class="mb-1 block text-xs font-bold text-ink"><i class="fa-solid fa-hourglass-half mr-1" aria-hidden="true"></i>{{ $document->pending_changes ? 'Zmiana do zatwierdzenia' : 'Do zatwierdzenia' }}</span>
                            @elseif (\Modules\Bip\Support\BipSchema::document('pending_approval') && $document->rejection_reason)
                                <span class="mb-1 block text-xs font-bold text-red-800">Odrzucony: {{ \Illuminate\Support\Str::limit($document->rejection_reason, 60) }}</span>
                            @endif
                            @if (\Modules\Bip\Support\BipSchema::document('archived_at') && $document->isArchived())
                                <span class="text-xs font-bold text-ink"><i class="fa-solid fa-box-archive mr-1" aria-hidden="true"></i>Archiwalny</span>
                            @elseif (\Modules\Bip\Support\BipSchema::document('archived_at') && $document->isScheduled())
                                <span class="text-xs font-bold text-ink"><i class="fa-solid fa-calendar-days mr-1" aria-hidden="true"></i>Zaplanowany na {{ $document->published_at->format('d.m.Y H:i') }}</span>
                            @elseif ($document->is_published)
                                <span class="text-xs font-bold text-ink"><i class="fa-solid fa-circle-check mr-1 text-brand-dark" aria-hidden="true"></i>Widoczny</span>
                            @else
                                <span class="text-xs font-bold text-muted">Ukryty</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-muted">
                            {{ $document->getMedia('files')->count() ?: '—' }}
                            {{-- Moduł BIP: uwagi dostępności (alt, nagłówki tabel, PDF-skany). --}}
                            @if ($a11yCount = count(\Modules\Bip\Support\AccessibilityCheck::all($document)))
                                <span class="mt-1 block text-xs font-bold text-red-800"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Uwagi WCAG: {{ $a11yCount }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-muted">
                            {{ $document->creator?->name ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-muted">
                            {{ $document->created_at->format('d.m.Y') }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-3">
                                {{-- Podgląd publiczny --}}
                                @if ($document->is_published)
                                    <a href="{{ $document->publicUrl() }}" target="_blank" rel="noopener"
                                        class="text-muted hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark rounded"
                                        title="Podgląd na stronie">
                                        <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                        <span class="sr-only">Podgląd na stronie — {{ $document->title }}</span>
                                    </a>
                                @endif

                                {{-- Historia zmian --}}
                                <a href="{{ route('admin.historia.index', ['type' => 'bip_document', 'id' => $document->id]) }}"
                                    class="text-muted hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark rounded"
                                    title="Historia zmian">
                                    <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
                                    <span class="sr-only">Historia zmian — {{ $document->title }}</span>
                                </a>

                                {{-- Przełącz widoczność --}}
                                <form method="POST" action="{{ route('admin.bip-dokumenty.widocznosc', $document) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                        class="{{ $document->is_published ? 'text-green-600 hover:text-gray-400' : 'text-gray-400 hover:text-green-600' }} focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark rounded"
                                        title="{{ $document->is_published ? 'Ukryj' : 'Opublikuj' }}">
                                        <i class="fa-solid {{ $document->is_published ? 'fa-eye' : 'fa-eye-slash' }}" aria-hidden="true"></i>
                                        <span class="sr-only">{{ $document->is_published ? 'Ukryj' : 'Opublikuj' }} — {{ $document->title }}</span>
                                    </button>
                                </form>

                                {{-- Edytuj --}}
                                <a href="{{ route('admin.bip-dokumenty.edit', $document) }}"
                                    class="text-brand-dark hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark rounded"
                                    title="Edytuj">
                                    <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                    <span class="sr-only">Edytuj — {{ $document->title }}</span>
                                </a>

                                @if (\Modules\Bip\Support\BipSchema::document('archived_at'))
                                    {{-- W BIP nic się nie kasuje: do archiwum albo z powrotem. --}}
                                    @if ($document->isArchived())
                                        <form method="POST" action="{{ route('admin.bip-dokumenty.z-archiwum', $document) }}">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="text-muted hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark rounded" title="Przywróć z archiwum">
                                                <i class="fa-solid fa-box-open" aria-hidden="true"></i>
                                                <span class="sr-only">Przywróć z archiwum — {{ $document->title }}</span>
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('admin.bip-dokumenty.destroy', $document) }}"
                                            onsubmit="var r = prompt('Powód przeniesienia „{{ addslashes($document->title) }}” do archiwum:', 'Informacja nieaktualna'); if (r === null) return false; this.archive_reason.value = r; return true;">
                                            @csrf @method('DELETE')
                                            <input type="hidden" name="archive_reason" value="">
                                            <button type="submit" class="text-muted hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark rounded" title="Przenieś do archiwum">
                                                <i class="fa-solid fa-box-archive" aria-hidden="true"></i>
                                                <span class="sr-only">Przenieś do archiwum — {{ $document->title }}</span>
                                            </button>
                                        </form>
                                    @endif
                                @else
                                {{-- Usuń --}}
                                <form method="POST" action="{{ route('admin.bip-dokumenty.destroy', $document) }}"
                                    onsubmit="return confirm('Przenieść dokument „{{ addslashes($document->title) }}” do kosza?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="text-muted hover:text-red-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600 rounded"
                                        title="Usuń">
                                        <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                        <span class="sr-only">Usuń — {{ $document->title }}</span>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-muted">
                            Brak dokumentów BIP.
                            <a href="{{ route('admin.bip-dokumenty.create') }}" class="text-brand-dark underline">Dodaj pierwszy dokument</a>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
