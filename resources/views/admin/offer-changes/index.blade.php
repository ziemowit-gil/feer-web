@extends('admin.layout')

@section('title', 'Nowości i zmiany 2027')

@php use App\Models\OfferDocumentChange; @endphp

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="max-w-2xl text-sm text-muted">Zmiany w ofercie szkoleniowej i w dokumentach na 2027 rok. Na stronie pokazuje je blok „Nowości i zmiany 2027” z edytora blokowego (kategoria Moduły).</p>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.zmiany-2027.create') }}" class="rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj zmianę w ofercie
            </a>
            <a href="{{ route('admin.zmiany-2027.create', ['zakres' => 'document']) }}" class="rounded bg-white px-4 py-2 text-sm font-bold text-brand-dark hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">
                <i class="fa-solid fa-file-circle-plus" aria-hidden="true"></i> Dodaj zmianę w dokumencie
            </a>
        </div>
    </div>

    <nav aria-label="Zakres" class="mb-4 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('admin.zmiany-2027.index') }}" @if(! $scope) aria-current="page" @endif
            class="rounded px-3 py-1.5 font-bold {{ ! $scope ? 'bg-ink text-white' : 'bg-white text-ink hover:bg-brand-light' }}">Wszystkie ({{ $counts->sum() }})</a>
        @foreach (OfferDocumentChange::SCOPES as $key => $label)
            <a href="{{ route('admin.zmiany-2027.index', ['zakres' => $key]) }}" @if($scope === $key) aria-current="page" @endif
                class="rounded px-3 py-1.5 font-bold {{ $scope === $key ? 'bg-ink text-white' : 'bg-white text-ink hover:bg-brand-light' }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
        @endforeach
    </nav>

    @if ($changes->isEmpty())
        <p class="rounded-md bg-white p-6 text-sm text-muted">Nie ma jeszcze żadnych zmian. Dodaj pierwszą przyciskiem powyżej.</p>
    @else
        <div class="overflow-x-auto rounded-md bg-white"
            x-data="{
                dragging: null,
                status: '',
                drop(target) {
                    if (! this.dragging || this.dragging === target) return;
                    const rows = [...this.$refs.body.children];
                    rows.indexOf(this.dragging) < rows.indexOf(target) ? target.after(this.dragging) : target.before(this.dragging);
                    this.save();
                },
                save() {
                    const ids = [...this.$refs.body.children].map(r => Number(r.dataset.id));
                    fetch(@js(route('admin.zmiany-2027.kolejnosc')), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()) },
                        body: JSON.stringify({ ids }),
                    }).then(r => { this.status = r.ok ? 'Zapisano nową kolejność.' : 'Nie udało się zapisać kolejności.'; });
                },
            }">
            <p class="sr-only" role="status" aria-live="polite" x-text="status"></p>
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-100 text-xs font-bold uppercase text-muted">
                    <tr>
                        <th class="px-4 py-3"><span class="sr-only">Kolejność</span></th>
                        <th class="px-4 py-3">Zmiana</th>
                        <th class="px-4 py-3">Zakres, rodzaj, odbiorcy</th>
                        <th class="px-4 py-3">Obowiązuje od</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Akcje</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100" x-ref="body">
                    @foreach ($changes as $change)
                        @php $type = OfferDocumentChange::TYPES[$change->change_type] ?? OfferDocumentChange::TYPES['update']; @endphp
                        <tr data-id="{{ $change->id }}" draggable="{{ $scope ? 'false' : 'true' }}"
                            @if(! $scope) x-on:dragstart="dragging = $el" x-on:dragend="dragging = null" x-on:dragover.prevent x-on:drop.prevent="drop($el)" @endif>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="flex items-center gap-1">
                                    @unless ($scope)
                                        <i class="fa-solid fa-grip-vertical mr-1 cursor-move text-muted" aria-hidden="true"></i>
                                    @endunless
                                    @foreach (['up' => ['fa-arrow-up', 'W górę'], 'down' => ['fa-arrow-down', 'W dół']] as $dir => [$icon, $label])
                                        <form method="POST" action="{{ route('admin.zmiany-2027.przesun', $change) }}">
                                            @csrf
                                            <input type="hidden" name="direction" value="{{ $dir }}">
                                            <button type="submit" class="rounded px-1.5 py-1 text-muted hover:bg-brand-light hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark"
                                                aria-label="{{ $label }}: {{ $change->title }}" title="{{ $label }}"
                                                @disabled(($dir === 'up' && $loop->parent->first) || ($dir === 'down' && $loop->parent->last))>
                                                <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-3 font-medium">
                                {{ $change->title }}
                                @if ($change->is_highlighted)
                                    <span class="ml-1 text-xs font-bold text-ink"><i class="fa-solid fa-star text-[#b36b00]" aria-hidden="true"></i> wyróżniona</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-ink">
                                {{ $change->scope === 'document' ? 'Dokument' : 'Oferta' }} ·
                                <i class="fa-solid {{ $type['icon'] }}" aria-hidden="true"></i> {{ $type['label'] }}
                                <span class="block text-xs text-muted">Dotyczy: {{ OfferDocumentChange::AUDIENCES[$change->audience] ?? 'Wszystkich' }}</span>
                            </td>
                            <td class="px-4 py-3 text-ink">
                                @if ($change->effective_from)
                                    <time datetime="{{ $change->effective_from->toDateString() }}">{{ $change->effective_from->format('d.m.Y') }}</time>
                                @elseif ($change->quarter)
                                    {{ OfferDocumentChange::QUARTERS[$change->quarter] ?? '' }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($change->is_published)
                                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-ink"><span class="h-2 w-2 rounded-full bg-green-700" aria-hidden="true"></span>Opublikowana</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-muted"><span class="h-2 w-2 rounded-full bg-gray-500" aria-hidden="true"></span>Szkic</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('admin.zmiany-2027.edit', $change) }}" class="text-brand-dark hover:text-ink" title="Edytuj" aria-label="Edytuj: {{ $change->title }}"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                                    <form method="POST" action="{{ route('admin.zmiany-2027.destroy', $change) }}" onsubmit="return confirm('Usunąć tę zmianę?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-muted hover:text-red-700" title="Usuń" aria-label="Usuń: {{ $change->title }}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @unless ($scope)
            <p class="mt-2 text-xs text-muted">Kolejność zmienisz przyciskami strzałek albo przeciągając wiersz. Tę samą kolejność widać na stronie.</p>
        @endunless
    @endif
@endsection
