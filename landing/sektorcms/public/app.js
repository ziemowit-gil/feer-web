document.documentElement.classList.add('js');

document.querySelectorAll('[data-feature]').forEach(function (item) {
    item.addEventListener('toggle', function () {
        if (!item.open) return;
        document.querySelectorAll('[data-stage]').forEach(function (img) {
            img.classList.toggle('on', img.dataset.stage === item.dataset.feature);
        });
    });
});

(function () {
    var picker = document.querySelector('[data-picker]');
    var answer = picker.querySelector('[data-answer]');
    var start = answer.textContent;
    var boxes = Array.from(picker.querySelectorAll('input'));

    function add(tag, text) {
        var p = document.createElement('p'), el = document.createElement(tag);
        el.textContent = text;
        p.appendChild(el);
        answer.appendChild(p);
    }

    function update() {
        var picked = boxes.filter(function (b) { return b.checked; });
        var pro = picked.filter(function (b) { return b.dataset.pro === '1'; }).map(function (b) { return b.value; });
        answer.textContent = '';
        if (!picked.length) return add('span', start);
        add('strong', pro.length ? 'Potrzebujecie wersji Pro' : 'Wystarczy wersja Free');
        add('span', pro.length ? 'Tylko w Pro: ' + pro.join('; ') + '.' : 'Wszystkie zaznaczone funkcje są w niej bezpłatnie.');
    }

    boxes.forEach(function (b) { b.addEventListener('change', update); });
    if (boxes.some(function (b) { return b.checked; })) update();
})();

(function () {
    var focus = document.querySelector('[data-focus]');
    if (focus) focus.focus();
    var form = document.querySelector('[data-form]');
    if (form) form.addEventListener('submit', function () {
        var button = form.querySelector('button');
        button.setAttribute('aria-disabled', 'true');
        button.textContent = 'Zapisuję…';
    });
})();
