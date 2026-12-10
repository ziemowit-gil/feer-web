{{-- Wiersze listy przekierowań: widok strony i odpowiedź handlerów AJAX (onCreate, onDelete, onFilter). --}}
@php($q ??= '')
@forelse ($redirects as $r)
    <tr id="redirect-row-{{ $r->id }}">
        <td class="px-4 py-3">
            <form method="POST" action="{{ route('admin.przekierowania.update', $r) }}" id="redirect-{{ $r->id }}">@csrf @method('PUT')</form>
            <label for="redirect-{{ $r->id }}-from" class="sr-only">Ze ścieżki</label>
            <input form="redirect-{{ $r->id }}" id="redirect-{{ $r->id }}-from" type="text" name="from_path" value="{{ $r->from_path }}" class="w-full rounded border-gray-500 font-mono text-xs focus:border-brand-dark focus:ring-brand-dark">
        </td>
        <td class="px-4 py-3">
            <label for="redirect-{{ $r->id }}-to" class="sr-only">Do (przekierowanie z {{ $r->from_path }})</label>
            <input form="redirect-{{ $r->id }}" id="redirect-{{ $r->id }}-to" type="text" name="to_url" value="{{ $r->to_url }}" class="w-full rounded border-gray-500 font-mono text-xs focus:border-brand-dark focus:ring-brand-dark">
        </td>
        <td class="px-4 py-3">
            <input form="redirect-{{ $r->id }}" id="redirect-{{ $r->id }}-active" type="checkbox" name="is_active" value="1" {{ $r->is_active ? 'checked' : '' }} class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
            <label for="redirect-{{ $r->id }}-active" class="sr-only">Aktywne: {{ $r->from_path }}</label>
        </td>
        <td class="px-4 py-3 text-muted">{{ $r->hits }}</td>
        <td class="px-4 py-3">
            <div class="flex items-center justify-end gap-3">
                <button form="redirect-{{ $r->id }}" type="submit" class="text-brand-dark hover:text-ink" title="Zapisz" aria-label="Zapisz przekierowanie {{ $r->from_path }}"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i></button>
                {{-- Bez JS: zwykły formularz DELETE; z JS: handler onDelete odświeża listę bez przeładowania. --}}
                <form method="POST" action="{{ route('admin.przekierowania.destroy', $r) }}" data-confirm="Usunąć przekierowanie {{ $r->from_path }}?">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-muted hover:text-red-700" title="Usuń" aria-label="Usuń przekierowanie {{ $r->from_path }}"
                        data-request="onDelete"
                        data-request-data="id: {{ $r->id }}"
                        data-request-include="#redirects-q"
                        data-request-confirm="Usunąć przekierowanie {{ $r->from_path }}?"
                        data-request-update="#redirects-rows: 'admin.redirects.partials.list', #redirects-count: 'admin.redirects.partials.count'"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                </form>
            </div>
        </td>
    </tr>
@empty
    @if ($q !== '')
        <tr><td colspan="5" class="px-4 py-6 text-center text-sm text-muted">Brak przekierowań pasujących do „{{ $q }}”.</td></tr>
    @else
        @include('admin.partials.empty-state', ['icon' => 'fa-signs-post', 'title' => 'Nie ma jeszcze przekierowań', 'text' => 'Przekierowania 301 tworzą się same, gdy zmienisz adres opublikowanej strony.', 'colspan' => 5])
    @endif
@endforelse
