{{-- Filtr mapy strony (data-sitemap, data-sm-*): bez przeładowania; bez JavaScriptu mapa jest pełna. --}}
<script>
    (function () {
        const root = document.querySelector('[data-sitemap]');
        const box = root && root.querySelector('[data-sm-filter]');
        if (!box) return;
        box.hidden = false;
        const input = box.querySelector('input');
        const status = box.querySelector('[data-sm-status]');
        const empty = root.querySelector('[data-sm-empty]');
        const items = Array.from(root.querySelectorAll('[data-sm-item]'));
        const groups = Array.from(root.querySelectorAll('[data-sm-group]'));
        const norm = (s) => s.toLocaleLowerCase('pl').normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/ł/g, 'l');
        const ownText = (li) => norm((li.querySelector('a') || li).textContent);

        function apply() {
            const q = norm(input.value.trim());
            let shown = 0;
            // Od najgłębszych: element widoczny, gdy pasuje sam albo któryś z jego potomków.
            items.slice().reverse().forEach(function (li) {
                const match = !q || ownText(li).includes(q)
                    || Array.from(li.querySelectorAll('[data-sm-item]')).some((c) => !c.hidden);
                li.hidden = !match;
                if (match && q && ownText(li).includes(q)) shown++;
            });
            groups.slice().reverse().forEach(function (g) {
                g.hidden = !!q && !g.querySelector('[data-sm-item]:not([hidden])');
            });
            empty.classList.toggle('hidden', !q || shown > 0);
            status.textContent = q ? (shown ? 'Pasujące pozycje: ' + shown + '.' : 'Brak pasujących pozycji.') : '';
        }
        input.addEventListener('input', apply);
    })();
</script>
