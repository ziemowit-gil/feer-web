{{--
    Edytor na żywo strony zbiórki (dla osób z uprawnieniem do kampanii). Zamiast ramek edycji: jeden przycisk
    „Edytuj stronę”, po włączeniu tytuł, wstęp i opis edytuje się na stronie, a sekcje mają pasek z przyciskami
    w górę / w dół / ukryj i menu „Więcej” z odnośnikami do pełnych ustawień. Zapis od razu (fetch), komunikaty w aria-live.
--}}
@php
    use Modules\Donations\Services\Layouts;
    use Modules\Donations\Support\FrontEdit;
    FrontEdit::claimButton(); // na stronie zbiórki jedynym przyciskiem edycji jest edytor na żywo
    $dnLiveCfg = [
        'liveUrl' => route('admin.donations_module.campaigns.live', $campaign),
        'layoutUrl' => route('admin.donations_module.campaigns.live_layout', $campaign),
        'csrf' => csrf_token(),
        'locale' => $locale,
        'canLayout' => Layouts::builderEnabled(),
        'layout' => $dnL,
        'sections' => Layouts::SECTIONS,
        'links' => collect(array_keys(Layouts::SECTIONS))->mapWithKeys(fn ($s) => [$s => FrontEdit::forSection($s, $campaign, $locale)])->all(),
        'pageLinks' => FrontEdit::forSection('page', $campaign, $locale),
        'placeholders' => ['title' => 'Tytuł zbiórki', 'lead' => 'Dopisz wstęp: jedno, dwa zdania o zbiórce', 'body' => 'Dopisz opis zbiórki. Akapity oddziel pustą linią.'],
        'blocksUrl' => route('admin.donations_module.content.edit', ['campaign:' . $campaign->id, $locale]),
        'hasBlocks' => filled($blocksHtml ?? null),
    ];
@endphp
<div class="dn-live" x-data="dnLive(@js($dnLiveCfg))" @keydown.escape.window="if (on) toggle()">
    <button type="button" class="dn-live__fab" x-show="!on" @click="toggle()" aria-describedby="dn-live-desc">
        <span aria-hidden="true">✎</span> Edytuj stronę
    </button>
    <p id="dn-live-desc" class="dn-sr">Włącza edycję na żywo: tekst zmieniasz na stronie, sekcje przesuwasz i ukrywasz przyciskami.</p>

    <div class="dn-live__bar" x-show="on" x-cloak role="region" aria-label="Edycja strony zbiórki">
        <strong>Edycja na żywo</strong>
        <span class="dn-live__hint">Kliknij tytuł, wstęp albo opis i pisz. Zmiany zapisują się, gdy wyjdziesz z pola.</span>
        <span class="dn-live__links">
            <template x-for="l in pageLinks" :key="l.url"><a :href="l.url" x-text="l.label"></a></template>
        </span>
        <button type="button" class="dn-live__done" @click="toggle()" x-ref="done">Zakończ edycję</button>
    </div>
    <p class="dn-sr" role="status" aria-live="polite" x-text="status"></p>
    <div class="dn-live__toast" x-show="toast" x-cloak x-text="toast" aria-hidden="true"></div>
