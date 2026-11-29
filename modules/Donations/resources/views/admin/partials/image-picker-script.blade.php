@once
<script>
    window.dnImagePicker = function (initial) {
        return {
            url: initial || '', open: false, loading: false, items: [], q: '', error: '',
            async load() {
                if (this.items.length) return;
                this.loading = true;
                try { const r = await fetch(@js(Route::has('admin.multimedia.images') ? route('admin.multimedia.images') : ''), { headers: { Accept: 'application/json' } }); this.items = await r.json(); }
                catch (e) { this.error = 'Nie udało się wczytać biblioteki.'; }
                this.loading = false;
            },
            get filtered() { const q = this.q.toLowerCase().trim(); return q ? this.items.filter(i => ((i.file_name || '') + ' ' + (i.alt || '')).toLowerCase().includes(q)) : this.items; },
            show() { this.open = true; this.load(); this.$nextTick(() => this.$refs.search?.focus()); },
            close() { this.open = false; this.$nextTick(() => this.$refs.opener?.focus()); },
            pick(item) { this.url = item.url; this.close(); },
        };
    };
</script>
@endonce
