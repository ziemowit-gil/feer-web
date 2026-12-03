{{--
    Metadane załączników BIP w formularzu dokumentu: dla dodawanych plików (autor, data wytworzenia) i dla już
    załączonych (edycja), z wykrytym formatem, rozmiarem i ostrzeżeniem o PDF-skanie (brak warstwy tekstowej).
--}}
@php $inputCls = 'w-full rounded border-gray-500 focus:border-brand-dark focus-visible:ring-2 focus-visible:ring-brand-dark'; @endphp
<div class="mt-4 grid gap-4 sm:grid-cols-2">
    <div>
        <label for="file_author" class="mb-1 block text-sm font-bold">Autor dodawanych plików</label>
        <input type="text" id="file_author" name="file_author" maxlength="255" value="{{ old('file_author') }}" class="{{ $inputCls }}">
    </div>
    <div>
        <label for="file_produced_at" class="mb-1 block text-sm font-bold">Data wytworzenia dodawanych plików</label>
        <input type="date" id="file_produced_at" name="file_produced_at" value="{{ old('file_produced_at') }}" class="{{ $inputCls }}">
    </div>
</div>
<p class="mt-1 text-xs text-muted">Format i rozmiar plików wykrywane są automatycznie. Tekst z PDF i DOCX trafia do wyszukiwarki BIP.</p>

@if ($document->exists && $document->attachedFiles()->isNotEmpty())
    <details class="mt-4">
        <summary class="cursor-pointer text-sm font-bold text-ink">Metadane załączonych plików</summary>
        <div class="mt-3 space-y-3">
            @foreach ($document->attachedFiles() as $media)
                <fieldset class="rounded-md bg-gray-50 p-3">
                    <legend class="text-sm font-bold text-ink">{{ $media->file_name }}</legend>
                    <p class="text-xs text-gray-700">{{ \Modules\Bip\Support\Attachments::format($media) }}, {{ $media->human_readable_size }}
                        @if (\Modules\Bip\Support\Attachments::isScan($media))
                            — <strong class="text-red-800">PDF bez warstwy tekstowej (prawdopodobnie skan): niedostępny dla czytników ekranu. Dodaj wersję tekstową.</strong>
                        @endif
                    </p>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="fm-{{ $media->id }}-a" class="mb-1 block text-xs font-bold">Autor</label>
                            <input type="text" id="fm-{{ $media->id }}-a" name="files_meta[{{ $media->id }}][author]" maxlength="255" value="{{ old('files_meta.'.$media->id.'.author', $media->getCustomProperty('author')) }}" class="{{ $inputCls }}">
                        </div>
                        <div>
                            <label for="fm-{{ $media->id }}-d" class="mb-1 block text-xs font-bold">Data wytworzenia</label>
                            <input type="date" id="fm-{{ $media->id }}-d" name="files_meta[{{ $media->id }}][produced_at]" value="{{ old('files_meta.'.$media->id.'.produced_at', $media->getCustomProperty('produced_at')) }}" class="{{ $inputCls }}">
                        </div>
                    </div>
                </fieldset>
            @endforeach
        </div>
    </details>
@endif