</div>
@once
<style>
    .dn-live__fab { position: fixed; right: max(1rem, env(safe-area-inset-right, 0px)); bottom: max(1rem, env(safe-area-inset-bottom, 0px)); z-index: 60;
        display: inline-flex; align-items: center; gap: .5rem; padding: .75rem 1.15rem; border: 0; border-radius: 999px; background: #1D1D1A; color: #fff;
        font: 700 15px/1 system-ui, sans-serif; box-shadow: 0 6px 20px rgba(0,0,0,.25); cursor: pointer; }
    .dn-live__fab:hover { background: #33332F; }
    .dn-live__fab:focus-visible, .dn-live__done:focus-visible, .dn-live-tools button:focus-visible, .dn-live-tools a:focus-visible, .dn-live__bar a:focus-visible { outline: 3px solid #FFD54A; outline-offset: 2px; }
    .dn-live__bar { position: sticky; top: 0; z-index: 55; display: flex; flex-wrap: wrap; align-items: center; gap: .4rem 1rem; margin: 0 0 1.25rem;
        padding: .7rem 1rem; border-radius: .6rem; background: #1D1D1A; color: #fff; font: 14px/1.4 system-ui, sans-serif; }
    .dn-live__hint { color: #D6D6D1; }
    .dn-live__links { display: flex; flex-wrap: wrap; gap: .35rem; }
    .dn-live__links a, .dn-live__bar a { color: #fff; text-decoration: none; padding: .25rem .6rem; border-radius: 999px; background: #33332F; }
    .dn-live__links a:hover { background: #4A4A44; }
    .dn-live__done { margin-left: auto; padding: .45rem .95rem; border: 0; border-radius: 999px; background: #FFD54A; color: #1D1D1A; font-weight: 800; cursor: pointer; }
    .dn-live__toast { position: fixed; left: 50%; bottom: 1.25rem; transform: translateX(-50%); z-index: 70; padding: .55rem 1rem; border-radius: 999px; background: #1D1D1A; color: #fff; font: 600 14px/1.3 system-ui, sans-serif; box-shadow: 0 6px 20px rgba(0,0,0,.25); }

    .dn.dn-live-on .dn-sec { position: relative; padding-top: 2.6rem; outline: 2px dashed transparent; outline-offset: 4px; border-radius: .4rem; transition: outline-color .15s; }
    .dn.dn-live-on .dn-sec:hover, .dn.dn-live-on .dn-sec:focus-within { outline-color: #8A8A84; }
    .dn.dn-live-on .dn-sec[data-dn-hidden="1"] { display: block !important; opacity: .55; }
    .dn.dn-live-on .dn-sec[data-dn-hidden="1"] > :not(.dn-live-tools) { filter: grayscale(1); }
    .dn-live-tools { position: absolute; top: .2rem; right: .25rem; z-index: 5; display: inline-flex; align-items: center; gap: 2px; padding: 3px; border-radius: 999px;
        background: #1D1D1A; color: #fff; box-shadow: 0 4px 14px rgba(0,0,0,.2); font: 600 13px/1 system-ui, sans-serif; }
    .dn-live-tools__name { padding: 0 .55rem 0 .65rem; white-space: nowrap; }
    .dn-live-tools button, .dn-live-tools summary { display: inline-flex; align-items: center; justify-content: center; min-width: 2rem; height: 2rem; padding: 0 .5rem;
        border: 0; border-radius: 999px; background: transparent; color: #fff; font: inherit; cursor: pointer; list-style: none; }
    .dn-live-tools summary::-webkit-details-marker { display: none; }
    .dn-live-tools button:hover:not([disabled]), .dn-live-tools summary:hover { background: #4A4A44; }
    .dn-live-tools button[disabled] { opacity: .4; cursor: not-allowed; }
    .dn-live-tools details { position: relative; }
    .dn-live-tools__menu { position: absolute; right: 0; top: calc(100% + 6px); min-width: 15rem; padding: .4rem; border-radius: .6rem; background: #fff; color: #1D1D1A; box-shadow: 0 8px 24px rgba(0,0,0,.2); }
    .dn-live-tools__menu a { display: block; padding: .5rem .6rem; border-radius: .4rem; color: #0A3C9C; text-decoration: none; font-weight: 600; }
    .dn-live-tools__menu a:hover, .dn-live-tools__menu a:focus-visible { background: #EEF4FF; }
    .dn.dn-live-on [data-dn-live] { cursor: text; border-radius: .3rem; outline: 2px solid transparent; outline-offset: 3px; }
    .dn.dn-live-on [data-dn-live]:hover { outline-color: #FFD54A; }
    .dn.dn-live-on [data-dn-live]:focus { outline: 3px solid #1D1D1A; background: #FFFBEB; }
    .dn.dn-live-on [data-dn-live].is-empty::before { content: attr(data-placeholder); color: #6B6B64; font-style: italic; }
    .dn.dn-live-on [data-dn-live].is-saving { outline-color: #FFD54A; }
    @media (prefers-reduced-motion: reduce) { .dn.dn-live-on .dn-sec { transition: none; } }
    @media (forced-colors: active) { .dn-live-tools, .dn-live__bar, .dn-live__fab { border: 2px solid CanvasText; } }
</style>
<script>
window.dnLive = function (cfg) {
    return {
        ...cfg, on: false, status: '', toast: '', toastTimer: null,
        root() { return this.$el.closest('.dn'); },
        say(msg) { this.status = ''; this.$nextTick(() => this.status = msg); this.toast = msg; clearTimeout(this.toastTimer); this.toastTimer = setTimeout(() => this.toast = '', 2500); },
        toggle() {
            this.on = !this.on;
            const root = this.root();
            root.classList.toggle('dn-live-on', this.on);
            this.on ? this.enable(root) : this.disable(root);
            this.say(this.on ? 'Edycja na żywo włączona.' : 'Edycja na żywo wyłączona.');
            if (!this.on) this.$nextTick(() => this.$el.querySelector('.dn-live__fab')?.focus());
        },
        enable(root) {
            this.ensureFields(root);
            root.querySelectorAll('[data-dn-live]').forEach(el => this.makeEditable(el));
            root.querySelectorAll('.dn-sec[data-dn-sec]').forEach(sec => this.addTools(sec));
        },
        disable(root) {
            root.querySelectorAll('[data-dn-live]').forEach(el => { el.removeAttribute('contenteditable'); el.removeAttribute('role'); el.classList.remove('is-empty'); if (el.dataset.dnAdded && !el.textContent.trim()) el.remove(); });
            root.querySelectorAll('.dn-live-tools').forEach(t => t.remove());
        },
        // Wstęp i opis, których jeszcze nie ma: puste pola do wpisania.
        ensureFields(root) {
            const h1 = root.querySelector('[data-dn-live="title"]');
            if (h1 && !root.querySelector('[data-dn-live="lead"]')) { const p = document.createElement('p'); p.className = 'dn-lead'; p.dataset.dnLive = 'lead'; p.dataset.dnAdded = '1'; h1.after(p); }
            const content = root.querySelector('.dn-sec--content');
            if (content && !this.hasBlocks && !content.querySelector('[data-dn-live="body"]')) { const d = document.createElement('div'); d.className = 'dn-body'; d.dataset.dnLive = 'body'; d.dataset.dnAdded = '1'; content.appendChild(d); }
        },
        makeEditable(el) {
            const field = el.dataset.dnLive;
            el.setAttribute('contenteditable', 'true');
            el.setAttribute('role', 'textbox');
            el.setAttribute('aria-label', { title: 'Tytuł zbiórki', lead: 'Wstęp', body: 'Opis zbiórki' }[field]);
            if (field === 'body') el.setAttribute('aria-multiline', 'true');
            el.dataset.placeholder = this.placeholders[field] || '';
            const sync = () => el.classList.toggle('is-empty', !el.textContent.trim());
            sync();
            el.dataset.dnOriginal = this.text(el);
            if (el.dataset.dnBound) return;
            el.dataset.dnBound = '1';
            el.addEventListener('input', sync);
            el.addEventListener('keydown', e => { if (e.key === 'Enter' && field !== 'body') { e.preventDefault(); el.blur(); } });
            el.addEventListener('blur', () => this.saveField(el));
        },
        // Opis: akapity jako tekst oddzielony pustą linią (tak samo jak w formularzu kampanii).
        text(el) {
            if (el.dataset.dnLive !== 'body') return el.textContent.trim();
            return el.innerText.replace(/\r/g, '').replace(/\n{3,}/g, '\n\n').trim();
        },
        async saveField(el) {
            if (!this.on) return;
            const value = this.text(el);
            if (value === el.dataset.dnOriginal) return;
            el.classList.add('is-saving');
            try {
                const r = await fetch(this.liveUrl, { method: 'PATCH', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': this.csrf },
                    body: JSON.stringify({ field: el.dataset.dnLive, locale: this.locale, value }) });
                const d = await r.json().catch(() => ({}));
                if (!r.ok) throw new Error(d.message || 'Nie udało się zapisać.');
                el.dataset.dnOriginal = value;
                this.say('Zapisano: ' + el.getAttribute('aria-label') + '.');
            } catch (e) { this.say(e.message); el.focus(); }
            el.classList.remove('is-saving');
        },
        column(sec) { return sec.parentElement; },
        siblings(sec) { return [...this.column(sec).children].filter(x => x.matches('.dn-sec[data-dn-sec]')); },
        addTools(sec) {
            const name = sec.dataset.dnSec, inHero = sec.parentElement?.dataset.dnCol === 'hero';
            const t = document.createElement('div');
            t.className = 'dn-live-tools'; t.setAttribute('role', 'toolbar'); t.setAttribute('aria-label', 'Sekcja: ' + this.sections[name]);
            const btn = (label, icon, fn, disabled, why) => { const b = document.createElement('button'); b.type = 'button'; b.innerHTML = '<span aria-hidden="true">' + icon + '</span>'; b.setAttribute('aria-label', label + ': ' + this.sections[name]); b.title = disabled && why ? why : label; if (disabled) b.disabled = true; b.addEventListener('click', fn); return b; };
            const span = document.createElement('span'); span.className = 'dn-live-tools__name'; span.textContent = this.sections[name] + (sec.dataset.dnHidden ? ' (ukryte)' : ''); t.appendChild(span);
            const noLayout = !this.canLayout || inHero, why = !this.canLayout ? 'Zmiana układu jest w planie PRO' : 'Sekcje banera zmienisz w kreatorze układu';
            t.appendChild(btn('Przesuń w górę', '↑', () => this.move(sec, -1), noLayout, why));
            t.appendChild(btn('Przesuń w dół', '↓', () => this.move(sec, 1), noLayout, why));
            if (name !== 'form' || this.layout.type === 'blocks') t.appendChild(btn(sec.dataset.dnHidden ? 'Pokaż' : 'Ukryj', sec.dataset.dnHidden ? '👁' : '⊘', () => this.toggleHidden(sec), noLayout, why));
            const links = this.links[name] || [];
            if (links.length) {
                const d = document.createElement('details'); const s = document.createElement('summary'); s.innerHTML = '<span aria-hidden="true">⋯</span><span class="dn-sr">Więcej ustawień: ' + this.sections[name] + '</span>'; d.appendChild(s);
                const m = document.createElement('div'); m.className = 'dn-live-tools__menu';
                links.forEach(l => { const a = document.createElement('a'); a.href = l.url; a.textContent = l.label; m.appendChild(a); });
                d.appendChild(m); t.appendChild(d);
            }
            sec.prepend(t);
        },
        move(sec, dir) {
            const list = this.siblings(sec), i = list.indexOf(sec), j = i + dir;
            if (j < 0 || j >= list.length) { this.say('To już ' + (dir < 0 ? 'pierwsza' : 'ostatnia') + ' sekcja w tej kolumnie.'); return; }
            dir < 0 ? list[j].before(sec) : list[j].after(sec);
            sec.querySelector('.dn-live-tools button[aria-label^="Przesuń w ' + (dir < 0 ? 'górę' : 'dół') + '"]')?.focus();
            this.saveLayout(this.sections[sec.dataset.dnSec] + ': pozycja ' + (j + 1) + '.');
        },
        toggleHidden(sec) {
            const hide = !sec.dataset.dnHidden;
            if (hide) { sec.dataset.dnHidden = '1'; sec.hidden = true; } else { delete sec.dataset.dnHidden; sec.hidden = false; }
            sec.querySelector('.dn-live-tools')?.remove(); this.addTools(sec);
            sec.querySelector('.dn-live-tools button[aria-label^="' + (hide ? 'Pokaż' : 'Ukryj') + '"]')?.focus();
            this.saveLayout(this.sections[sec.dataset.dnSec] + (hide ? ' ukryte dla odwiedzających.' : ' znów widoczne.'));
        },
        currentLayout() {
            const root = this.root(), l = { type: this.layout.type, main: [], side: [], hidden: [] };
            const read = col => { const el = root.querySelector('[data-dn-col="' + col + '"]'); return el ? [...el.querySelectorAll(':scope > .dn-sec[data-dn-sec]')].map(s => s.dataset.dnSec) : []; };
            l.main = read('main'); l.side = read('side');
            // Sekcje z banera zostają tam, gdzie były w układzie.
            (this.layout.main || []).forEach(s => { if (!l.main.includes(s) && !l.side.includes(s)) l.main.unshift(s); });
            root.querySelectorAll('.dn-sec[data-dn-hidden="1"]').forEach(s => l.hidden.push(s.dataset.dnSec));
            return l;
        },
        async saveLayout(msg) {
            try {
                const r = await fetch(this.layoutUrl, { method: 'PATCH', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': this.csrf }, body: JSON.stringify({ layout: this.currentLayout() }) });
                const d = await r.json().catch(() => ({}));
                if (!r.ok) throw new Error(d.message || 'Nie udało się zapisać układu.');
                this.layout = d.layout || this.layout;
                this.say('Zapisano. ' + msg);
            } catch (e) { this.say(e.message); }
        },
    };
};
</script>
@endonce
