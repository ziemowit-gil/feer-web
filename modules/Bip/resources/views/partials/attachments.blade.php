{{--
    Załączniki dokumentu BIP z metadanymi: nazwa, format i rozmiar (wykryte), data wytworzenia, autor.
    Link „Pobierz” ma w nazwie dostępnej plik i format. PDF-skan oznaczony słownie (nie samym kolorem).
--}}
@php $files = $bipDocument->attachedFiles(); @endphp
@if ($files->isNotEmpty())
    <section class="bip-files" aria-labelledby="files-heading">
        <style>
            .bip-files { margin-top: 2.5rem; }
            .bip-files h2 { margin: 0 0 1rem; font-size: 1.125rem; font-weight: 800; color: #1d1d1a; }
            .bip-files ul { margin: 0; padding: 0; list-style: none; }
            .bip-files li { display: flex; flex-wrap: wrap; align-items: flex-start; gap: .5rem 1rem; padding: .9rem 0; border-bottom: 1px solid #e5e7eb; }
            .bip-files .bf-main { flex: 1 1 16rem; min-width: 0; }
            .bip-files .bf-name { color: var(--color-brand-dark, #1650c8); font-weight: 700; word-break: break-all; }
            .bip-files .bf-meta { margin: .2rem 0 0; font-size: .8rem; color: #374151; }
            .bip-files .bf-dl { display: inline-flex; align-items: center; gap: .35rem; min-height: 2.75rem; padding: 0 1rem; border-radius: 999px; background: #1d1d1a; color: #fff; font-size: .85rem; font-weight: 700; text-decoration: none; }
            .bip-files a:focus-visible { outline: 3px solid #1d1d1a; outline-offset: 2px; }
        </style>
        <h2 id="files-heading">Załączniki</h2>
        <ul>
            @foreach ($files as $media)
                @php
                    $format = \Modules\Bip\Support\Attachments::format($media);
                    $produced = $media->getCustomProperty('produced_at');
                    $author = $media->getCustomProperty('author');
                @endphp
                <li>
                    <div class="bf-main">
                        <a class="bf-name" href="{{ $media->getUrl() }}">{{ $media->name ?: $media->file_name }}</a>
                        <p class="bf-meta">
                            Format: {{ $format }} · Rozmiar: {{ $media->human_readable_size }}
                            @if ($produced) · Data wytworzenia: {{ \Illuminate\Support\Carbon::parse($produced)->locale('pl')->isoFormat('D MMMM YYYY') }}@endif
                            @if ($author) · Autor: {{ $author }}@endif
                            · Dodano: {{ $media->created_at->locale('pl')->isoFormat('D MMMM YYYY, HH:mm') }}
                        </p>
                        @if (\Modules\Bip\Support\Attachments::isScan($media))
                            <p class="bf-meta"><strong>Uwaga:</strong> plik jest skanem bez warstwy tekstowej. Jeśli potrzebujesz wersji dostępnej, skontaktuj się z nami.</p>
                        @endif
                    </div>
                    <a class="bf-dl" href="{{ $media->getUrl() }}" download aria-label="Pobierz {{ $media->file_name }} ({{ $format }}, {{ $media->human_readable_size }})">
                        <i class="fa-solid fa-download" aria-hidden="true"></i> Pobierz
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
