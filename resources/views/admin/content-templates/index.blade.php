@extends('admin.layout')

@section('title', 'Szablony treści')

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <p class="text-sm text-muted">Zapisane szablony do szybkiego wypełniania nowych treści. Szablony stron to gotowe układy bloków: wybierasz je przy tworzeniu strony albo wstawiasz w edytorze blokowym („Dodaj z szablonu”). Układ zapiszesz z dowolnej strony w drzewie stron („Zapisz układ jako szablon”).</p>
    </div>

    @if ($templates->isEmpty())
        <p class="px-6 py-8 text-center text-muted rounded-md bg-white">
            Brak szablonów. Użyj przycisku <strong>Zapisz jako szablon</strong> w formularzu newsa lub wydarzenia.
        </p>
    @else
        @foreach ($templates->groupBy('type') as $type => $group)
            <h2 class="mb-2 mt-6 text-sm font-bold uppercase tracking-wide text-muted">
                {{ match ($type) { 'news' => 'Aktualności', 'event' => 'Wydarzenia', 'volunteer_ad' => 'Wolontariat', 'page' => 'Strony', default => $type } }}
            </h2>
            <div class="overflow-hidden rounded-md bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-100 text-xs font-bold uppercase text-muted">
                        <tr>
                            <th class="px-4 py-3">Nazwa szablonu</th>
                            <th class="px-4 py-3">Utworzony</th>
                            <th class="px-4 py-3 text-right">Akcje</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($group as $template)
                            <tr>
                                <td class="px-4 py-3">
                                    <span class="font-medium">{{ $template->name }}</span>
                                    @if ($template->description)
                                        <span class="block text-xs text-muted">{{ $template->description }}</span>
                                    @endif
                                    @if ($template->blockCount())
                                        <span class="block text-xs text-muted">Bloki: {{ $template->blockCount() }}</span>
                                    @endif
                                    <details class="mt-1">
                                        <summary class="cursor-pointer text-xs font-bold text-brand-dark">Zmień nazwę i opis</summary>
                                        <form method="POST" action="{{ route('admin.szablony.update', $template) }}" class="mt-2 space-y-2">
                                            @csrf
                                            @method('PUT')
                                            <label for="tpl-name-{{ $template->id }}" class="block text-xs font-bold text-ink">Nazwa</label>
                                            <input type="text" id="tpl-name-{{ $template->id }}" name="name" required maxlength="120" value="{{ $template->name }}" class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                            <label for="tpl-desc-{{ $template->id }}" class="block text-xs font-bold text-ink">Opis</label>
                                            <input type="text" id="tpl-desc-{{ $template->id }}" name="description" maxlength="300" value="{{ $template->description }}" class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                                            <button type="submit" class="rounded bg-brand-dark px-3 py-1.5 text-xs font-bold text-white hover:bg-ink">Zapisz</button>
                                        </form>
                                    </details>
                                </td>
                                <td class="px-4 py-3 text-muted">{{ $template->created_at->format('d.m.Y') }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-4">
                                        @if ($type === 'page' && \Illuminate\Support\Facades\Route::has('admin.podstrony.create'))
                                            <a href="{{ route('admin.podstrony.create', ['uklad' => 'szablon:'.$template->id]) }}" class="text-sm font-bold text-brand-dark underline underline-offset-2 hover:no-underline">Nowa strona z tym szablonem</a>
                                        @endif
                                        <form method="POST" action="{{ route('admin.szablony.destroy', $template) }}"
                                            onsubmit="return confirm('Usunąć szablon „{{ $template->name }}”?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-muted hover:text-red-600" title="Usuń szablon" aria-label="Usuń szablon">
                                                <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    @endif
@endsection
