{{--
    Karta materiału w szablonie FEER — płasko: bez ramek i etykiet na zdjęciu. Typ materiału jest pierwszą linią
    karty: pełny kafelek z ikoną w kolorze typu (nagranie — ink, PDF — brand-dark, scenariusz — akcent #EA8F00 z ikoną ink)
    i nazwa typu tekstem, więc typ nie zależy tylko od koloru. Pod tytułem temat, „Premium” i „Archiwalny” zwykłym tekstem.
    Cała karta to jeden link (tytuł rozciągnięty na kartę) z czytelną nazwą: tytuł + działanie dla czytników ekranu.
    Przycisk „Kopiuj link” kopiuje adres listy z kotwicą #material-{id} (karta z :target jest podświetlona).
    Atrybuty data-* służą filtrom na /materialy. Style .mat-* w educational-materials/partials/styles (bez budowania Tailwinda).
    Kontrast: ink / muted (#4b5563) / brand-dark na gray-50 i gray-100 — wszystko ≥ 4,5:1.
--}}
@php
    // $compact (slider „Najnowsze”): tylko miniatura, typ i tytuł — bez opisu, tematu i przycisków.
    $compact = $compact ?? false;
    $canAccess = ! $material->is_premium
        || ($userCanAccessPremium ?? false)
        || (auth()->user()?->hasFeature("material:{$material->id}") ?? false);
    $locked = ! $canAccess;
    $typeLabel = \App\Models\EducationalMaterial::TYPES[$material->type] ?? $material->type;
    $typeKey = in_array($material->type, ['video', 'pdf', 'scenariusz'], true) ? $material->type : 'pdf';
    $isVideo = $material->isVideo();
    // Format pliku (PDF/DOCX…) i rozmiar z biblioteki mediów — pokazywane w linii typu i przy przycisku „Pobierz”.
    $media = $isVideo ? null : $material->getFirstMedia('file');
    $fileExt = $media ? \Illuminate\Support\Str::upper(pathinfo($media->file_name, PATHINFO_EXTENSION)) : null;
    $fileSize = $media && $media->size ? \Illuminate\Support\Number::fileSize($media->size, 1, 1) : null;
    $fileSize = $fileSize ? str_replace(['.', ' B', 'KB'], [',', ' B', 'kB'], $fileSize) : null;
    // Stały link do materiału: kotwica karty na liście biblioteki (podserwis materiałów, a bez niego /materialy).
    $materialLink = rtrim(\App\Http\Controllers\EducationalMaterialController::libraryUrl(), '/') . '#material-' . $material->id;
    $categoryLabel = $material->category ? (\App\Models\EducationalMaterial::CATEGORIES[$material->category] ?? $material->category) : null;
    // Sklep: płatny materiał prowadzi do strony zakupu, plik dostaje się dopiero po opłaceniu zamówienia.
    $paid = $material->isPaid();
    $shopOn = $paid && \App\Models\SiteSetting::current()->isModuleEnabled('sklep') && $material->isPurchasable();
    $inCart = $shopOn && in_array($material->id, app(\App\Support\SklepCart::class)->ids(), true);

    // Jedno działanie karty: dokąd prowadzi link, co mówi wezwanie i co słyszy czytnik ekranu.
    $href = null;
    $newTab = false;
    $preview = false;
    if ($paid && ! $locked) {
        $href = $shopOn ? route('sklep.show', $material) : null;
        $cta = 'Kup za ' . $material->priceFormatted;
        $srAction = 'materiał płatny, ' . $material->priceFormatted . ', przejdź do zakupu';
    } elseif ($locked) {
        $href = auth()->check() ? route('podcasts.index') : route('login');
        $cta = auth()->check() ? 'Kup dostęp' : 'Zaloguj się, aby otworzyć';
        $srAction = auth()->check() ? 'materiał Premium, kup dostęp' : 'materiał Premium, zaloguj się, aby otworzyć';
    } elseif ($isVideo && $material->video_url) {
        $href = $material->video_url;
        $newTab = true;
        $cta = 'Obejrzyj nagranie';
        $srAction = 'obejrzyj nagranie (otwiera się w nowej karcie)';
    } elseif (! $isVideo && $material->fileUrl) {
        $href = $material->fileUrl;
        $preview = true;
        $cta = $material->type === 'scenariusz' ? 'Otwórz scenariusz' : 'Otwórz PDF';
        $srAction = $material->type === 'scenariusz' ? 'otwórz podgląd scenariusza' : 'otwórz podgląd PDF';
    }
@endphp
<article class="mat-card mat-card--{{ $typeKey }}{{ $compact ? " mat-card--compact" : "" }} group" @unless ($compact) id="material-{{ $material->id }}" data-material-card @endunless data-type="{{ $material->type }}" data-access="{{ $paid ? 'paid' : 'free' }}"
         data-group="{{ $material->target_group }}" data-category="{{ $material->category }}"
         data-search="{{ $material->title }} {{ $material->description }}">
    {{-- Podgląd (dekoracyjny — nazwę niesie tytuł) --}}
    <div data-thumb-wrap class="mat-thumb {{ $isVideo ? 'mat-thumb--video' : 'mat-thumb--doc' }} mat-thumb--{{ $typeKey }}" aria-hidden="true">
        @if ($isVideo)
            @if ($material->videoThumbnailUrl())
                <img src="{{ $material->videoThumbnailUrl() }}" alt="" loading="lazy" class="mat-thumb-img">
            @endif
            <span class="mat-play"><i class="fa-solid fa-play"></i></span>
        @else
            <span class="mat-doc-icon"><i class="fa-regular {{ $material->type === 'scenariusz' ? 'fa-clipboard' : 'fa-file-lines' }}"></i></span>
            @if ($thumbUrl = $material->thumbnailUrl())
                <img src="{{ $thumbUrl }}" alt="" loading="lazy" class="mat-thumb-canvas">
            @elseif ($material->fileUrl && ! $paid)
                <canvas data-pdf-thumb="{{ $material->fileUrl }}" class="mat-thumb-canvas"></canvas>
            @endif
        @endif
    </div>

    <div class="mat-body">
        <p class="mat-type">
            <span class="mat-type-icon"><i class="fa-solid {{ $material->typeIcon() }}" aria-hidden="true"></i></span>
            {{ $typeLabel }}@if ($fileExt && $fileSize)<span class="mat-type-format">{{ $material->type === 'pdf' && $fileExt === 'PDF' ? '' : $fileExt . ', ' }}{{ $fileSize }}</span>@endif
        </p>

        <h3 class="mat-title">
            @if ($href)
                <a href="{{ $href }}" class="mat-link"
                   @if ($newTab) target="_blank" rel="noopener" @endif
                   @if ($preview) data-material-preview="{{ $material->title }}" aria-haspopup="dialog" @endif>{{ $material->title }}<span class="sr-only"> — {{ $srAction }}</span></a>
            @else
                {{ $material->title }}
            @endif
        </h3>

        @if ($compact)
            <p class="mat-meta">
                <span class="mat-meta-item mat-price">{{ $paid ? $material->priceFormatted : 'Bezpłatny' }}</span>
                @if ($material->is_premium)
                    <span class="mat-meta-item"><i class="fa-solid {{ $locked ? 'fa-lock' : 'fa-lock-open' }}" aria-hidden="true"></i> Premium</span>
                @endif
            </p>
        @else
            <p class="mat-meta">
                <span class="mat-meta-item mat-price">@if ($paid)<i class="fa-solid fa-tag" aria-hidden="true"></i> {{ $material->priceFormatted }} @else <i class="fa-solid fa-gift" aria-hidden="true"></i> Bezpłatny @endif</span>
                @if ($categoryLabel)
                    <span class="mat-meta-item">{{ $categoryLabel }}</span>
                @endif
                @if ($material->is_premium)
                    <span class="mat-meta-item"><i class="fa-solid {{ $locked ? 'fa-lock' : 'fa-lock-open' }}" aria-hidden="true"></i> Premium</span>
                @endif
                @if ($material->is_archival)
                    <span class="mat-meta-item"><i class="fa-solid fa-box-archive" aria-hidden="true"></i> Archiwalny</span>
                @endif
            </p>
        @endif

        @if ($material->description && ! $compact)
            <p class="mat-desc">{{ $material->description }}</p>
        @endif

        @unless ($compact)
            <div class="mat-actions-row">
                @if ($href)
                    <span class="mat-cta" aria-hidden="true">{{ $cta }} <i class="fa-solid fa-arrow-right"></i></span>
                @endif
                <div class="mat-actions-btns">
                    @if ($shopOn && ! $locked)
                        @if ($inCart)
                            <a href="{{ route('sklep.cart') }}" class="mat-download"><i class="fa-solid fa-cart-shopping" aria-hidden="true"></i> W koszyku<span class="sr-only">: {{ $material->title }}, przejdź do koszyka</span></a>
                        @else
                            <form method="POST" action="{{ route('sklep.cart.add', $material) }}" class="mat-cart-form">
                                @csrf
                                <button type="submit" class="mat-download mat-copy"><i class="fa-solid fa-cart-plus" aria-hidden="true"></i> Do koszyka<span class="sr-only">: {{ $material->title }}, {{ $material->priceFormatted }}</span></button>
                            </form>
                        @endif
                    @elseif ($href && ! $locked && ! $paid && $media)
                        {{-- Osobne bezpośrednie pobranie (nad linkiem rozciągniętym na kartę). --}}
                        <a href="{{ $material->fileUrl }}" download class="mat-download"><i class="fa-solid fa-download" aria-hidden="true"></i> Pobierz<span class="sr-only"> {{ $material->title }}</span>@if ($fileExt) <span class="mat-download-meta">{{ $fileExt }}{{ $fileSize ? ', ' . $fileSize : '' }}</span>@endif</a>
                    @endif
                    <button type="button" class="mat-download mat-copy" data-copy-link="{{ $materialLink }}"><i class="fa-solid fa-link" aria-hidden="true"></i> <span data-copy-label>Kopiuj link</span><span class="sr-only"> do materiału {{ $material->title }}</span></button>
                </div>
            </div>
        @endunless
    </div>
</article>

@once
    {{-- Kopiowanie linku do materiału: schowek (z zapasowym execCommand), potwierdzenie na przycisku i w regionie aria-live. --}}
    <p class="sr-only" role="status" aria-live="polite" data-copy-status></p>
    <script>
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-copy-link]');
            if (! btn) return;
            var url = btn.getAttribute('data-copy-link');
            var label = btn.querySelector('[data-copy-label]');
            var status = document.querySelector('[data-copy-status]');
            var done = function (ok) {
                var text = ok ? 'Skopiowano' : 'Nie udało się skopiować';
                if (label) { label.textContent = text; setTimeout(function () { label.textContent = 'Kopiuj link'; }, 2500); }
                if (status) status.textContent = ok ? 'Link do materiału skopiowany do schowka.' : 'Nie udało się skopiować linku: ' + url;
            };
            var fallback = function () {
                var ta = document.createElement('textarea');
                ta.value = url; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
                document.body.appendChild(ta); ta.select();
                var ok = false; try { ok = document.execCommand('copy'); } catch (err) {}
                document.body.removeChild(ta); btn.focus(); done(ok);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(url).then(function () { done(true); }, fallback);
            } else {
                fallback();
            }
        });
    </script>
@endonce
