{{--
    Kreator układu strony zbiórki (PRO). Parametry: $name (pole formularza), $value (układ albo null), $allowNull (czy
    „jak w ustawieniach modułu”), $enabled (plan pozwala). Zapisuje JSON w ukrytym polu. Obsługa klawiaturą:
    przyciski „w górę/w dół”, „do drugiej kolumny”, „ukryj/pokaż”; każda zmiana ogłaszana w aria-live.
--}}
@php
    use Modules\Donations\Services\Layouts;
    $lbValue = $value ? Layouts::normalize($value) : null;
    $lbInitial = $lbValue ?? Layouts::standard();
    $lbId = 'lb-' . preg_replace('/[^a-z0-9]/i', '', $name);
@endphp
<div class="space-y-3 rounded-md bg-gray-50 p-4" x-data="dnLayoutBuilder(@js([
        'layout' => $lbInitial, 'own' => $lbValue !== null || ! ($allowNull ?? false), 'sections' => Layouts::SECTIONS,
        'presets' => Layouts::PRESETS, 'types' => Layouts::TYPES,
    ]))">
    <input type="hidden" name="{{ $name }}" :value="own ? JSON.stringify(layout) : ''">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="font-bold">Kreator układu strony @unless ($enabled)<span class="ml-1 rounded bg-brand-light px-1.5 py-0.5 text-xs font-bold text-brand-dark">PRO</span>@endunless</p>
        @if ($allowNull ?? false)
            <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" x-model="own" class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark" @disabled(! $enabled)> Własny układ tej kampanii</label>
        @endif
    </div>
    @unless ($enabled)
        <p class="text-sm text-muted">Kreator układów jest w planie PRO. W planie basic strona ma układ standardowy: treść po lewej, formularz po prawej.</p>
    @else
    <p class="text-sm text-muted" x-show="!own">Strona używa układu domyślnego z Ustawień modułu.</p>
    <div x-show="own" class="space-y-3">
        <fieldset>
            <legend class="mb-1 text-sm font-bold">Gotowy układ (możesz go potem zmienić)</legend>
            <div class="flex flex-wrap gap-2">
                <template x-for="(p, key) in presets" :key="key">
                    <button type="button" @click="applyPreset(key)" class="rounded bg-white px-3 py-1.5 text-sm font-bold text-brand-dark shadow-sm hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark" x-text="p.label"></button>
                </template>
            </div>
        </fieldset>
        <div><label :for="'{{ $lbId }}-type'" class="mb-1 block text-sm font-bold">Rodzaj układu</label>
            <select :id="'{{ $lbId }}-type'" x-model="layout.type" @change="typeChanged()" class="w-full max-w-lg rounded border-gray-300 text-sm">
                <template x-for="(label, key) in types" :key="key"><option :value="key" x-text="label" :selected="layout.type === key"></option></template>
            </select></div>
        <div class="grid gap-3" :class="twoColumns() ? 'md:grid-cols-2' : ''">
            <template x-for="col in columns()" :key="col">
                <div class="rounded-md bg-white p-3">
                    <p class="mb-2 text-sm font-bold" x-text="colLabel(col)"></p>
                    <ol class="space-y-1">
                        <template x-for="(sec, i) in layout[col]" :key="sec">
                            <li class="flex flex-wrap items-center gap-1 rounded border border-gray-200 px-2 py-1 text-sm" :class="isHidden(sec) ? 'bg-gray-100 text-muted' : ''">
                                <span class="mr-auto"><span x-text="(i + 1) + '. ' + sections[sec]"></span><span x-show="isHidden(sec)" class="text-xs"> (ukryte)</span></span>
                                <button type="button" class="rounded px-1.5 py-0.5 hover:bg-brand-light" @click="move(col, i, -1)" :disabled="i === 0" :aria-label="'Przesuń w górę: ' + sections[sec]"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i></button>
                                <button type="button" class="rounded px-1.5 py-0.5 hover:bg-brand-light" @click="move(col, i, 1)" :disabled="i === layout[col].length - 1" :aria-label="'Przesuń w dół: ' + sections[sec]"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i></button>
                                <button type="button" x-show="twoColumns()" class="rounded px-1.5 py-0.5 hover:bg-brand-light" @click="swapColumn(col, i)" :aria-label="'Przenieś do drugiej kolumny: ' + sections[sec]"><i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i></button>
                                <button type="button" x-show="sec !== 'form' || layout.type === 'blocks'" class="rounded px-1.5 py-0.5 hover:bg-brand-light" @click="toggle(sec)" :aria-label="(isHidden(sec) ? 'Pokaż: ' : 'Ukryj: ') + sections[sec]"><i class="fa-solid" :class="isHidden(sec) ? 'fa-eye' : 'fa-eye-slash'" aria-hidden="true"></i></button>
                            </li>
                        </template>
                    </ol>
                </div>
            </template>
        </div>
        <div aria-hidden="true" class="flex gap-2 rounded-md bg-white p-3">
            <div class="text-xs text-muted">Podgląd:</div>
            <div class="flex-1 space-y-1">
                <div x-show="layout.type === 'hero'" class="rounded bg-brand-light px-2 py-1 text-xs">Baner: tytuł i pasek postępu</div>
                <div class="flex gap-1" :class="layout.type === 'columns_left' ? 'flex-row-reverse' : ''">
                    <div class="flex-1 space-y-1"><template x-for="sec in visibleIn('main')" :key="sec"><div class="rounded bg-gray-100 px-2 py-1 text-xs" x-text="sections[sec]"></div></template></div>
                    <div x-show="twoColumns()" class="w-2/5 space-y-1"><template x-for="sec in visibleIn('side')" :key="sec"><div class="rounded bg-gray-200 px-2 py-1 text-xs" x-text="sections[sec]"></div></template></div>
                </div>
            </div>
        </div>
        <p class="sr-only" aria-live="polite" x-text="announce"></p>
    </div>
    @endunless
