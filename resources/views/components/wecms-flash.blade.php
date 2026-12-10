{{--
    Powiadomienia silnika AJAX (zdarzenie window `wecms:flash` z resources/js/wecms-ajax.js). Region aria-live jest
    w DOM od początku, więc czytnik ekranu ogłasza każdy nowy komunikat. Komunikaty nie znikają same (WCAG 2.2.1),
    zamyka je przycisk; po zamknięciu ostatniego fokus wraca do treści (#main).
--}}
<div x-data="{ items: [], seq: 0,
        add(d) { if (! d?.message) return; this.items.push({ id: ++this.seq, type: d.type || 'info', message: d.message }); if (this.items.length > 4) this.items.shift(); },
        close(id) { this.items = this.items.filter(i => i.id !== id); if (! this.items.length) this.$nextTick(() => document.getElementById('main')?.focus()); } }"
     @wecms:flash.window="add($event.detail)"
     class="pointer-events-none fixed bottom-4 right-4 z-[70] flex w-[min(28rem,calc(100vw-2rem))] flex-col gap-2"
     role="status" aria-live="polite" aria-atomic="false">
    <template x-for="item in items" :key="item.id">
        <div class="pointer-events-auto flex items-start gap-2 rounded-md px-4 py-3 text-sm font-bold shadow-lg"
             :class="item.type === 'error' ? 'bg-red-700 text-white' : (item.type === 'warning' ? 'bg-amber-100 text-ink' : 'bg-brand-light text-ink')">
            <i class="fa-solid mt-0.5" aria-hidden="true"
               :class="item.type === 'error' ? 'fa-circle-exclamation' : (item.type === 'warning' ? 'fa-triangle-exclamation text-ink' : 'fa-circle-check text-brand-dark')"></i>
            <span class="flex-1"><span class="sr-only" x-text="item.type === 'error' ? 'Błąd: ' : ''"></span><span x-text="item.message"></span></span>
            <button type="button" @click="close(item.id)" aria-label="Zamknij komunikat" title="Zamknij komunikat"
                    class="-my-1.5 -mr-2 inline-flex h-8 w-8 flex-none items-center justify-center rounded focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-current">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
    </template>
</div>
