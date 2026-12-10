// Deklaratywny AJAX weCMS (wzorowany na data-request z October CMS), bez zależności. Serwer: trait
// App\Http\Concerns\HandlesCmsAjax + trasa Route::cmsAjax(). Atrybuty:
//   data-request="onSave"                       handler kontrolera (submit formularza, click przycisku/linku,
//                                               change selecta/checkboxa, pisanie w polu wyszukiwania)
//   data-request-update="#lista: 'a.b.list', @#log: 'a.b.row', ^#log: 'a.b.row'"
//                                               # zastępuje treść, @ dopisuje na końcu, ^ na początku
//   data-request-data="id: 12, tryb: 'szybki'"  dodatkowe pola FormData (parser bez eval)
//   data-request-include="#filtr, #sort"        wartości innych pól (np. bieżący filtr listy)
//   data-request-confirm="Usunąć?"              pytanie przed wysłaniem (okno Alpine panelu albo confirm())
//   data-request-reset                          reset formularza po sukcesie
//   data-request-url="/adres"                   adres (też na przodku); domyślnie action formularza / bieżący adres
//   data-request-debounce="300"                 opóźnienie dla pól tekstowych
// Zdarzenia: wecms:flash na window ({type, message}) oraz wecms:before / wecms:success / wecms:error /
// wecms:complete na elemencie (bubbles, detail z odpowiedzią).

const TEXT_TYPES = new Set(['search', 'text', 'email', 'number', 'tel', 'url']);
const timers = new WeakMap();
let errorSeq = 0;

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function unquote(raw) {
    const v = raw.trim();
    const q = v[0];
    if ((q === "'" || q === '"') && v.endsWith(q) && v.length >= 2) {
        return v.slice(1, -1).replace(/\\(.)/g, '$1');
    }
    return v;
}

