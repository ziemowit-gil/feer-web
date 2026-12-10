@extends('admin.layout')

@section('title', $change->exists ? 'Edytuj zmianę 2027' : 'Nowa zmiana 2027')

@php
    use App\Models\OfferDocumentChange;
    $action = $change->exists ? route('admin.zmiany-2027.update', $change) : route('admin.zmiany-2027.store');
    $input = 'w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark';
@endphp

@section('content')
    <form method="POST" action="{{ $action }}" class="max-w-3xl space-y-6"
        x-data="{ scope: @js(old('scope', $change->scope ?: 'offer')), source: @js(old('media_id', $change->media_id) ? 'media' : 'url') }">
        @csrf
        @if ($change->exists) @method('PUT') @endif

        @if ($errors->any())
            <div class="rounded-md bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                <p class="font-bold">Popraw poniższe pola:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <fieldset class="space-y-4 rounded-md bg-white p-6">
            <legend class="sr-only">Zakres, odbiorcy i rodzaj zmiany</legend>
            <div>
                <p class="mb-2 text-sm font-bold" id="scope-label">Czego dotyczy zmiana?</p>
                <div class="flex flex-wrap gap-3" role="radiogroup" aria-labelledby="scope-label">
                    @foreach (OfferDocumentChange::SCOPES as $key => $label)
                        <label class="flex items-center gap-2 rounded px-3 py-2 text-sm font-bold" :class="scope === @js($key) ? 'bg-brand-light text-ink' : 'bg-gray-50 text-ink'">
                            <input type="radio" name="scope" value="{{ $key }}" x-model="scope" class="text-brand-dark focus:ring-brand-dark">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div>
                <p class="mb-2 text-sm font-bold" id="audience-label">Kogo dotyczy?</p>
                <div class="flex flex-wrap gap-3" role="radiogroup" aria-labelledby="audience-label">
                    @foreach (OfferDocumentChange::AUDIENCES as $key => $label)
                        <label class="flex items-center gap-2 rounded bg-gray-50 px-3 py-2 text-sm font-bold text-ink">
                            <input type="radio" name="audience" value="{{ $key }}" @checked(old('audience', $change->audience ?: 'all') === $key) class="text-brand-dark focus:ring-brand-dark">
                            {{ $key === 'all' ? 'Wszystkich (instytucji, firm i osób prywatnych)' : $label }}
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="change_type" class="mb-1 block text-sm font-bold">Rodzaj zmiany</label>
                    <select id="change_type" name="change_type" class="{{ $input }}">
                        @foreach (OfferDocumentChange::TYPES as $key => $type)
                            <option value="{{ $key }}" @selected(old('change_type', $change->change_type) === $key)>{{ $type['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </fieldset>

        <fieldset class="space-y-5 rounded-md bg-white p-6">
            <legend class="sr-only">Opis zmiany</legend>
            <div>
                <label for="title" class="mb-1 block text-sm font-bold">Tytuł <span aria-hidden="true" class="text-red-700">*</span></label>
                <input type="text" id="title" name="title" value="{{ old('title', $change->title) }}" required maxlength="255" class="{{ $input }}"
                    :placeholder="scope === 'document' ? 'np. Nowy regulamin szkoleń' : 'np. Kurs Power Automate dla organizacji'">
            </div>
            <div>
                <label for="what_changed" class="mb-1 block text-sm font-bold">Jaka zmiana? <span aria-hidden="true" class="text-red-700">*</span></label>
                <textarea id="what_changed" name="what_changed" rows="4" required maxlength="3000" class="{{ $input }}" aria-describedby="what_changed_help">{{ old('what_changed', $change->what_changed) }}</textarea>
                <p id="what_changed_help" class="mt-1 text-xs text-muted">Krótko i konkretnie. Pusty wiersz zaczyna nowy akapit.</p>
            </div>

            <div x-show="scope === 'offer'" class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="state_2026" class="mb-1 block text-sm font-bold">Było w 2026 <span class="font-normal text-muted">(opcjonalnie)</span></label>
                    <textarea id="state_2026" name="state_2026" rows="3" maxlength="1000" class="{{ $input }}" :disabled="scope !== 'offer'" placeholder="np. 2 dni stacjonarnie">{{ old('state_2026', $change->state_2026) }}</textarea>
                </div>
                <div>
                    <label for="state_2027" class="mb-1 block text-sm font-bold">Jest w 2027 <span class="font-normal text-muted">(opcjonalnie)</span></label>
                    <textarea id="state_2027" name="state_2027" rows="3" maxlength="1000" class="{{ $input }}" :disabled="scope !== 'offer'" placeholder="np. 3 dni, w tym 1 dzień online">{{ old('state_2027', $change->state_2027) }}</textarea>
                </div>
                <p class="text-xs text-muted sm:col-span-2">Na stronie pokaże się porównanie „Było 2026 → Jest 2027”.</p>
            </div>

            <div>
                <label for="why_changed" class="mb-1 block text-sm font-bold">Dlaczego? <span class="font-normal text-muted">(prostym językiem)</span></label>
                <textarea id="why_changed" name="why_changed" rows="3" maxlength="3000" class="{{ $input }}" aria-describedby="why_help">{{ old('why_changed', $change->why_changed) }}</textarea>
                <p id="why_help" class="mt-1 text-xs text-muted">Krótkie zdania, bez skrótów i żargonu. Co to zmienia dla uczestnika?</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="effective_from" class="mb-1 block text-sm font-bold">Obowiązuje od</label>
                    <input type="date" id="effective_from" name="effective_from" value="{{ old('effective_from', $change->effective_from?->toDateString()) }}" class="{{ $input }}">
                </div>
                <div>
                    <label for="quarter" class="mb-1 block text-sm font-bold">Kwartał <span class="font-normal text-muted">(opcjonalnie)</span></label>
                    <select id="quarter" name="quarter" class="{{ $input }}" aria-describedby="quarter_help">
                        <option value="">Według daty</option>
                        @foreach (OfferDocumentChange::QUARTERS as $q => $label)
                            <option value="{{ $q }}" @selected((int) old('quarter', $change->quarter) === $q)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p id="quarter_help" class="mt-1 text-xs text-muted">Bez wyboru kwartał wynika z daty „obowiązuje od”.</p>
                </div>
            </div>
        </fieldset>

        <fieldset x-show="scope === 'document'" class="space-y-4 rounded-md bg-white p-6">
            <legend class="px-1 text-sm font-bold">Dokument do pobrania</legend>
            <div class="flex flex-wrap gap-3 text-sm">
                <label class="flex items-center gap-2"><input type="radio" value="media" x-model="source" class="text-brand-dark focus:ring-brand-dark"> Plik z biblioteki mediów</label>
                <label class="flex items-center gap-2"><input type="radio" value="url" x-model="source" class="text-brand-dark focus:ring-brand-dark"> Adres pliku</label>
            </div>
            <div x-show="source === 'media'">
                <label for="media_id" class="mb-1 block text-sm font-bold">Plik</label>
                <select id="media_id" name="media_id" class="{{ $input }}" :disabled="scope !== 'document' || source !== 'media'">
                    <option value="">— wybierz plik —</option>
                    @foreach ($documents as $doc)
                        <option value="{{ $doc->id }}" @selected((int) old('media_id', $change->media_id) === $doc->id)>{{ $doc->name ?: $doc->file_name }} ({{ strtoupper(pathinfo($doc->file_name, PATHINFO_EXTENSION)) }}, {{ number_format($doc->size / 1024, 0, ',', ' ') }} KB)</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-muted">Nowy plik dodasz w <a href="{{ route('admin.multimedia.index') }}" class="text-brand-dark underline">Multimediach</a>. Format i rozmiar pokażą się na przycisku same.</p>
            </div>
            <div x-show="source === 'url'">
                <label for="document_url" class="mb-1 block text-sm font-bold">Adres pliku</label>
                <input type="text" id="document_url" name="document_url" value="{{ old('document_url', $change->document_url) }}" maxlength="2000" class="{{ $input }}"
                    :disabled="scope !== 'document' || source !== 'url'" placeholder="/storage/dokumenty/regulamin-2027.pdf">
            </div>
        </fieldset>

        <fieldset class="space-y-4 rounded-md bg-white p-6">
            <legend class="sr-only">Powiązania i publikacja</legend>
            <div>
                <label for="related_page_id" class="mb-1 block text-sm font-bold">Powiązana strona <span class="font-normal text-muted">(opcjonalnie)</span></label>
                <select id="related_page_id" name="related_page_id" class="{{ $input }}">
                    <option value="">— brak —</option>
                    @foreach ($pages as $page)
                        <option value="{{ $page->id }}" @selected((int) old('related_page_id', $change->related_page_id) === $page->id)>{{ $page->title }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-muted">Na karcie pojawi się link „Więcej” do tej strony, np. do opisu szkolenia.</p>
            </div>
            <label class="flex items-center gap-2">
                <input type="checkbox" name="is_highlighted" value="1" @checked(old('is_highlighted', $change->is_highlighted)) class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                <span class="text-sm font-bold">Wyróżniona (pokazuje się na górze landingu)</span>
            </label>
            <label class="flex items-center gap-2">
                <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $change->is_published)) class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                <span class="text-sm font-bold">Opublikowana (widoczna na stronie)</span>
            </label>
        </fieldset>

        <div class="flex items-center gap-3">
            <button type="submit" class="rounded bg-brand-dark px-5 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">Zapisz</button>
            <a href="{{ route('admin.zmiany-2027.index') }}" class="text-sm text-muted hover:text-ink">Anuluj</a>
        </div>
    </form>
@endsection
