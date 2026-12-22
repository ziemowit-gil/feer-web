{{-- Lista publikacji na stronie działania „Działalność wydawnicza”: okładka, autorstwo, dane, pobieranie i wersja ETR. Zmienna: $publications (News typu „Publikacja”). --}}
<style>
    .proj-pubs { list-style: none; margin: 0; padding: 0; display: grid; gap: 1.5rem; }
    .proj-pub { display: flex; flex-direction: column; gap: 1.25rem; padding: 1.25rem; border-radius: .375rem; background: #f9fafb; }
    .proj-pub-cover { width: 9rem; flex: none; align-self: flex-start; border-radius: .125rem; background: #fff; }
    .proj-pub-title { margin: 0; font-size: 1.2rem; font-weight: 800; line-height: 1.3; color: #1d1d1a; }
    .proj-pub-body p { margin: .5rem 0 0; line-height: 1.6; color: #1d1d1a; }
    .proj-pub-actions { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem 1.25rem; margin-top: 1rem; }
    @media (min-width: 40rem) { .proj-pub { flex-direction: row; } }
</style>
<section aria-labelledby="proj-pubs-h">
    <h2 id="proj-pubs-h" class="proj-h2">Nasze publikacje</h2>
    <ul role="list" class="proj-pubs">
        @foreach ($publications as $pub)
            @php
                $td = $pub->typeData();
                $safe = fn ($key) => \App\Models\FormDefinition::safeUrl($td[$key] ?? null);
                $coverUrl = $safe('pub_cover') ?: $pub->image_url;
                $fileUrl = $safe('pub_file_url');
                $etrUrl = $safe('pub_etr_url');
                $isExternal = fn ($u) => str_starts_with($u, 'http') && ! str_starts_with($u, url('/'));
                $facts = implode(', ', array_filter([
                    $td['pub_year'] ?? null,
                    filled($td['pub_pages'] ?? null) ? 'liczba stron: '.$td['pub_pages'] : null,
                    filled($td['pub_isbn'] ?? null) ? 'ISBN '.$td['pub_isbn'] : null,
                    ! empty($td['pub_free']) ? 'publikacja bezpłatna' : null,
                ], 'filled'));
            @endphp
            <li class="proj-pub">
                @if ($coverUrl)
                    <img src="{{ $coverUrl }}" alt="{{ $td['pub_cover_alt'] ?? '' }}" loading="lazy" decoding="async" class="proj-pub-cover">
                @endif
                <div class="proj-pub-body min-w-0">
                    <h3 class="proj-pub-title"><a href="{{ route('news.show', $pub) }}" class="proj-link">{{ $pub->title }}</a></h3>
                    @if (filled($td['pub_authors'] ?? null))<p>Autorstwo: <strong>{{ $td['pub_authors'] }}</strong></p>@endif
                    @if ($facts !== '')<p>{{ \Illuminate\Support\Str::ucfirst($facts) }}</p>@endif
                    @if ($pub->excerpt)<p>{{ $pub->excerpt }}</p>@endif
                    @if ($fileUrl || $etrUrl)
                        <div class="proj-pub-actions">
                            @if ($fileUrl)
                                <a href="{{ $fileUrl }}" class="proj-btn" @if ($isExternal($fileUrl)) target="_blank" rel="noopener" @endif><i class="fa-solid fa-download" aria-hidden="true"></i> <span>{{ $td['pub_file_label'] ?? null ?: 'Pobierz publikację' }}@if (filled($td['pub_format'] ?? null)) ({{ $td['pub_format'] }})@endif<span class="sr-only">: {{ $pub->title }}@if ($isExternal($fileUrl)) (otwiera się w nowej karcie)@endif</span></span></a>
                            @endif
                            @if ($etrUrl)
                                <a href="{{ $etrUrl }}" class="proj-link" @if ($isExternal($etrUrl)) target="_blank" rel="noopener" @endif>Wersja łatwa do czytania<span class="sr-only">: {{ $pub->title }}@if ($isExternal($etrUrl)) (otwiera się w nowej karcie)@endif</span></a>
                            @endif
                        </div>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
</section>
