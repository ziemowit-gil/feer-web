{{--
    Lista kontrolna przed publikacją: sprawdza pola formularza na bieżąco, tylko ostrzega (zapis zawsze działa).
    Stan to ikona + słowo, nie sam kolor. Kontrast: ink/green-800/amber-900 na bieli.
--}}
<div class="space-y-3 rounded-md bg-white p-5" id="news-checklist" data-has-image="{{ $news->exists && $news->getFirstMedia('image') ? '1' : '0' }}">
    <h2 class="text-sm font-bold uppercase tracking-widest text-muted">Przed publikacją</h2>
    <p class="text-sm text-ink"><span data-check-summary>Sprawdzam…</span></p>
    <ul class="space-y-2 text-sm" role="list">
        @foreach ([
            'image' => ['Zdjęcie', 'Dodaj zdjęcie — bez niego wpis dostanie grafikę domyślną.'],
            'alt' => ['Opis alternatywny zdjęcia', 'Opisz, co widać na zdjęciu (dla czytników ekranu).'],
            'excerpt' => ['Krótki opis', 'Zajawka pojawia się na liście i w podglądzie linku.'],
            'category' => ['Kategoria', 'Wybierz kategorię, żeby wpis trafił do właściwego działu.'],
            'meta' => ['Opis SEO', 'Bez niego opis powstanie z początku treści.'],
        ] as $key => [$label, $hint])
            <li class="flex gap-2" data-check="{{ $key }}">
                <i class="fa-solid fa-circle-exclamation mt-0.5 text-amber-900" aria-hidden="true" data-check-icon></i>
                <span>
                    <strong class="text-ink">{{ $label }}</strong>: <span data-check-state class="font-bold text-amber-900">brak</span>
                    <span class="block text-xs text-muted" data-check-hint>{{ $hint }}</span>
                </span>
            </li>
        @endforeach
    </ul>
</div>

<script>
(() => {
    const box = document.getElementById('news-checklist');
    const form = document.getElementById('news-form');
    if (!box || !form) return;
    const val = (name) => (form.elements[name]?.value ?? '').trim();
    const deleting = () => val('delete_image') === '1';
    const checks = {
        image: () => (box.dataset.hasImage === '1' && !deleting()) || (form.elements.image?.files?.length ?? 0) > 0 || !!val('unsplash_full_url') || !!val('library_media_id'),
        alt: () => !!val('image_alt') || !!val('unsplash_alt') || !!val('library_alt'),
        excerpt: () => !!val('excerpt'),
        category: () => !!val('news_category_id'),
        meta: () => !!val('meta_description'),
    };
    let last = '';
    const update = () => {
        const state = Object.fromEntries(Object.entries(checks).map(([k, fn]) => [k, fn()]));
        if (!state.image) state.alt = true;
        const sig = JSON.stringify(state);
        if (sig === last) return;
        last = sig;
        let missing = 0;
        for (const [key, ok] of Object.entries(state)) {
            const li = box.querySelector(`[data-check="${key}"]`);
            if (!li) continue;
            if (!ok) missing++;
            li.querySelector('[data-check-icon]').className = ok ? 'fa-solid fa-circle-check mt-0.5 text-green-800' : 'fa-solid fa-circle-exclamation mt-0.5 text-amber-900';
            const st = li.querySelector('[data-check-state]');
            st.textContent = ok ? 'gotowe' : 'brak';
            st.className = ok ? 'font-bold text-green-800' : 'font-bold text-amber-900';
            li.querySelector('[data-check-hint]').hidden = ok;
        }
        box.querySelector('[data-check-summary]').textContent = missing === 0
            ? 'Wszystko gotowe do publikacji.'
            : `Do uzupełnienia: ${missing}. Możesz zapisać i tak.`;
    };
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    setInterval(update, 1000);
    update();
})();
</script>
