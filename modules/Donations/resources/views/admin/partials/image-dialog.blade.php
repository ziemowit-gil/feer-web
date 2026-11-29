<div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @keydown.escape.window="close()">
    <div role="dialog" aria-modal="true" aria-labelledby="dn-lib-title" class="max-h-[85vh] w-full max-w-3xl overflow-y-auto rounded-md bg-white p-5" @click.outside="close()">
        <div class="mb-3 flex items-center justify-between gap-2">
            <h3 id="dn-lib-title" class="text-lg font-bold">Biblioteka plików</h3>
            <button type="button" @click="close()" class="rounded px-2 py-1 font-bold hover:bg-gray-100" aria-label="Zamknij bibliotekę"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </div>
        <label for="dn-lib-q" class="sr-only">Szukaj w bibliotece</label>
        <input id="dn-lib-q" x-ref="search" x-model="q" type="search" placeholder="Szukaj po nazwie lub opisie" class="mb-3 w-full rounded border-gray-300">
        <p x-show="loading" role="status" class="text-sm text-muted">Wczytywanie…</p>
        <p x-show="error" role="alert" class="text-sm text-red-800" x-text="error"></p>
        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <template x-for="item in filtered" :key="item.url">
                <li><button type="button" @click="pick(item)" class="block w-full rounded-md bg-gray-50 p-1 text-left text-xs hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                    <img :src="item.url" alt="" class="h-24 w-full rounded object-cover"><span class="mt-1 block truncate" x-text="item.alt || item.file_name"></span></button></li>
            </template>
        </ul>
    </div>
</div>