// "#a: 'x.y', @#b: 'z'" → [{selector, mode, partial}]
export function parseUpdate(attr) {
    const out = [];
    const re = /\s*([@^]?)([^:,'"]+?)\s*:\s*('(?:[^'\\]|\\.)*'|"(?:[^"\\]|\\.)*"|[^,\s]+)\s*(?:,|$)/g;
    let m;
    while ((m = re.exec(attr || '')) !== null) {
        if (m[0] === '') break;
        out.push({ mode: m[1] === '@' ? 'append' : m[1] === '^' ? 'prepend' : 'replace', selector: m[2].trim(), partial: unquote(m[3]) });
    }
    return out;
}

// "klucz: 'wartość', id: 12" → [[klucz, wartość], [id, '12']]
export function parseData(attr) {
    const out = [];
    const re = /\s*([A-Za-z_][\w.\[\]-]*)\s*:\s*('(?:[^'\\]|\\.)*'|"(?:[^"\\]|\\.)*"|[^,]*?)\s*(?:,|$)/g;
    let m;
    while ((m = re.exec(attr || '')) !== null) {
        if (m[0] === '') break;
        out.push([m[1], unquote(m[2])]);
    }
    return out;
}

// Laravel zwraca błędy w notacji kropkowej (items.0.name) — pole ma name="items[0][name]".
function fieldName(key) {
    const [first, ...rest] = key.split('.');
    return first + rest.map((p) => '[' + p + ']').join('');
}

function requestUrl(el, form) {
    const own = el.getAttribute('data-request-url');
    if (own) return own;
    const ancestor = el.parentElement?.closest('[data-request-url]')?.getAttribute('data-request-url');
    if (ancestor) return ancestor;
    return form?.getAttribute('action') || window.location.href;
}

async function confirmed(message) {
    if (!message) return true;
    const store = window.Alpine?.store?.('confirm');
    if (store?.ask) return (await store.ask(message)) === 'ok';
    return window.confirm(message);
}

function buildFormData(el, form, submitter) {
    const fd = form ? new FormData(form, submitter && submitter.form === form ? submitter : undefined) : new FormData();
    if (!form && el.name && !(el.type === 'checkbox' && !el.checked)) fd.append(el.name, el.value);
    // Ukryte _method (PUT/DELETE formularza bez JS) zmieniłoby metodę żądania i trasę.
    fd.delete('_method');
    for (const sel of (el.getAttribute('data-request-include') || '').split(',').map((s) => s.trim()).filter(Boolean)) {
        document.querySelectorAll(sel).forEach((field) => {
            if (!field.name || field.disabled || (['checkbox', 'radio'].includes(field.type) && !field.checked)) return;
            fd.set(field.name, field.value);
        });
    }
    for (const [k, v] of parseData(el.getAttribute('data-request-data'))) fd.set(k, v);
    return fd;
}

function clearErrors(scope) {
    if (!scope) return;
    scope.querySelectorAll('[data-wecms-error]').forEach((p) => {
        const field = scope.querySelector(`[aria-describedby~="${p.id}"]`);
        if (field) {
            const rest = field.getAttribute('aria-describedby').split(/\s+/).filter((id) => id && id !== p.id);
            rest.length ? field.setAttribute('aria-describedby', rest.join(' ')) : field.removeAttribute('aria-describedby');
            field.removeAttribute('aria-invalid');
        }
        p.remove();
    });
}

function findField(scope, key) {
    const name = fieldName(key);
    const esc = (s) => (window.CSS?.escape ? CSS.escape(s) : s.replace(/["\\]/g, '\\$&'));
    return scope.querySelector(`[name="${esc(name)}"]`)
        || scope.querySelector(`[name="${esc(name)}[]"]`)
        || document.querySelector(`[form="${scope.id || '\u0000'}"][name="${esc(name)}"]`);
}

// Zwraca komunikaty, których nie dało się przypiąć do pola (pokazujemy je jako flash).
function showErrors(scope, errors) {
    const orphaned = [];
    let first = null;
    for (const [key, messages] of Object.entries(errors || {})) {
        const message = [].concat(messages).join(' ');
        const field = scope ? findField(scope, key) : null;
        if (!field) {
            orphaned.push(message);
            continue;
        }
        const p = document.createElement('p');
        p.id = 'wecms-error-' + (++errorSeq);
        p.className = 'wecms-field-error mt-1 text-sm font-bold text-red-700';
        p.setAttribute('role', 'alert');
        p.setAttribute('data-wecms-error', '');
        p.textContent = message;
        field.setAttribute('aria-invalid', 'true');
        field.setAttribute('aria-describedby', [field.getAttribute('aria-describedby'), p.id].filter(Boolean).join(' '));
        (field.closest('label') || field).insertAdjacentElement('afterend', p);
        first ??= field;
    }
    first?.focus();
    return orphaned;
}

function flash(type, message) {
    if (message) window.dispatchEvent(new CustomEvent('wecms:flash', { detail: { type, message } }));
}

function applyPartials(updates, partials) {
    for (const { selector, mode, partial } of updates) {
        if (!(partial in (partials || {}))) continue;
        document.querySelectorAll(selector).forEach((target) => {
            const html = partials[partial];
            if (mode === 'append') target.insertAdjacentHTML('beforeend', html);
            else if (mode === 'prepend') target.insertAdjacentHTML('afterbegin', html);
            else target.innerHTML = html;
        });
    }
}

function setBusy(nodes, busy) {
    for (const n of nodes) {
        if (!n) continue;
        if (busy) {
            n.setAttribute('aria-busy', 'true');
            if ('disabled' in n && !n.disabled && n.tagName !== 'FORM' && !TEXT_TYPES.has(n.type)) {
                n.disabled = true;
                n.dataset.wecmsDisabled = '1';
            }
        } else {
            n.removeAttribute('aria-busy');
            if (n.dataset.wecmsDisabled) {
                n.disabled = false;
                delete n.dataset.wecmsDisabled;
            }
        }
    }
}

// wecms:before można anulować (event.preventDefault()) — żądanie nie zostanie wysłane.
const emit = (el, name, detail) => el.dispatchEvent(new CustomEvent(name, { bubbles: true, cancelable: name === 'wecms:before', detail }));

export async function request(el, { submitter = null } = {}) {
    const handler = el.getAttribute('data-request');
    if (!/^on[A-Z][A-Za-z0-9_]*$/.test(handler || '')) return null;
    const form = el.tagName === 'FORM' ? el : el.form || el.closest('form');
    if (!(await confirmed(el.getAttribute('data-request-confirm')))) return null;

    const updates = parseUpdate(el.getAttribute('data-request-update'));
    const trigger = submitter || (el.tagName === 'FORM' ? null : el);
    const busy = [trigger, el.tagName === 'FORM' ? el : null].filter(Boolean);
    if (!emit(el, 'wecms:before', { handler })) return null;

    setBusy(busy, true);
    clearErrors(form);
    let json = null;
    try {
        const res = await fetch(requestUrl(el, form), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-WECMS-Request': '1',
                'X-WECMS-Handler': handler,
                'X-WECMS-Partials': [...new Set(updates.map((u) => u.partial))].join('&'),
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
                Accept: 'application/json',
            },
            body: buildFormData(el, form, submitter),
        });
        json = await res.json().catch(() => null);
        if (!res.ok || !json?.ok) {
            const message = json?.message || (res.status === 419 ? 'Sesja wygasła. Odśwież stronę i spróbuj ponownie.' : 'Nie udało się wykonać akcji (' + res.status + ').');
            const orphaned = res.status === 422 ? showErrors(form, json?.errors) : [message];
            if (res.status === 422 && !form) orphaned.push(message);
            [...new Set(orphaned)].forEach((m) => flash('error', m));
            emit(el, 'wecms:error', { status: res.status, response: json });
            return json;
        }
        applyPartials(updates, json.partials);
        (json.flash || []).forEach((f) => flash(f.type, f.message));
        if (form && el.hasAttribute('data-request-reset')) form.reset();
        emit(el, 'wecms:success', { response: json });
        if (json.redirect) window.location.assign(json.redirect);
        return json;
    } catch (e) {
        flash('error', 'Brak połączenia z serwerem. Spróbuj ponownie.');
        emit(el, 'wecms:error', { status: 0, error: e });
        return null;
    } finally {
        setBusy(busy, false);
        emit(el, 'wecms:complete', { response: json });
    }
}

export function init(root = document) {
    if (root.__wecmsAjax) return;
    root.__wecmsAjax = true;

    root.addEventListener('submit', (e) => {
        const form = e.target.closest?.('form[data-request]');
        if (!form) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        request(form, { submitter: e.submitter || null });
    }, true);

    root.addEventListener('click', (e) => {
        const el = e.target.closest?.('[data-request]');
        if (!el || el.tagName === 'FORM' || !['A', 'BUTTON'].includes(el.tagName) || el.disabled) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        request(el);
    }, true);

    root.addEventListener('change', (e) => {
        const el = e.target;
        if (!el.matches?.('select[data-request], input[type="checkbox"][data-request], input[type="radio"][data-request]')) return;
        request(el);
    });

    root.addEventListener('input', (e) => {
        const el = e.target;
        if (!el.matches?.('input[data-request]') || !TEXT_TYPES.has(el.type)) return;
        clearTimeout(timers.get(el));
        timers.set(el, setTimeout(() => request(el), Number(el.getAttribute('data-request-debounce') || 300)));
    });
}

window.wecmsAjax = { request, init, parseUpdate, parseData };