</div>
@once
<script>
window.dnLayoutBuilder = function (cfg) {
    return {
        ...cfg, announce: '',
        twoColumns() { return !['single', 'minimal', 'blocks'].includes(this.layout.type); },
        columns() { return this.twoColumns() ? ['main', 'side'] : ['main']; },
        colLabel(c) { return this.twoColumns() ? (c === 'main' ? 'Kolumna główna' : 'Kolumna z formularzem') : 'Kolejność sekcji'; },
        isHidden(s) { return this.layout.hidden.includes(s); },
        visibleIn(c) { return (this.layout[c] || []).filter(s => !this.isHidden(s)).filter(s => this.layout.type !== 'hero' || !['intro', 'progress'].includes(s)); },
        say(t) { this.announce = ''; this.$nextTick(() => this.announce = t); },
        move(c, i, d) { const l = this.layout[c]; const j = i + d; if (j < 0 || j >= l.length) return; [l[i], l[j]] = [l[j], l[i]]; this.say(this.sections[l[j]] + ': pozycja ' + (j + 1)); },
        swapColumn(c, i) { const to = c === 'main' ? 'side' : 'main'; const [s] = this.layout[c].splice(i, 1); this.layout[to].push(s); this.say(this.sections[s] + ' w kolumnie: ' + this.colLabel(to)); },
        toggle(s) { if (s === 'form' && this.layout.type !== 'blocks') return; const h = this.layout.hidden; const k = h.indexOf(s); k >= 0 ? h.splice(k, 1) : h.push(s); this.say(this.sections[s] + (k >= 0 ? ' pokazane' : ' ukryte')); },
        typeChanged() { if (this.layout.type !== 'blocks') { this.layout.hidden = this.layout.hidden.filter(s => s !== 'form'); } if (!this.twoColumns()) { this.layout.main = this.layout.main.concat(this.layout.side); this.layout.side = []; } else if (!this.layout.side.length) { this.layout.side = this.layout.main.filter(s => ['form', 'offline'].includes(s)); this.layout.main = this.layout.main.filter(s => !['form', 'offline'].includes(s)); } },
        applyPreset(k) { const p = this.presets[k]; this.layout = { type: p.type, main: [...p.main], side: [...p.side], hidden: [...p.hidden] }; this.say('Wybrano układ: ' + p.label); },
    };
};
</script>
@endonce
