{{--
    Porównanie wersji Free i Pro. Bez JavaScriptu zostaje pełna tabela; skrypt odsłania filtry i kolumnę „Potrzebne”,
    z której liczy podpowiedź wersji. Wybór zostaje w przeglądarce, nic nie jest wysyłane.
--}}
@php $total = collect($areas)->flatten(1)->count(); @endphp
<div class="scmp not-prose" data-scmp>
    <style>
        .scmp { margin: 1.5rem 0; color: #1d1d1a; }
        .scmp [hidden] { display: none !important; }
        .scmp-tools { display: flex; flex-wrap: wrap; align-items: end; gap: .75rem 1.25rem; padding: 1rem; background: #f3f4f6; }
        .scmp-field { display: grid; gap: .25rem; font-weight: 700; }
        .scmp-field select { min-height: 2.75rem; padding: .25rem 2.25rem .25rem .75rem; border: 1px solid #6b7280; background-color: #fff; color: #1d1d1a; font: inherit; font-weight: 400; }
        .scmp-check { display: inline-flex; align-items: center; gap: .5rem; min-height: 2.75rem; font-weight: 700; cursor: pointer; }
        .scmp input[type=checkbox] { width: 1.5rem; height: 1.5rem; margin: 0; accent-color: #1752bf; cursor: pointer; }
        .scmp :is(select, input, button, a):focus-visible { outline: 3px solid #1752bf; outline-offset: 2px; }
        .scmp-count { margin: .75rem 0; }
        .scmp-scroll { overflow-x: auto; }
        .scmp table { width: 100%; border-collapse: collapse; margin: 0; }
        .scmp caption { padding: .5rem 0; text-align: left; font-weight: 700; }
        .scmp th, .scmp td { padding: .75rem .5rem; text-align: left; vertical-align: top; }
        .scmp thead th { background: #1d1d1a; color: #fff; }
        .scmp tbody tr:nth-child(even) { background: #f9fafb; }
        .scmp .scmp-area th { padding-top: 1.25rem; background: #fff; color: #1752bf; font-size: 1.125em; }
        .scmp tbody th { font-weight: 700; }
        .scmp-note { display: block; font-weight: 400; }
        .scmp .scmp-mark { width: 4.5rem; text-align: center; }
        .scmp-yes { color: #1752bf; font-weight: 700; }
        .scmp-result { margin-top: 1rem; padding: 1.25rem; background: #e8f0ff; }
        .scmp-result p { margin: 0; }
        .scmp-result strong { font-size: 1.25rem; }
        .scmp-result p + p { margin-top: .5rem; }
        .scmp-actions { display: flex; flex-wrap: wrap; gap: .75rem; margin-top: 1rem; }
        .scmp-actions :is(a, button) { display: inline-flex; align-items: center; min-height: 2.75rem; padding: .5rem 1.25rem; border: 0; font: inherit; font-weight: 700; cursor: pointer; }
        .scmp .scmp-actions a { background: #1752bf; color: #fff !important; text-decoration: none !important; }
        .scmp-actions button { background: #fff; color: #1d1d1a; }
        .scmp .scmp-actions :is(a, button):hover { background: #1d1d1a; color: #fff !important; }
        @media (max-width: 40rem) {
            .scmp .scmp-mark { width: 2.75rem; }
            .scmp th, .scmp td { padding: .6rem .25rem; }
            .scmp-need-label { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); white-space: nowrap; }
        }
    </style>

    <div class="scmp-tools" data-scmp-js hidden role="group" aria-label="Filtry porównania">
        <label class="scmp-field">Obszar
            <select data-scmp-area>
                <option value="">Wszystkie</option>
                @foreach (array_keys($areas) as $i => $area)<option value="{{ $i }}">{{ $area }}</option>@endforeach
            </select>
        </label>
        <label class="scmp-check"><input type="checkbox" data-scmp-diff> Pokaż tylko różnice</label>
    </div>
    <p class="scmp-count" data-scmp-js data-scmp-count hidden role="status"></p>

    <div class="scmp-scroll">
        <table>
            <caption>Funkcje w wersji Free i Pro<span data-scmp-js hidden>. Zaznacz te, których potrzebujecie, a podpowiemy wersję.</span></caption>
            <thead>
                <tr>
                    <th scope="col" class="scmp-mark" data-scmp-js hidden><span class="scmp-need-label">Potrzebne</span></th>
                    <th scope="col">Funkcja</th>
                    <th scope="col" class="scmp-mark">Free</th>
                    <th scope="col" class="scmp-mark">Pro</th>
                </tr>
            </thead>
            @foreach (array_values($areas) as $i => $rows)
                <tbody data-scmp-group="{{ $i }}">
                    <tr class="scmp-area"><th scope="rowgroup" colspan="3" data-scmp-span>{{ array_keys($areas)[$i] }}</th></tr>
                    @foreach ($rows as [$name, $note, $feature])
                        <tr data-scmp-row="{{ $feature ? 'pro' : 'free' }}" data-name="{{ $name }}">
                            <td class="scmp-mark" data-scmp-js hidden><input type="checkbox" data-scmp-need aria-label="Potrzebne: {{ $name }}"></td>
                            <th scope="row">{{ $name }}<span class="scmp-note">{{ $note }}</span></th>
                            <td class="scmp-mark">@if ($feature) Nie @else <span class="scmp-yes">Tak</span> @endif</td>
                            <td class="scmp-mark"><span class="scmp-yes">Tak</span></td>
                        </tr>
                    @endforeach
                </tbody>
            @endforeach
        </table>
    </div>

    <div class="scmp-result" data-scmp-js hidden>
        <div role="status" data-scmp-result></div>
        <div class="scmp-actions">
            <a href="/sektorcms-zamowienie">Przejdź do zamówienia</a>
            <button type="button" data-scmp-reset hidden>Wyczyść wybór</button>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-scmp]:not([data-ready])').forEach(function (root) {
            root.setAttribute('data-ready', '');
            var all = function (s) { return Array.prototype.slice.call(root.querySelectorAll(s)); };
            var one = function (s) { return root.querySelector(s); };
            var area = one('[data-scmp-area]'), diff = one('[data-scmp-diff]'), reset = one('[data-scmp-reset]');
            var rows = all('[data-scmp-row]'), needs = all('[data-scmp-need]'), result = one('[data-scmp-result]');

            all('[data-scmp-js]').forEach(function (el) { el.hidden = false; });
            all('[data-scmp-span]').forEach(function (el) { el.colSpan = 4; });

            function filter() {
                var shown = 0;
                all('[data-scmp-group]').forEach(function (group) {
                    var inArea = area.value === '' || area.value === group.dataset.scmpGroup, visible = 0;
                    Array.prototype.forEach.call(group.querySelectorAll('[data-scmp-row]'), function (row) {
                        row.hidden = !inArea || (diff.checked && row.dataset.scmpRow !== 'pro');
                        visible += row.hidden ? 0 : 1;
                    });
                    group.hidden = visible === 0;
                    shown += visible;
                });
                one('[data-scmp-count]').textContent = shown ? 'Widoczne funkcje: ' + shown + ' z {{ $total }}.' : 'W tym obszarze obie wersje mają te same funkcje.';
            }

            function line(tag, text) {
                var p = document.createElement('p'), el = document.createElement(tag);
                el.textContent = text;
                p.appendChild(el);
                result.appendChild(p);
            }

            function recommend() {
                var picked = needs.filter(function (n) { return n.checked; }).map(function (n) { return n.closest('[data-scmp-row]'); });
                var pro = picked.filter(function (r) { return r.dataset.scmpRow === 'pro'; }).map(function (r) { return r.dataset.name; });
                reset.hidden = picked.length === 0;
                result.textContent = '';
                if (!picked.length) {
                    line('span', 'Zaznacz potrzebne funkcje, a zobaczysz, która wersja wystarczy.');
                } else if (pro.length) {
                    line('strong', 'Potrzebujecie wersji Pro');
                    line('span', 'Tylko w Pro: ' + pro.join('; ') + '.');
                } else {
                    line('strong', 'Wystarczy wersja Free');
                    line('span', 'Wszystkie zaznaczone funkcje są w niej bezpłatnie.');
                }
            }

            area.addEventListener('change', filter);
            diff.addEventListener('change', filter);
            needs.forEach(function (n) { n.addEventListener('change', recommend); });
            reset.addEventListener('click', function () {
                needs.forEach(function (n) { n.checked = false; });
                recommend();
                needs[0].focus();
            });
            filter();
            recommend();
        });
    </script>
</div>
