{{--
    Szablon FEER — slajder na stronie głównej w jasnym, płaskim stylu: tekst po lewej na białym tle,
    zdjęcie slajdu po prawej (bez ramki i przesłony, więc kontrast tekstu nie zależy od zdjęcia).
    Slajdy leżą jeden na drugim (siatka); zmiana jest sekwencyjna i delikatna (lekkie przesunięcie o 1 rem i spokojne „doskalowanie" zdjęcia 105% → 100%; wyłączone przy „ogranicz ruch") (poprzedni znika w 0,3 s, następny pojawia się po 0,3 s opóźnienia), żeby dwa slajdy nie prześwitywały naraz — to dawało efekt „mrugania". Obrazy slajdów ładują się od razu (bez lazy), by nie migotały przy zmianie; ukryte są wyłączone z czytania i fokusu (inert).

    Dostępność (WCAG 2.2.2): automatyczna zmiana slajdów zatrzymuje się po najechaniu i fokusie oraz
    ma widoczny przycisk „Zatrzymaj / Wznów"; przy ustawieniu „ogranicz ruch" nie startuje wcale.
    Kontrast: ink #1D1D1A na bieli 16,9:1; przycisk — biały tekst na kolorze marki (≥ 4,5:1).
--}}
@if ($slides->isNotEmpty())
<section class="bg-white"
    aria-roledescription="karuzela" aria-label="{{ $sliderLabel ?? 'Slider strony głównej' }}"
    x-data="feerHeroSlider({{ $slides->count() }}, {{ (int) (($sliderDuration ?? null) ?: 6) * 1000 }})" x-init="start()"
    @mouseenter="hover = true" @mouseleave="hover = false"
    @focusin="focus = true" @focusout="focus = false">

    <div class="mx-auto max-w-6xl px-4 py-10 md:py-14">
        <div class="grid">
            @foreach ($slides as $i => $slide)
                @php
                    // Slajd „misja" to obiekt bez pól zwykłego slajdu (HomeController) — czytamy je bezpiecznie.
                    $isMission = isset($slide->mission_text) && ! isset($slide->title);
                    $sImage    = $slide->image_url ?? $slide->mission_img_url ?? null;
                    $sTitle    = $isMission ? $slide->mission_text : ($slide->title ?? null);
                    $sKicker   = $isMission ? 'Nasza misja' : ($slide->mission_text ?? null);
                    $sText     = ($slide->text ?? null) ? (\App\Services\Content\NewsSlideSync::withoutPartnerNote($slide->text) ?: null) : null;
                    $sBtnUrl   = $slide->button_url ?? null;
                    $sBtnLabel = $slide->button_label ?? null;
                    $sAlt      = $slide->image_alt ?? '';
                    $sBtn2Url  = $slide->button2_url ?? null;
                    $sBtn2Label = $slide->button2_label ?? null;
                @endphp
                <div class="col-start-1 row-start-1 grid items-center gap-8 transition-[opacity,transform] motion-reduce:transition-none motion-reduce:transform-none {{ $sImage ? 'lg:grid-cols-[minmax(0,1fr)_28rem]' : '' }}"
                     :class="current === {{ $i }} ? 'translate-x-0 opacity-100 duration-500 delay-300' : 'pointer-events-none translate-x-4 opacity-0 duration-300'"
                     :inert="current !== {{ $i }}"
                     role="group" aria-roledescription="slajd" aria-label="{{ $i + 1 }} z {{ $slides->count() }}">
                    <div class="min-w-0">
                        @if ($sKicker)
                            <p class="mb-3 text-xs font-bold uppercase tracking-widest text-brand-dark">{{ $sKicker }}</p>
                        @endif
                        @if ($sTitle)
                            <h2 class="mb-4 text-3xl font-extrabold leading-tight tracking-tight text-ink md:text-5xl">{!! nl2br(e($sTitle)) !!}</h2>
                        @endif
                        @if ($sText)
                            <p class="mb-6 max-w-2xl text-base leading-relaxed text-ink md:text-lg">{{ $sText }}</p>
                        @endif
                        <div class="flex flex-wrap items-center gap-3">
                            @php
                                // Jeden przekaz: slajd bez własnego przycisku dostaje jeden główny — do działań.
                                if (($heroSingle ?? false) && ! ($sBtnUrl && $sBtnLabel) && \Illuminate\Support\Facades\Route::has('projects.index')) {
                                    $sBtnUrl = route('projects.index');
                                    $sBtnLabel = 'Zobacz, jak pomagamy';
                                }
                            @endphp
                            @if ($sBtnUrl && $sBtnLabel)
                                <a href="{{ $sBtnUrl }}"
                                   class="inline-flex min-h-11 items-center gap-2 rounded-md bg-brand-dark px-6 text-sm font-bold text-white transition-colors hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">
                                    {{ $sBtnLabel }}
                                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </a>
                            @endif
                            @if ($sBtn2Url && $sBtn2Label)
                                <a href="{{ $sBtn2Url }}"
                                   class="inline-flex min-h-11 items-center px-2 text-sm font-bold text-brand-dark underline underline-offset-4 hover:no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">
                                    {{ $sBtn2Label }}
                                </a>
                            @endif
                        </div>
                    </div>
                    @if ($sImage)
                        <img src="{{ $sImage }}" alt="{{ $sAlt }}" data-no-lightbox decoding="async" @if ($i === 0) fetchpriority="high" @endif
                             :class="current === {{ $i }} ? 'scale-100' : 'scale-105'"
                             class="aspect-[4/3] w-full rounded-md object-contain transition-transform duration-1000 ease-out motion-reduce:transition-none motion-reduce:transform-none">
                    @endif
                </div>
            @endforeach
        </div>

        @if ($slides->count() > 1)
            <div class="mt-6 flex items-center gap-4">
                <div class="flex items-center gap-2" role="tablist" aria-label="Wybór slajdu">
                    @foreach ($slides as $i => $slide)
                        <button type="button" role="tab" :aria-selected="current === {{ $i }}"
                                :class="current === {{ $i }} ? 'w-8 bg-brand-dark' : 'w-3 bg-gray-500 hover:bg-ink'"
                                class="h-3 rounded-sm transition-all duration-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2"
                                @click="go({{ $i }})" aria-label="Slajd {{ $i + 1 }}"></button>
                    @endforeach
                </div>
                <button type="button" @click="toggle()" :aria-pressed="paused"
                        class="inline-flex min-h-11 items-center gap-2 rounded-md bg-gray-50 px-4 text-sm font-bold text-ink transition-colors hover:bg-gray-100 hover:text-brand-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                    <i class="fa-solid" :class="paused ? 'fa-play' : 'fa-pause'" aria-hidden="true"></i>
                    <span x-text="paused ? 'Wznów' : 'Zatrzymaj'">Zatrzymaj</span>
                </button>
            </div>
        @endif
    </div>
</section>

@once
<script>
function feerHeroSlider(total, interval) {
    return {
        current: 0, total, interval: interval || 6000, timer: null, paused: false, hover: false, focus: false,
        start() {
            // Przycisk „Animacje" z paska dostępności wstrzymuje automatyczną zmianę slajdów (klasa no-animations na <html>).
            window.addEventListener('a11y-animations-changed', (e) => { if (total > 1) { this.paused = !! (e.detail && e.detail.disabled); } });
            if (total < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('no-animations')) { this.paused = total > 1; return; }
            this.timer = setInterval(() => { if (! this.paused && ! this.hover && ! this.focus) this.current = (this.current + 1) % this.total; }, this.interval);
        },
        go(i) { this.current = i; },
        toggle() { this.paused = ! this.paused; },
    };
}
</script>
@endonce
@endif
