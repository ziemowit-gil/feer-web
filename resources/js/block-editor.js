// Edytor blokowy w stylu Gutenberga — strony, aktualności i działania.
//
// Treść to drzewo bloków { id, type, attrs, inner? }. Edycja odbywa się na
// stylach frontu (.prose), więc redakcja widzi stronę tak, jak zobaczy ją
// odwiedzający. Zapis wysyła bloki (bez id) do BlockEditorController, który
// je czyści (App\Support\BlockRenderer) i renderuje HTML do kolumny `content`.
//
// Układ: górny pasek (wstawianie, cofnij/ponów, widok listy, dostępność, zapis),
// lewy panel (bloki i wzorce / widok listy / uwagi dostępności), płótno
// z blokami i pływającym paskiem narzędzi bloku, prawy panel (Strona / Blok).

// Logika bez DOM (pozycja bloku po cofnięciu, ustawienia po zapisie) jest w osobnym module, testowanym przez `node --test`.
import { blockPath, mergeSavedSettings, nearestBlockId } from './block-editor-state.js';

const mount = document.getElementById('block-editor');
if (mount) {
    start(JSON.parse(mount.dataset.config || '{}'));
}

function start(config) {
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    // Rodzaj edytowanej treści (strona / aktualność / działanie) i etykiety interfejsu.
    const TARGET = config.target || { type: 'page', id: config.page.id };
    const L = {
        kind: 'Strona', title: 'Tytuł strony', back: 'Wróć do strony', view: 'Zobacz stronę', form: 'Otwórz formularz strony',
        typeLabel: 'Typ strony', published: 'opublikowana', publishedLong: 'Opublikowana', draftLong: 'Szkic (niewidoczna publicznie)',
        contentLabel: 'Treść strony', more: 'Adres, menu, publikacja, dostęp, szablon i pola typu strony są w klasycznym formularzu.',
        imported: 'Ta strona była edytowana w klasycznym edytorze', empty: 'Strona nie ma jeszcze bloków.', titleRequired: 'Tytuł strony nie może być pusty.',
        ...(config.labels || {}),
    };
    // Klucz stron bez prefiksu typu — zgodność z kopiami roboczymi sprzed obsługi aktualności i działań.
    const DRAFT_KEY = 'block-editor-draft-' + (TARGET.type === 'page' ? '' : TARGET.type + '-') + config.page.id;

    // ── Pomocnicze ─────────────────────────────────────────────────────────
    let uidCounter = 0;
    const uid = () => 'b' + Date.now().toString(36) + (uidCounter++).toString(36);

    function h(tag, props, ...children) {
        const el = document.createElement(tag);
        for (const [k, v] of Object.entries(props || {})) {
            if (v === undefined || v === null || v === false) continue;
            if (k === 'class') el.className = v;
            else if (k === 'html') el.innerHTML = v;
            else if (k === 'text') el.textContent = v;
            else if (k === 'value') el.value = v;
            else if (k === 'checked') el.checked = !!v;
            else if (k.startsWith('on') && typeof v === 'function') el.addEventListener(k.slice(2).toLowerCase(), v);
            else if (v === true) el.setAttribute(k, '');
            else el.setAttribute(k, v);
        }
        for (const c of children.flat(Infinity)) {
            if (c === null || c === undefined || c === false) continue;
            el.append(c instanceof Node ? c : document.createTextNode(String(c)));
        }
        return el;
    }
    const icon = (name) => h('i', { class: 'fa-solid fa-' + name, 'aria-hidden': 'true' });
    const escapeHtml = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const textOf = (html) => { const d = document.createElement('div'); d.innerHTML = html || ''; return d.textContent.replace(/ /g, ' ').trim(); };
    const safeUrl = (url) => /^(https?:\/\/|mailto:|tel:|\/(?!\/)|#|\?)/i.test((url || '').trim());
    const clone = (v) => JSON.parse(JSON.stringify(v));
    const debounce = (fn, ms) => { let t = null; return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); }; };
    const SHORTCODE_RE = /^\[[a-z0-9_-]+(?::[^\]\r\n]{1,200})?\]$/i;
    // Jak App\Support\ShortcodeParser::DETECT_PATTERN — czy HTML zawiera shortcode do wyrenderowania.
    const SHORTCODE_DETECT = /\[(?:(?:formularz|kafelki):[a-z0-9_-]+|kafelki-zestaw:\d+|blok:\d+|pasek:\d+|banery:[a-z0-9_-]+|baner:\d+|klauzule-rodo(?::[a-z]{2})?|nabory|zapytania-ofertowe|(?:podstrony|aktualnosci|materialy)(?::[^\]\r\n<]{0,200})?|faq(?::[^\]\r\n<]{0,400})?)\]/i;

    // Shortcode'y list linków — jak App\Support\SubpageList::shortcode() i NewsList::shortcode().
    const LIST_LAYOUTS = [['lista', 'Prosta lista linków'], ['zajawki', 'Lista z zajawką'], ['kafle', 'Kafle w 2 kolumnach']];
    function subpagesCode(a) {
        const parts = [];
        if (a.manual && a.picked?.length) parts.push('wybrane=' + a.picked.join(','));
        else if (a.source === 'page' && a.page) parts.push('strona=' + a.page);
        if (a.sort === 'alfabet') parts.push('sortowanie=alfabet');
        if (Number(a.depth) === 2) parts.push('poziomy=2');
        if (a.layout && a.layout !== 'lista') parts.push('wyglad=' + a.layout);
        return '[podstrony' + (parts.length ? ':' + parts.join(';') : '') + ']';
    }
    function newsCode(a) {
        const parts = [];
        if (a.category) parts.push('kategoria=' + a.category);
        if (Number(a.limit) && Number(a.limit) !== 5) parts.push('liczba=' + Number(a.limit));
        if (a.sort === 'alfabet') parts.push('sortowanie=alfabet');
        if (a.layout && a.layout !== 'lista') parts.push('wyglad=' + a.layout);
        return '[aktualnosci' + (parts.length ? ':' + parts.join(';') : '') + ']';
    }
    // Jak App\Support\MaterialList::shortcode().
    function materialsCode(a) {
        const parts = [];
        if (a.group) parts.push('grupa=' + a.group);
        if (a.type) parts.push('typ=' + a.type);
        if (Number(a.limit) && Number(a.limit) !== 6) parts.push('liczba=' + Number(a.limit));
        return '[materialy' + (parts.length ? ':' + parts.join(';') : '') + ']';
    }
    // Jak App\Support\FaqSection::shortcode() — sekcja FAQ z modułu FAQ.
    function faqCode(a) {
        const clean = (v) => String(v || '').replace(/[;\[\]\r\n]/g, ' ').trim();
        const opts = [];
        if (clean(a.title)) opts.push('tytul=' + clean(a.title));
        if (clean(a.intro)) opts.push('wstep=' + clean(a.intro));
        if (Number(a.limit) > 0) opts.push('limit=' + Number(a.limit));
        if ([3, 4].includes(Number(a.level))) opts.push('poziom=' + Number(a.level));
        const cats = (a.categories || []).map((c) => clean(c).replace(/,/g, ' ')).filter(Boolean).join(', ');
        if (!cats && !opts.length) return '[faq]';
        return '[faq: ' + cats + (opts.length ? '; ' + opts.join('; ') : '') + ']';
    }
    function faqBlockFromCode(code) {
        const m = code.match(/^\[faq(?::([^\]]*))?\]$/i);
        if (!m) return null;
        const a = { categories: [], title: '', intro: '', limit: null, level: 2 };
        (m[1] || '').split(';').forEach((p, i) => {
            p = p.trim();
            const kv = p.match(/^(tytu[lł]|wst[eę]p|limit|poziom)\s*=\s*(.*)$/i);
            if (kv) {
                const k = kv[1].toLowerCase().replace('ł', 'l').replace('ę', 'e');
                if (k === 'tytul') a.title = kv[2].trim();
                else if (k === 'wstep') a.intro = kv[2].trim();
                else if (k === 'limit') a.limit = Math.min(50, Number(kv[2]) || 0) || null;
                else if (k === 'poziom') a.level = [3, 4].includes(Number(kv[2])) ? Number(kv[2]) : 2;
            } else if (i === 0 && p) a.categories = p.split(',').map((c) => c.trim()).filter(Boolean);
        });
        return block('faqmodule', a);
    }
    // Shortcode listy z treści (klasyczny edytor, wklejanie) → atrybuty bloku.
    function listBlockFromCode(code) {
        const m = code.match(/^\[(podstrony|aktualnosci|materialy)(?::([^\]]*))?\]$/i);
        if (!m) return faqBlockFromCode(code);
        const o = {};
        (m[2] || '').split(/[;|]/).forEach((p) => { const i = p.indexOf('='); if (i > 0) o[p.slice(0, i).trim().toLowerCase()] = p.slice(i + 1).trim(); });
        if (m[1].toLowerCase() === 'materialy') {
            return block('materials', { group: (config.materialGroups || {})[o.grupa] ? o.grupa : null, type: (config.materialTypes || {})[o.typ] ? o.typ : null, limit: Math.min(24, Number(o.liczba) || 6) });
        }
        const layout = ['lista', 'zajawki', 'kafle'].includes(o.wyglad) ? o.wyglad : 'lista';
        if (m[1].toLowerCase() === 'aktualnosci') {
            return block('newslist', { category: Number(o.kategoria) || null, limit: Math.min(30, Number(o.liczba) || 5), sort: o.sortowanie === 'alfabet' ? 'alfabet' : 'najnowsze', layout });
        }
        const picked = (o.wybrane || '').split(',').map(Number).filter((n) => n > 0);
        const page = Number(o.strona) || null;
        return block('subpages', { source: page ? 'page' : 'current', page, manual: picked.length > 0, picked, sort: o.sortowanie === 'alfabet' ? 'alfabet' : 'drzewo', depth: Number(o.poziomy) === 2 ? 2 : 1, layout });
    }

    // fetch odrzuca obietnicę z angielskim komunikatem przeglądarki („Failed to fetch”) tylko przy błędzie sieci — pokazujemy go po polsku.
    async function apiFetch(url, init) {
        try { return await fetch(url, init); } catch (e) { throw new Error('Brak połączenia z serwerem. Sprawdź internet i spróbuj ponownie.'); }
    }

    async function postJson(url, data) {
        const res = await apiFetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(data),
        });
        const json = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(Object.values(json.errors || {})[0]?.[0] || json.message || 'Błąd serwera (' + res.status + ').');
        return json;
    }

    // Podgląd HTML z serwera (shortcode'y): bez skryptów, obsługi zdarzeń i adresów javascript:.
    // <template> parsuje treść bez wczytywania obrazów i bez wykonywania czegokolwiek.
    function sanitizePreview(html) {
        const tpl = document.createElement('template');
        tpl.innerHTML = html || '';
        tpl.content.querySelectorAll('script, noscript, object, embed, base, meta, link').forEach((el) => el.remove());
        tpl.content.querySelectorAll('*').forEach((el) => {
            for (const a of [...el.attributes]) {
                const name = a.name.toLowerCase();
                if (name.startsWith('on') || name === 'autofocus') el.removeAttribute(a.name);
                else if (['href', 'src', 'action', 'formaction', 'xlink:href'].includes(name) && /^\s*javascript:/i.test(a.value)) el.removeAttribute(a.name);
            }
        });
        return tpl.content;
    }

    function embedSrc(url) {
        let m = (url || '').match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);
        if (m) return 'https://www.youtube-nocookie.com/embed/' + m[1];
        m = (url || '').match(/vimeo\.com\/(?:video\/)?(\d+)/);
        if (m) return 'https://player.vimeo.com/video/' + m[1] + '?dnt=1';
        return null;
    }

    // Biała lista znaczników inline — jak App\Support\BlockRenderer::inline().
    const INLINE_TAGS = new Set(['STRONG', 'B', 'EM', 'I', 'A', 'BR', 'CODE', 'S', 'SUB', 'SUP', 'MARK']);
    const DROP_TAGS = new Set(['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'TEMPLATE', 'NOSCRIPT', 'META', 'LINK', 'SVG', 'MATH', 'FORM', 'INPUT', 'BUTTON', 'SELECT', 'TEXTAREA', 'TITLE', 'HEAD']);
    const BLOCKISH = new Set(['P', 'DIV', 'LI', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'TR', 'BLOCKQUOTE']);

    function cleanInline(html) {
        const doc = new DOMParser().parseFromString('<div id="r">' + (html || '') + '</div>', 'text/html');
        const root = doc.getElementById('r');
        const walk = (node) => {
            for (const c of [...node.childNodes]) {
                if (c.nodeType === 8) { c.remove(); continue; }
                if (c.nodeType !== 1) continue;
                const tag = c.tagName;
                if (DROP_TAGS.has(tag)) { c.remove(); continue; }
                walk(c);
                // Google Docs owija całą treść w <b style="font-weight:normal">.
                const fakeBold = tag === 'B' && /font-weight:\s*(normal|400)/i.test(c.getAttribute('style') || '');
                if (!INLINE_TAGS.has(tag) || fakeBold) {
                    if (BLOCKISH.has(tag) && c.previousSibling) c.before(doc.createElement('br'));
                    c.replaceWith(...c.childNodes);
                    continue;
                }
                const href = c.getAttribute('href');
                const blank = c.getAttribute('target') === '_blank';
                for (const a of [...c.attributes]) c.removeAttribute(a.name);
                if (tag === 'A') {
                    if (href && safeUrl(href)) {
                        c.setAttribute('href', href.trim());
                        if (blank) { c.setAttribute('target', '_blank'); c.setAttribute('rel', 'noopener'); }
                    } else {
                        c.replaceWith(...c.childNodes);
                    }
                }
            }
        };
        walk(root);
        return root.innerHTML.replace(/(<br\s*\/?>\s*)+$/i, '').trim();
    }

    // ── Definicje bloków ───────────────────────────────────────────────────
    // Bloki dokładane przez moduły (App\Support\EditorBlocks::extend, np. „Zbiórki online”): własna grupa w „Wstaw”,
    // zapis jako shortcode z podglądem na żywo. Na stronach samego modułu (first) ich grupa jest na górze.
    const MB = config.moduleBlocks || {};
    const CORE_CATS = { text: 'Tekst', media: 'Multimedia', design: 'Układ i wyróżnienia', modules: 'Moduły (jak w klasycznym edytorze)', widgets: 'Zaawansowane' };
    const CATEGORIES = MB.first ? { ...(MB.categories || {}), ...CORE_CATS } : { ...CORE_CATS, ...(MB.categories || {}) };
    // Elementy z menu „Wstaw” klasycznego edytora (App\Support\ClassicInserts) — w edytorze blokowym to bloki „Shortcode”
    // z wybranym modułem albo wzorce HTML, więc oba edytory pozwalają wstawić to samo.
    const CI = config.classic || {};
    const firstCode = (list, fmt) => (list && list.length ? fmt(list[0].value) : '');

    const BLOCKS = {
        paragraph: { title: 'Akapit', icon: 'paragraph', cat: 'text', desc: 'Zwykły tekst. Wpisz „/”, aby wybrać inny blok.', keywords: ['tekst', 'p'], rich: true, align: true, transforms: ['heading', 'list', 'quote'], create: () => ({ text: '', align: 'left', lead: false }) },
        heading: { title: 'Nagłówek', icon: 'heading', cat: 'text', desc: 'Śródtytuł porządkujący treść. Tworzy spis treści strony.', keywords: ['h2', 'h3', 'tytuł', 'śródtytuł'], rich: true, align: true, transforms: ['paragraph', 'quote'], create: () => ({ text: '', level: 2, align: 'left', anchor: '' }) },
        list: { title: 'Lista', icon: 'list-ul', cat: 'text', desc: 'Lista punktowana lub numerowana.', keywords: ['punkty', 'wypunktowanie', 'numerowana', 'ul', 'ol'], rich: true, transforms: ['paragraph'], create: () => ({ ordered: false, items: [''] }) },
        quote: { title: 'Cytat', icon: 'quote-left', cat: 'text', desc: 'Wyróżniona wypowiedź z podpisem autora.', keywords: ['wypowiedź', 'blockquote'], rich: true, transforms: ['paragraph'], create: () => ({ text: '', cite: '' }) },
        table: { title: 'Tabela', icon: 'table', cat: 'text', desc: 'Dane w wierszach i kolumnach, z nagłówkami.', keywords: ['dane', 'cennik', 'zestawienie'], create: () => ({ caption: '', headerRow: true, headerColumn: false, rows: [['', '', ''], ['', '', ''], ['', '', '']] }) },
        details: { title: 'Rozwijana sekcja', icon: 'caret-down', cat: 'text', desc: 'Tytuł i treść widoczna po rozwinięciu. Kilka pod rzędem tworzy akordeon (np. FAQ).', keywords: ['akordeon', 'faq', 'pytanie', 'szczegóły'], container: true, create: () => ({ summary: '', open: false }), inner: () => [block('paragraph')] },
        image: { title: 'Obraz', icon: 'image', cat: 'media', desc: 'Zdjęcie lub grafika z opisem alternatywnym.', keywords: ['zdjęcie', 'grafika', 'foto', 'img'], create: () => ({ url: '', alt: '', decorative: false, caption: '', width: 'full', href: '' }) },
        gallery: { title: 'Galeria', icon: 'images', cat: 'media', desc: 'Kilka zdjęć w siatce.', keywords: ['zdjęcia', 'fotorelacja'], create: () => ({ columns: 3, images: [] }) },
        embed: { title: 'Film (YouTube, Vimeo)', icon: 'circle-play', cat: 'media', desc: 'Osadzony film. YouTube w trybie bez ciasteczek.', keywords: ['wideo', 'youtube', 'vimeo', 'osadzenie', 'film'], create: () => ({ url: '', title: '', caption: '' }) },
        phone: { title: 'Numer telefonu', icon: 'phone', cat: 'design', desc: 'Numer do kontaktu ukryty za przyciskiem: odwiedzający odsłania go najechaniem, klawiaturą albo kliknięciem.', keywords: ['telefon', 'numer', 'komórka', 'kontakt', 'zadzwoń', 'centrala'], create: () => ({ label: 'Zadzwoń do nas', number: '', note: '' }) },
        file: { title: 'Plik do pobrania', icon: 'file-arrow-down', cat: 'media', desc: 'Odnośnik do dokumentu (PDF, DOCX…).', keywords: ['pdf', 'dokument', 'załącznik', 'pobierz'], create: () => ({ url: '', label: '', description: '' }) },
        buttons: { title: 'Przyciski', icon: 'hand-pointer', cat: 'design', desc: 'Wezwanie do działania — jeden lub kilka przycisków.', keywords: ['cta', 'przycisk', 'link', 'zapisz się'], align: true, create: () => ({ align: 'left', items: [{ label: 'Dowiedz się więcej', url: '', variant: 'brand', newTab: false }] }) },
        banner: { title: 'Baner sekcji', icon: 'panorama', cat: 'design', desc: 'Szeroki pasek z grafiką po lewej i tytułem sekcji, np. „Nasze media społecznościowe”. Może prowadzić do strony.', keywords: ['baner', 'banner', 'pasek', 'sekcja', 'tytuł', 'nagłówek', 'grafika'], create: () => ({ title: '', level: 2, url: '', alt: '', decorative: true, size: 'large', tone: 'gray', href: '' }) },
        imagebanner: { title: 'Baner graficzny', icon: 'rectangle-ad', cat: 'design', desc: 'Gotowa grafika z tekstem na całą szerokość, zwykle jako link (np. „Zarezerwuj termin”). Kilka pod rzędem tworzy listę banerów.', keywords: ['baner', 'banner', 'grafika', 'reklama', 'link', 'kafel', 'promocja'], create: () => ({ url: '', alt: '', href: '', newTab: false, width: 0, height: 0 }) },
        // Stara ramka (content-box/-note/-important): nie do wstawiania — zastąpiła ją „Ramka informacyjna” z kreatora;
        // zostaje, by istniejące ramki dało się dalej edytować i rozgrupować.
        partnerevent: { title: 'Ramka partnera', icon: 'handshake', cat: 'design', desc: 'Pomarańczowa ramka z grafiką: wydarzenie innego organizatora, kontakt do niego i informacja, że nie jesteśmy organizatorem.', keywords: ['ramka', 'partner', 'organizator', 'wydarzenie', 'uwaga', 'komunikat'], create: () => ({ text: 'Jeżeli masz pytania, skontaktuj się z… (organizator, e-mail lub telefon). Nie jesteśmy organizatorem tego wydarzenia.' }) },
        callout: { title: 'Ramka (stara)', icon: 'rectangle-list', cat: 'design', desc: 'Wyróżniona treść: ramka, notatka/ostrzeżenie albo ważna informacja.', keywords: ['ważne', 'uwaga', 'notatka', 'ostrzeżenie', 'box'], hidden: true, container: true, create: () => ({ variant: 'box' }), inner: () => [block('paragraph')] },
        columns: { title: 'Kolumny', icon: 'table-columns', cat: 'design', desc: 'Treść obok siebie (na telefonie jedna pod drugą).', keywords: ['układ', 'dwie kolumny', 'grid'], container: true, create: () => ({ ratio: 'equal' }), inner: () => [block('column'), block('column')] },
        column: { title: 'Kolumna', icon: 'square', cat: 'design', desc: 'Jedna kolumna układu.', container: true, hidden: true, create: () => ({}), inner: () => [block('paragraph')] },
        separator: { title: 'Separator', icon: 'minus', cat: 'design', desc: 'Pozioma linia oddzielająca sekcje.', keywords: ['linia', 'hr', 'podział'], create: () => ({}) },
        // Zakładki (kontener jak kolumny): bez skryptu i w czytnikach ekranu — sekcje z nagłówkami; ze skryptem — karty ARIA.
        tabs: { title: 'Zakładki', icon: 'folder', cat: 'design', desc: 'Treść podzielona na zakładki (np. „Dla kogo”, „Program”, „Zapisy”). Bez JavaScriptu — sekcje z nagłówkami jedna pod drugą.', keywords: ['zakładki', 'karty', 'tabs', 'sekcje'], container: true, create: () => ({ level: 2 }), inner: () => [block('tab', { label: 'Zakładka 1' }), block('tab', { label: 'Zakładka 2' })] },
        tab: { title: 'Zakładka', icon: 'folder-open', cat: 'design', desc: 'Jedna zakładka bloku „Zakładki”.', container: true, hidden: true, create: () => ({ label: '' }), inner: () => [block('paragraph')] },
        // Bloki typowane: stała struktura (nagłówki, alt, przyciski) zamiast układania wyglądu z akapitów.
        // Starszy blok FAQ: dalej edytowalny na istniejących stronach, w wyborze zastąpiony typem strukturalnym „FAQ” (faqlist).
        faq: { hidden: true, title: 'Pytania i odpowiedzi', icon: 'circle-question', cat: 'text', desc: 'Pytania z rozwijanymi odpowiedziami (FAQ) i opcjonalnym nagłówkiem sekcji.', keywords: ['faq', 'pytania', 'odpowiedzi', 'akordeon'], create: () => ({ title: 'Najczęstsze pytania', level: 2, items: [{ q: '', a: '' }] }) },
        cta: { title: 'Wezwanie do działania', icon: 'bullhorn', cat: 'design', desc: 'Nagłówek, krótki tekst i jeden wyraźny przycisk na jasnym tle (np. zapisy, apel o darowiznę).', keywords: ['cta', 'apel', 'zapisy', 'wezwanie', 'darowizna', 'przycisk'], create: () => ({ title: '', level: 2, text: '', label: '', url: '', newTab: false, tone: 'light' }) },
        people: { title: 'Zespół / osoby do kontaktu', icon: 'users', cat: 'design', desc: 'Karty osób: zdjęcie, imię i nazwisko, funkcja, krótki opis, e-mail i telefon.', keywords: ['zespół', 'osoby', 'kontakt', 'pracownicy', 'koordynator'], create: () => ({ level: 3, columns: 3, items: [{ name: '', role: '', photo: '', email: '', phone: '', bio: '' }] }) },
        cards: { title: 'Siatka kart', icon: 'table-cells', cat: 'design', desc: 'Karty z grafiką, tytułem, krótkim opisem i linkiem — np. oferta, programy, obszary działania.', keywords: ['karty', 'siatka', 'kafelki', 'oferta', 'grid'], create: () => ({ level: 3, columns: 3, items: [1, 2, 3].map(() => ({ title: '', text: '', image: '', alt: '', url: '' })) }) },
        logos: { title: 'Logotypy partnerów', icon: 'handshake', cat: 'design', desc: 'Siatka logo partnerów i grantodawców — każde z nazwą (tekst alternatywny) i opcjonalnym linkiem.', keywords: ['logo', 'logotypy', 'partnerzy', 'sponsorzy', 'grantodawcy', 'finansowanie', 'patroni'], create: () => ({ title: '', level: 2, columns: 4, items: [1, 2, 3, 4].map(() => ({ name: '', image: '', url: '' })) }) },
        timeline: { title: 'Oś czasu', icon: 'timeline', cat: 'design', desc: 'Etapy projektu albo historia organizacji: data, tytuł i krótki opis, w kolejności.', keywords: ['oś czasu', 'historia', 'etapy', 'harmonogram', 'kalendarium', 'kamienie milowe', 'timeline'], create: () => ({ level: 3, items: [1, 2, 3].map(() => ({ date: '', title: '', text: '' })) }) },
        stats: { title: 'Liczby', icon: 'chart-simple', cat: 'design', desc: 'Duże liczby z podpisem — efekty projektu, roku albo działalności (np. „1200 osób na szkoleniach”).', keywords: ['liczby', 'statystyki', 'efekty', 'wyniki', 'dane', 'w liczbach', 'stats'], create: () => ({ title: '', level: 2, columns: 4, items: [1, 2, 3, 4].map(() => ({ value: '', label: '' })) }) },
        steps: { title: 'Kroki', icon: 'list-ol', cat: 'design', desc: 'Numerowane kroki z tytułem i opisem — np. „Jak się zapisać”, „Jak wygląda audyt”.', keywords: ['kroki', 'etapy', 'krok po kroku', 'jak to działa', 'instrukcja', 'proces'], create: () => ({ level: 3, items: [1, 2, 3].map(() => ({ title: '', text: '' })) }) },
        checklist: { title: 'Lista z ptaszkami', icon: 'list-check', cat: 'text', desc: 'Punkty z ikoną ptaszka — zalety, warunki udziału, „czego się nauczysz”.', keywords: ['ptaszki', 'checklista', 'zalety', 'korzyści', 'warunki', 'lista', 'check'], create: () => ({ title: '', level: 3, items: ['', '', ''] }) },
        pictograms: { title: 'Piktogramy dostępności', icon: 'universal-access', cat: 'design', desc: 'Ikony udogodnień: audiodeskrypcja, napisy, pętla indukcyjna, PJM, ETR, miejsce wyciszenia… Z nazwami czytelnymi dla czytników ekranu.', keywords: ['piktogramy', 'ikony', 'dostępność', 'udogodnienia', 'pjm', 'audiodeskrypcja', 'napisy', 'pętla', 'etr', 'deklaracja'], create: () => ({ title: '', level: 2, labels: true, size: 'medium', items: [] }) },
        // Blok wspólny = wstawka [blok:ID]: jedna treść na wielu stronach, poprawka w jednym miejscu działa wszędzie.
        sharedblock: { as: 'shortcode', title: 'Blok wspólny', icon: 'link', cat: 'design', desc: 'Ta sama treść na wielu stronach (np. kontakt, numer konta, apel) — poprawka bloku wspólnego zmienia go wszędzie.', keywords: ['wspólny', 'powtarzalny', 'globalny', 'kontakt', 'numer konta', 'reużywalny'], hidden: !(CI.sharedBlocks || []).length || !!config.shared, create: () => ({ code: firstCode(CI.sharedBlocks, (v) => '[blok:' + v + ']') }) },
        shortcode: { title: 'Shortcode', icon: 'code', cat: 'widgets', desc: 'Osadzenie modułu: formularz, kafelki, blok z kreatora.', keywords: ['formularz', 'kafelki', 'blok', 'moduł'], create: () => ({ code: '' }) },
        subpages: { title: 'Lista podstron', icon: 'sitemap', cat: 'widgets', desc: 'Linki do podstron tej lub wskazanej strony. Aktualizuje się sama — nowa podstrona pojawi się bez edycji.', keywords: ['podstrony', 'spis', 'menu', 'linki', 'nawigacja', 'dzieci'], create: () => ({ source: 'current', page: null, manual: false, picked: [], sort: 'drzewo', depth: 1, layout: 'lista' }) },
        materials: { title: 'Materiały edukacyjne', icon: 'book-open', cat: 'widgets', desc: 'Karty materiałów (nagrania, PDF, scenariusze) — wszystkie albo z wybranej grupy i typu. Aktualizuje się sama.', keywords: ['materiały', 'karty pracy', 'pdf', 'nagrania', 'edukacja', 'webinar'], create: () => ({ group: null, type: null, limit: 6 }) },
        bannerzone: { as: 'shortcode', title: 'Zestaw banerów', icon: 'layer-group', cat: 'design', desc: 'Banery ze strefy modułu Banery — kolejność, harmonogram i statystyki ustawiasz w panelu „Bannery”.', keywords: ['baner', 'banery', 'strefa', 'zestaw', 'na skróty', 'reklama'], hidden: !(CI.bannerZones || []).length, create: () => ({ code: firstCode(CI.bannerZones, (v) => '[banery:' + v + ']') }) },
        modbanner: { as: 'shortcode', title: 'Baner z modułu', icon: 'rectangle-ad', cat: 'design', desc: 'Jeden baner z modułu Banery — z harmonogramem wyświetlania i licznikiem kliknięć.', keywords: ['baner', 'banner', 'moduł', 'statystyki'], hidden: !(CI.banners || []).length, create: () => ({ code: firstCode(CI.banners, (v) => '[baner:' + v + ']') }) },
        newslist: { title: 'Lista aktualności', icon: 'newspaper', cat: 'widgets', desc: 'Linki do najnowszych aktualności (wszystkich lub z kategorii). Aktualizuje się sama.', keywords: ['aktualności', 'wpisy', 'newsy', 'blog', 'linki'], create: () => ({ category: null, limit: 5, sort: 'najnowsze', layout: 'lista' }) },
        faqmodule: { title: 'FAQ z modułu', icon: 'circle-question', cat: 'widgets', desc: 'Pytania z modułu FAQ (wszystkie albo z wybranych kategorii): nagłówek po lewej, rozwijane pytania po prawej. Aktualizuje się sama.', keywords: ['faq', 'pytania', 'odpowiedzi', 'moduł', 'akordeon'], create: () => ({ categories: [], title: '', intro: '', limit: null, level: 2 }) },
        form: { as: 'shortcode', hidden: true, title: 'Formularz', icon: 'rectangle-list', cat: 'modules', desc: 'Formularz z modułu Formularze.', keywords: ['formularz', 'zapisy', 'zgłoszenie'], create: () => ({ code: firstCode(CI.forms, (v) => '[formularz:' + v + ']') }) },
        tileset: { as: 'shortcode', hidden: true, title: 'Zestaw kafelków', icon: 'table-cells-large', cat: 'modules', desc: 'Kafelki z kreatora — wybierz istniejący zestaw albo utwórz nowy.', keywords: ['kafelki', 'kafle', 'zestaw'], create: () => ({ code: firstCode(CI.tileSets, (v) => '[kafelki-zestaw:' + v + ']') }) },
        contentblock: { as: 'shortcode', title: 'Blok z kreatora', icon: 'cubes', cat: 'modules', hidden: true, desc: 'Przyciski CTA, akordeon, ramka informacyjna albo cennik z kreatora bloków.', keywords: ['cta', 'akordeon', 'ramka', 'cennik', 'blok'], create: () => ({ code: firstCode(CI.contentBlocks, (v) => '[blok:' + v + ']') }) },
        // Moduły z klasycznego edytora: w wyborze zastąpione blokami strukturalnymi (App\Support\Blocks\Types: infobox, ctabuttons,
        // accordionbox, pricelist, tilesinline, tilesetpick, formembed, gdprlist, recruitmentlist, tenderlist); poniższe
        // zostają ukryte, żeby dało się edytować bloki zapisane wcześniej.
        // Moduły z kreatora jako zwykłe bloki (zamiast jednego „Blok z kreatora”): wstawienie od razu otwiera kreator
        // nowego elementu, zapis wpisuje shortcode; istniejący wybiera się z listy w bloku.
        newtileset: { as: 'shortcode', hidden: true, title: 'Nowy zestaw kafelków', icon: 'table-cells-large', cat: 'modules', desc: 'Tworzy nowy zestaw kafelków w kreatorze i wstawia go tutaj.', keywords: ['kafelki', 'kafle', 'zestaw', 'nowy'], create: () => ({ code: '', builder: 'tileset' }) },
        newcallout: { as: 'shortcode', hidden: true, title: 'Ramka informacyjna', icon: 'circle-info', cat: 'design', desc: 'Wyróżniona informacja z ikoną i tytułem — kolor, ikonę i wygląd ustawiasz w kreatorze.', keywords: ['ramka', 'informacja', 'ważne', 'uwaga', 'notatka', 'ostrzeżenie', 'box'], create: () => ({ code: '', builder: 'callout' }) },
        newcta: { as: 'shortcode', hidden: true, title: 'Przyciski CTA', icon: 'hand-pointer', cat: 'modules', desc: 'Kolorowe przyciski z ikonami z kreatora bloków.', keywords: ['cta', 'przyciski', 'wezwanie'], create: () => ({ code: '', builder: 'cta' }) },
        newaccordion: { as: 'shortcode', hidden: true, title: 'Akordeon', icon: 'bars-staggered', cat: 'modules', desc: 'Sekcje rozwijane z kreatora bloków (np. FAQ).', keywords: ['akordeon', 'faq', 'pytania'], create: () => ({ code: '', builder: 'accordion' }) },
        newpricing: { as: 'shortcode', hidden: true, title: 'Cennik', icon: 'tags', cat: 'modules', desc: 'Cennik z kreatora bloków.', keywords: ['cennik', 'ceny', 'pakiety'], create: () => ({ code: '', builder: 'pricing' }) },
        tilesgrid: { as: 'shortcode', title: 'Siatka kafelków', icon: 'border-all', cat: 'modules', desc: 'Kafelki ze strony typu „Siatka kafelków”.', keywords: ['kafelki', 'siatka'], hidden: !(CI.tilesGrids || []).length, create: () => ({ code: firstCode(CI.tilesGrids, (v) => '[kafelki:' + v + ']') }) },
        band: { as: 'shortcode', title: 'Pasek FEER', icon: 'grip-lines', cat: 'modules', desc: 'Pasek z modułu „FEER Paski” (tytuł, tekst, przyciski).', keywords: ['pasek', 'baner', 'band'], hidden: !(CI.bands || []).length, create: () => ({ code: firstCode(CI.bands, (v) => '[pasek:' + v + ']') }) },
        gdpr: { as: 'shortcode', hidden: true, title: 'Klauzule RODO', icon: 'user-shield', cat: 'modules', desc: 'Lista klauzul informacyjnych RODO z SZO.', keywords: ['rodo', 'klauzule', 'gdpr'], create: () => ({ code: '[klauzule-rodo]' }) },
        recruitments: { as: 'shortcode', hidden: true, title: 'Lista naborów', icon: 'user-plus', cat: 'modules', desc: 'Nabory do projektów z filtrem aktualne / zakończone.', keywords: ['nabory', 'rekrutacja'], create: () => ({ code: '[nabory]' }) },
        tenders: { as: 'shortcode', hidden: true, title: 'Zapytania ofertowe', icon: 'file-signature', cat: 'modules', desc: 'Lista zapytań ofertowych z filtrem.', keywords: ['zapytania', 'oferty', 'przetargi'], create: () => ({ code: '[zapytania-ofertowe]' }) },
        html: { title: 'Własny HTML', icon: 'file-code', cat: 'widgets', desc: 'Kod HTML (np. treść z klasycznego edytora).', keywords: ['kod', 'klasyczny', 'classic'], create: () => ({ html: '' }) },
    };

    (MB.items || []).forEach((it) => {
        BLOCKS['mod_' + it.key] = { as: 'shortcode', title: it.title, icon: it.icon || 'puzzle-piece', cat: it.cat, desc: it.desc || '', keywords: it.keywords || [], create: () => ({ code: it.code }) };
    });

    // Bloki strukturalne (App\Support\Blocks\BlockTypeRegistry): definicja, schemat pól i wartości startowe z serwera.
    // Formularz w panelu bocznym powstaje ze schematu (structuredForm), podgląd na płótnie renderuje widok Blade typu.
    const STRUCTURED = config.structured || {};
    for (const [key, d] of Object.entries(STRUCTURED)) {
        BLOCKS[key] = { title: d.title, icon: d.icon, cat: d.cat, desc: d.desc, keywords: d.keywords || [], structured: d, create: () => JSON.parse(JSON.stringify(d.defaults || {})) };
    }

    function block(type, attrs = {}, inner) {
        let def = BLOCKS[type];
        // Skróty modułów („Formularz”, „Zestaw kafelków”…) to bloki „Shortcode” z gotowym kodem.
        if (def.as) { attrs = { ...def.create(), ...attrs }; type = def.as; def = BLOCKS[type]; }
        const b = { id: uid(), type, attrs: { ...def.create(), ...attrs } };
        if (def.container) b.inner = inner ?? def.inner();
        return b;
    }

    // Wypunktowania pisane ręcznie („- a”, „– b”, „• c”, „* d” — w osobnych akapitach albo w liniach jednego akapitu
    // rozdzielonych <br>) zamieniamy na prawdziwe listy: czytnik ekranu ogłasza wtedy listę i liczbę punktów.
    const DASH_ITEM = /^\s*[-–—•*]\s+(?=\S)/;
    let dashConverted = 0;
    function dashLines(html) {
        const lines = String(html || '').split(/<br\s*\/?>/i).filter((l) => textOf(l));
        return lines.length && lines.every((l) => DASH_ITEM.test(textOf(l))) ? lines.map((l) => l.trim().replace(/^((?:<(?:strong|b|em|i|span)[^>]*>)*)(?:\s|&nbsp;)*[-–—•*](?:&nbsp;|\s)*/i, '$1')) : null;
    }
    // Pojedyncza linia „– …” to zwykle dialog, nie wypunktowanie — zamieniamy dopiero od dwóch punktów
    // (dwie linie w akapicie albo co najmniej dwa akapity „- …” pod rzędem).
    function dashLists(list) {
        const out = [];
        // Akapity zaczynające się od półpauzy/pauzy (dialogi) łączymy w listę tylko, gdy mają kilka linii.
        const found = list.map((b) => {
            const items = b.type === 'paragraph' ? dashLines(b.attrs.text) : null;
            return items && items.length === 1 && /^\s*[–—]/.test(textOf(b.attrs.text)) ? null : items;
        });
        list.forEach((b, i) => {
            if (b.inner) b.inner = dashLists(b.inner);
            const items = found[i];
            if (!items || (items.length < 2 && !found[i - 1] && !found[i + 1])) { out.push(b); return; }
            const last = out[out.length - 1];
            // Kolejne akapity „- …” trafiają do jednej listy.
            if (last && last.type === 'list' && !last.attrs.ordered && last._dash) last.attrs.items.push(...items);
            else out.push(Object.defineProperty({ id: b.id || uid(), type: 'list', attrs: { ...BLOCKS.list.create(), items } }, '_dash', { value: true, enumerable: false }));
            dashConverted++;
        });
        return out;
    }

    // Bloki z serwera: dokładamy id i brakujące atrybuty.
    function hydrate(list) {
        return (list || []).filter((b) => BLOCKS[b?.type] && !BLOCKS[b.type].as).map((b) => {
            const def = BLOCKS[b.type];
            const out = { id: uid(), type: b.type, attrs: { ...def.create(), ...(b.attrs || {}) } };
            if (def.container) out.inner = hydrate(b.inner);
            // Blok ukryty w karcie strony („Treść strony” w Strony Nawigator) — flaga zostaje przy zapisie z edytora.
            if (b.hidden) out.hidden = true;
            // Harmonogram bloku (panel „Blok” → „Widoczność”): „Pokaż od” / „Ukryj od”, czas polski.
            if (b.from) out.from = b.from;
            if (b.until) out.until = b.until;
            return out;
        });
    }

    const withNewIds = (b) => ({ ...clone(b), id: uid(), inner: b.inner ? b.inner.map(withNewIds) : undefined });

    // ── Jeden poziom zagnieżdżenia ─────────────────────────────────────────
    // W kontenerze (kolumna, zakładka, rozwijana sekcja, ramka) są tylko zwykłe bloki — prosta struktura to przewidywalna
    // kolejność tabulacji i nagłówków dla czytników ekranu (tak samo normalizuje serwer: BlockRenderer::unwrap).
    const PART_OF = { column: 'columns', tab: 'tabs' };
    const isWrapper = (type) => !!BLOCKS[type]?.container && !PART_OF[type];
    function unwrapBlock(b) {
        const out = [];
        if (b.type === 'columns' || b.type === 'tabs') b.inner.forEach((p) => out.push(...(PART_OF[p.type] ? unwrapBlock(p) : [p])));
        else {
            const title = ((b.type === 'details' ? b.attrs.summary : b.type === 'tab' ? b.attrs.label : '') || '').trim();
            if (title) out.push(block('paragraph', { text: '<strong>' + escapeHtml(title) + '</strong>' }));
            out.push(...(b.inner || []));
        }
        // Ukrycie i harmonogram opakowania przechodzą na treść.
        ['hidden', 'from', 'until'].forEach((k) => { if (b[k]) out.forEach((x) => { if (!x[k]) x[k] = b[k]; }); });
        return out.flatMap((x) => (isWrapper(x.type) ? unwrapBlock(x) : [x]));
    }
    // Dopasowanie wstawianych bloków do miejsca: w „Kolumnach” / „Zakładkach” tylko ich części, w kontenerze bez kontenerów.
    function fitToParent(blocks, parent) {
        const plain = (x) => (isWrapper(x.type) ? unwrapBlock(x) : [x]);
        if (parent?.type === 'columns') return blocks.map((x) => (x.type === 'column' ? x : block('column', {}, plain(x))));
        if (parent?.type === 'tabs') return blocks.map((x) => (x.type === 'tab' ? x : block('tab', { label: 'Nowa zakładka' }, plain(x))));
        if (parent && blocks.some((x) => isWrapper(x.type))) {
            setTimeout(() => announce('W sekcji nie zagnieździsz kolejnej sekcji — wstawiono samą jej treść.'), 400);
            const out = blocks.flatMap(plain);
            return out.length ? out : [block('paragraph')];
        }
        return blocks;
    }
    // Czy blok można postawić obok bloku z rodzicem dstParent (przeciąganie, przenoszenie).
    function canPlace(src, dstParent) {
        const parentKind = dstParent?.type === 'columns' || dstParent?.type === 'tabs' ? dstParent.type : null;
        if ((PART_OF[src.type] || null) !== parentKind) return false;
        return !(isWrapper(src.type) && dstParent);
    }
    // Czy miejsce wstawiania leży w kontenerze (wtedy bez kolejnych kontenerów).
    // ── Uprawnienia grupy (Użytkownicy → Grupy) ────────────────────────────
    // Dozwolone typy bloków (null = wszystkie): reszty nie ma we wstawianiu, a istniejący taki blok jest tylko do
    // przesunięcia albo usunięcia (serwer i tak nie przyjmie nowego). Pola zablokowane chowamy w panelu.
    const ALLOWED = Array.isArray(config.permissions?.blocks) ? config.permissions.blocks : null;
    const LOCKED = new Set(config.permissions?.locked || []);
    // Typy bloków wyłączone razem z modułem (Ustawienia → Moduły): typ => nazwa modułu. Są też poza ALLOWED.
    const MODULE_OFF = config.permissions?.modulesOff || {};
    const moduleOffText = (type) => `Moduł „${MODULE_OFF[type]}” jest wyłączony w Ustawienia → Moduły, więc ten blok nie pokazuje się na stronie.`;
    const typeAllowed = (type) => { if (!ALLOWED) return true; const t = BLOCKS[type]?.as || type; return ALLOWED.includes(PART_OF[t] || t); };
    const allowedDeep = (b) => typeAllowed(b.type) && (b.inner || []).every(allowedDeep);
    // Bloki wklejone lub ze wzorca bez niedozwolonych: zwykły blok znika, kontener zostawia treść.
    const permitted = (list) => list.flatMap((b) => (typeAllowed(b.type) ? [b.inner ? { ...b, inner: permitted(b.inner) } : b] : (b.inner ? permitted(PART_OF[b.type] || b.type === 'columns' || b.type === 'tabs' ? b.inner.flatMap((p) => p.inner || []) : b.inner) : [])));
    if (ALLOWED) Object.keys(BLOCKS).forEach((t) => { if (!typeAllowed(t)) BLOCKS[t].hidden = true; });
    const lockedNote = (what) => h('p', { class: 'be-help' }, icon('lock'), ` ${what} — tego Twoja grupa nie zmienia.`);

    function targetInContainer(target) {
        if (!target) return false;
        if (target.parentId) return true;
        const r = find(target.afterId || target.beforeId);
        return !!r?.parent;
    }

    // ── Harmonogram bloku ──────────────────────────────────────────────────
    // Terminy w czasie polskim (jak pole datetime-local: 2026-12-01T08:00); serwer rozstrzyga je przy wyświetlaniu strony.
    const warsawNow = () => {
        const p = Object.fromEntries(new Intl.DateTimeFormat('en-GB', { timeZone: 'Europe/Warsaw', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date()).map((x) => [x.type, x.value]));
        return `${p.year}-${p.month}-${p.day}T${p.hour}:${p.minute}`;
    };
    function scheduleState(b) {
        if (!b.from && !b.until) return null;
        const now = warsawNow();
        if (b.from && now < b.from) return 'scheduled';
        if (b.until && now >= b.until) return 'expired';
        return 'active';
    }
    const fmtWhen = (v) => { const [d, t] = String(v).split('T'); const [y, m, dd] = d.split('-'); return `${Number(dd)}.${m}.${y} ${t}`; };

    const PATTERNS = [
        { cat: 'sekcje', title: 'Wezwanie do działania', desc: 'Nagłówek, krótki tekst i przycisk na jasnym tle.', build: () => [block('cta', { title: 'Dołącz do nas', text: 'Napisz w jednym, dwóch zdaniach, co zyska osoba, która kliknie przycisk.', label: 'Zgłoś się' })] },
        { cat: 'sekcje', title: 'Tekst i zdjęcie obok siebie', desc: 'Dwie kolumny: treść i obraz.', build: () => [block('columns', {}, [block('column', {}, [block('heading', { text: 'Tytuł sekcji', level: 3 }), block('paragraph', { text: 'Treść sekcji…' })]), block('column', {}, [block('image')])])] },
        { cat: 'kontakt', title: 'Pytania i odpowiedzi', desc: 'Nagłówek i trzy rozwijane pytania.', build: () => [block('faq', { title: 'Najczęstsze pytania', items: [1, 2, 3].map((n) => ({ q: 'Pytanie ' + n, a: 'Odpowiedź…' })) })] },
        { cat: 'oferta', title: 'Zakładki: dla kogo, program, zapisy', desc: 'Trzy zakładki z treścią — np. opis szkolenia.', build: () => [block('tabs', {}, ['Dla kogo', 'Program', 'Zapisy'].map((label) => block('tab', { label }, [block('paragraph')])))] },
        { cat: 'materialy', title: 'Dokumenty do pobrania', desc: 'Nagłówek i lista plików.', build: () => [block('heading', { text: 'Dokumenty do pobrania' }), block('file'), block('file')] },
        { cat: 'kontakt', title: 'Kontakt w sprawie', desc: 'Nagłówek i osoba do kontaktu.', build: () => [block('heading', { text: 'Kontakt w sprawie', level: 3 }), block('paragraph', { text: 'Imię Nazwisko<br>tel. <a href="tel:+48000000000">000 000 000</a><br><a href="mailto:adres@feer.org.pl">adres@feer.org.pl</a>' })] },
    ];

    // Wzorce z serwera (App\Support\BlockPatterns): drzewa { type, attrs, inner } zamieniane na nowe bloki przy każdym wstawieniu.
    // Typ nieznany tej wersji edytora (np. nowszy serwer przed buildem JS) — pomijamy cały wzorzec.
    const PATTERN_CATS = (config.patterns || {}).categories || { sekcje: 'Sekcje i wezwania', oferta: 'Oferta i projekty', wydarzenia: 'Wydarzenia i dostępność', kontakt: 'Kontakt i zespół', materialy: 'Materiały i dokumenty', organizacja: 'Organizacja i współpraca', wstawki: 'Wstawki i treści serwisu' };
    const patternBlock = (spec) => block(spec.type, spec.attrs || {}, Array.isArray(spec.inner) ? spec.inner.map(patternBlock) : undefined);
    const knownSpec = (spec) => !!BLOCKS[spec?.type] && (!Array.isArray(spec.inner) || spec.inner.every(knownSpec));
    ((config.patterns || {}).items || []).filter((p) => (p.blocks || []).length && p.blocks.every(knownSpec)).forEach((p) =>
        PATTERNS.push({ cat: p.cat, title: p.title, desc: p.desc, build: () => p.blocks.map(patternBlock) }));

    // Banery i materiały (punkt „wzorce”): sekcja z banerem, lista banerów, materiały dla grupy.
    PATTERNS.push({ cat: 'kontakt', title: 'Media społecznościowe', desc: 'Baner sekcji i przyciski do profili.', build: () => [block('banner', { title: 'Nasze media społecznościowe' }), block('buttons', { items: [{ label: 'Facebook', url: '', variant: 'brand', newTab: true }, { label: 'LinkedIn', url: '', variant: 'brand', newTab: true }, { label: 'YouTube', url: '', variant: 'brand', newTab: true }] })] });
    PATTERNS.push({ cat: 'sekcje', title: 'Na skróty — banery', desc: (CI.bannerZones || []).length ? 'Nagłówek i zestaw banerów ze strefy modułu Banery.' : 'Nagłówek i trzy banery graficzne (1200 × 120 px).', build: () => [block('heading', { text: 'Na skróty' }), ...((CI.bannerZones || []).length ? [block('shortcode', { code: '[banery:' + CI.bannerZones[0].value + ']' })] : [block('imagebanner'), block('imagebanner'), block('imagebanner')])] });
    PATTERNS.push({ cat: 'materialy', title: 'Materiały dla grupy', desc: 'Baner sekcji i karty materiałów edukacyjnych.', build: () => [block('banner', { title: 'Materiały edukacyjne', size: 'small', tone: 'brand' }), block('materials')] });

    // Wstawki HTML z klasycznego edytora (BIP, sekcje akcentu) i ramki z wydarzeniem — jako bloki „Własny HTML”.
    PATTERNS.push({ cat: 'wydarzenia', title: 'Ramka partnera', desc: 'Pomarańczowa ramka z grafiką: nie jesteśmy organizatorem, pytania do organizatora.', build: () => [block('partnerevent')] });
    (CI.snippets || []).filter((sn) => sn.key !== 'partnerEvent').forEach((sn) => PATTERNS.push({ cat: 'wstawki', title: sn.title, desc: sn.desc + ' (jak w klasycznym edytorze)', build: () => [block('html', { html: sn.html })] }));
    (CI.schedules || []).forEach((sc) => PATTERNS.push({ cat: 'wstawki', title: 'Przycisk CTA do harmonogramu: ' + sc.title, desc: 'Przycisk prowadzący do strony harmonogramu.', build: () => [block('buttons', { items: [{ label: sc.title, url: sc.url, variant: 'brand', newTab: false }] })] }));
    (CI.events || []).forEach((ev) => PATTERNS.push({ cat: 'wydarzenia', title: 'Ramka z wydarzeniem: ' + ev.title, desc: 'Termin, miejsce i przycisk do wydarzenia.', build: () => [block('html', { html: ev.html })] }));

    // ── Stan ───────────────────────────────────────────────────────────────
    const S = {
        title: config.page.title || '',
        meta: config.page.meta_description || '',
        blocks: dashLists(hydrate(config.blocks)),
        dashConverted,
        selectedId: null,
        panel: null,            // 'inserter' | 'list' | 'a11y' | null
        sidebarOpen: window.innerWidth >= 1100,
        sidebarTab: 'page',     // 'page' | 'block'
        insertTarget: null,     // { parentId, index } albo null (= po zaznaczonym)
        past: [],
        future: [],
        // Ustawienia z panelu bocznego formularza (publikacja, miejsce w serwisie) — wysyłane tylko po zmianie.
        settings: config.settings ? JSON.parse(JSON.stringify(config.settings.values)) : null,
        settingsDirty: false,
        dirty: dashConverted > 0,
        rev: 0,                 // licznik zmian — zapis sprawdza, czy w jego trakcie ktoś jeszcze pisał
        saving: false,
        savedAt: null,
        error: null,
        warnings: new Map(),
        tableCell: null,
        buttonIndex: 0,
        slash: null,
        imported: !!config.imported,
        flattened: Number(config.flattened || 0),
    };

    // ── Drzewo ─────────────────────────────────────────────────────────────
    function find(id, list = S.blocks, parent = null) {
        for (let i = 0; i < list.length; i++) {
            const b = list[i];
            if (b.id === id) return { block: b, list, index: i, parent };
            if (b.inner) {
                const r = find(id, b.inner, b);
                if (r) return r;
            }
        }
        return null;
    }
    function walk(list, fn, depth = 0) {
        for (const b of list) { fn(b, depth); if (b.inner) walk(b.inner, fn, depth + 1); }
    }
    const isDescendant = (ancestorId, id) => { const a = find(ancestorId); let found = false; if (a?.block.inner) walk(a.block.inner, (b) => { if (b.id === id) found = true; }); return found; };

    // ── Historia (cofnij / ponów) ──────────────────────────────────────────
    const snapshot = () => JSON.stringify({ title: S.title, meta: S.meta, blocks: S.blocks });
    // Bloki do wysłania na serwer (bez lokalnych id).
    const serialize = (blocks) => JSON.parse(JSON.stringify(blocks, (key, v) => (key === 'id' ? undefined : v)));
    function pushHistory() {
        S.past.push(snapshot());
        if (S.past.length > 150) S.past.shift();
        S.future = [];
        lastTyping = 0;
        updateTopbar();
    }
    let lastTyping = 0;
    function typingHistory() {
        const now = Date.now();
        if (now - lastTyping > 1200) { S.past.push(snapshot()); S.future = []; if (S.past.length > 150) S.past.shift(); }
        lastTyping = now;
    }
    function restore(json) {
        const data = JSON.parse(json);
        // Przerysowanie płótna usuwa pole z kursorem — po cofnięciu/ponowieniu wracamy do zaznaczonego bloku (Ctrl+Z z klawiatury),
        // żeby dało się pisać dalej. Gdy zaznaczony blok zniknął (cofnięte wstawienie, podział akapitu, zmiana typu, wklejenie),
        // wracamy na jego pozycję w drzewie (blok sprzed wstawienia) — nigdy na początek strony.
        const hadFocus = canvas.contains(document.activeElement);
        const inNavigation = !!document.activeElement?.classList?.contains('be-block'); // tryb nawigacji: fokus na samym bloku
        const path = S.selectedId ? blockPath(S.blocks, S.selectedId) : null;
        const previous = S.blocks;
        S.title = data.title; S.meta = data.meta; S.blocks = data.blocks;
        if (S.selectedId && !find(S.selectedId)) S.selectedId = nearestBlockId(previous, S.blocks, path);
        markDirty();
        renderAll();
        if (!hadFocus) return;
        if (!S.selectedId) { canvas.querySelector('.be-root-appender-text')?.focus({ preventScroll: true }); return; }
        if (inNavigation) selectBlock(S.selectedId, { focusWrapper: true }); else focusBlock(S.selectedId, 'end');
    }
    function undo() { if (!S.past.length) return; S.future.push(snapshot()); restore(S.past.pop()); announce('Cofnięto zmianę'); }
    function redo() { if (!S.future.length) return; S.past.push(snapshot()); restore(S.future.pop()); announce('Przywrócono zmianę'); }

    // ── Pola typu strony (okno #be-type-fields z widoku, te same sekcje co w formularzu) ──
    const typeDlg = config.typeFields ? document.getElementById('be-type-fields') : null;
    const typeForm = typeDlg?.querySelector('form') || null;
    if (typeForm) {
        typeForm.addEventListener('input', () => markDirty());
        typeForm.addEventListener('change', () => markDirty());
        // Dodanie, usunięcie i przeniesienie wiersza repeatera też zmienia dane.
        typeForm.addEventListener('click', (e) => {
            if (e.target.closest('[data-repeater-add],[data-repeater-add-section],[data-repeater-remove],[data-repeater-move],[data-td-add],[data-td-remove],[data-schedule-add],[data-schedule-remove],[data-move],[data-about-bulk]')) setTimeout(markDirty);
        });
        typeDlg.addEventListener('close', () => sidebar.querySelector('[data-type-fields-open]')?.focus());
    }
    function openTypeFields() {
        typeDlg.showModal();
        typeDlg.dispatchEvent(new Event('be-open'));
        typeForm.querySelector('.be-type-fields-body input:not([type=hidden]), .be-type-fields-body select, .be-type-fields-body textarea')?.focus();
    }
    // Pola formularza jako obiekt jak w PHP (a[b][0][c]; przy powtórzonej nazwie wygrywa ostatnie pole).
    // Indeksy liczbowe zamieniamy na kolejne pozycje listy — kolejność jak na ekranie.
    function typeFieldsData() {
        window.tinymce?.triggerSave();
        const out = {};
        const slots = new WeakMap();
        for (const [name, value] of new FormData(typeForm)) {
            if (typeof value !== 'string') continue;
            const m = name.match(/^([^[\]]+)((?:\[[^\]]*\])*)$/);
            if (!m) continue;
            const keys = [m[1], ...[...m[2].matchAll(/\[([^\]]*)\]/g)].map((x) => x[1])];
            let node = out;
            keys.forEach((k, i) => {
                let key = k;
                if (Array.isArray(node)) {
                    if (!slots.has(node)) slots.set(node, new Map());
                    const map = slots.get(node);
                    if (k === '') key = node.length;
                    else { if (!map.has(k)) map.set(k, node.length); key = map.get(k); }
                }
                if (i === keys.length - 1) { node[key] = value; return; }
                if (node[key] === undefined || typeof node[key] !== 'object') node[key] = /^\d*$/.test(keys[i + 1]) ? [] : {};
                node = node[key];
            });
        }
        return out;
    }

    // ── Ustawienia aktualności: formularz klasyczny 1:1 w ramce (?osadzony=1, bez tytułu, treści,
    // opisu SEO i publikacji — te pola są w edytorze). Zapisywany po blokach, gdy coś w nim zmieniono.
    let newsDlg = null;
    let newsFrame = null;
    let newsSnap = null;     // stan pól po wczytaniu ramki; null = do zapisu (np. wrócił z błędami)
    let newsLoaded = null;   // obietnica kolejnego wczytania ramki (po wysłaniu formularza)
    const newsForm = () => newsFrame?.contentDocument?.getElementById('news-form') || null;
    function newsFormState(form) {
        newsFrame.contentWindow.tinymce?.triggerSave();
        return JSON.stringify([...new FormData(form)].map(([k, v]) => [k, typeof v === 'string' ? v : v.name + ':' + v.size]));
    }
    function openNewsSettings() {
        if (!newsDlg) {
            let onLoad = null;
            newsFrame = h('iframe', { src: config.urls.newsForm, title: 'Formularz ustawień aktualności', class: 'be-settings-frame' });
            newsFrame.addEventListener('load', () => {
                const form = newsForm();
                if (form) {
                    const errors = Number(newsFrame.contentDocument.querySelector('[data-embedded-errors]')?.dataset.embeddedErrors || 0);
                    newsSnap = errors ? null : newsFormState(form);
                    form.addEventListener('input', () => markDirty());
                    form.addEventListener('change', () => markDirty());
                    onLoad?.(errors);
                }
                onLoad = null;
            });
            newsLoaded = () => new Promise((resolve) => { onLoad = resolve; });
            newsDlg = h('dialog', { class: 'be-dialog be-dialog--frame', 'aria-labelledby': 'be-news-settings-title' },
                h('div', { class: 'be-dialog-head' },
                    h('h2', { id: 'be-news-settings-title' }, 'Ustawienia aktualności'),
                    h('button', { type: 'button', class: 'be-btn be-btn--icon', 'aria-label': 'Zamknij ustawienia aktualności', onClick: () => newsDlg.close() }, icon('xmark'))),
                h('p', { class: 'be-muted' }, 'Wszystkie pola formularza aktualności poza tytułem, treścią, opisem SEO i publikacją (te są w edytorze). Zmiany zapiszesz przyciskiem „Zapisz” edytora — razem z treścią.'),
                newsFrame,
                h('div', { class: 'be-dialog-actions' }, h('button', { type: 'button', class: 'be-btn be-btn--primary', onClick: () => newsDlg.close() }, 'Gotowe')));
            newsDlg.addEventListener('close', () => sidebar.querySelector('[data-news-settings-open]')?.focus());
            document.body.append(newsDlg);
        }
        newsDlg.showModal();
    }
    // Wysyła formularz ramki, jeśli coś w nim zmieniono; rzuca błąd, gdy wrócił z błędami walidacji.
    async function saveNewsSettings() {
        const form = newsForm();
        if (!form || (newsSnap !== null && newsFormState(form) === newsSnap)) return;
        const loaded = newsLoaded();
        form.requestSubmit();
        const errors = await loaded;
        if (errors) {
            if (!newsDlg.open) newsDlg.showModal();
            throw new Error('Ustawienia aktualności: popraw zaznaczone pola w oknie ustawień.');
        }
    }

    function markDirty() {
        S.dirty = true;
        S.rev++;
        S.error = null;
        scheduleDraft();
        scheduleWarnings();
        updateTopbar();
    }

    // Kopia robocza w przeglądarce — chroni przed utratą zmian przy zamknięciu karty.
    let draftTimer = null;
    function scheduleDraft() {
        clearTimeout(draftTimer);
        draftTimer = setTimeout(() => {
            try { localStorage.setItem(DRAFT_KEY, JSON.stringify({ at: Date.now(), data: snapshot() })); } catch (e) { /* brak dostępu do pamięci */ }
        }, 800);
    }
    function clearDraft() { clearTimeout(draftTimer); try { localStorage.removeItem(DRAFT_KEY); } catch (e) { /* j.w. */ } }
    function readDraft() {
        try {
            const d = JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null');
            return d && d.data && d.data !== snapshot() ? d : null;
        } catch (e) { return null; }
    }

    // ── Operacje strukturalne ──────────────────────────────────────────────
    function insertBlocks(blocks, target) {
        pushHistory();
        let list = S.blocks;
        let index = list.length;
        if (target?.parentId) {
            const p = find(target.parentId);
            if (p) { list = p.block.inner; index = target.index ?? list.length; }
        } else if (target?.afterId) {
            const r = find(target.afterId);
            if (r) { list = r.list; index = r.index + 1; }
        } else if (target?.beforeId) {
            const r = find(target.beforeId);
            if (r) { list = r.list; index = r.index; }
        } else if (target && 'index' in target) {
            index = target.index;
        }
        // Kolumny przyjmują wyłącznie bloki „Kolumna”, zakładki — „Zakładka”, a kontener nie przyjmuje kontenerów.
        const parent = list === S.blocks ? null : findParentOfList(list);
        blocks = fitToParent(blocks, parent);
        list.splice(index, 0, ...blocks);
        markDirty();
        renderCanvas();
        return blocks;
    }
    function findParentOfList(list) {
        let parent = null;
        walk(S.blocks, (b) => { if (b.inner === list) parent = b; });
        return parent;
    }
    function removeBlock(id, { focusPrev = true } = {}) {
        const r = find(id);
        if (!r) return;
        const prevId = focusPrev ? neighbourEditableBlockId(id, -1) : null;
        pushHistory();
        r.list.splice(r.index, 1);
        // Kolumny bez kolumn (zakładki bez zakładek) znikają; część nie zostaje sama.
        if ((r.parent?.type === 'columns' || r.parent?.type === 'tabs') && r.list.length === 0) {
            const pr = find(r.parent.id);
            pr?.list.splice(pr.index, 1);
        }
        S.selectedId = null;
        markDirty();
        renderAll();
        announce('Usunięto blok');
        if (prevId && find(prevId)) focusBlock(prevId, 'end');
        else {
            const next = r.list[Math.min(r.index, r.list.length - 1)];
            if (next) focusBlock(next.id, 'start');
        }
    }
    function moveBlock(id, dir) {
        const r = find(id);
        if (!r) return;
        const to = r.index + dir;
        if (to < 0 || to >= r.list.length) { announce(dir < 0 ? 'Blok jest już na początku' : 'Blok jest już na końcu'); return; }
        pushHistory();
        r.list.splice(r.index, 1);
        r.list.splice(to, 0, r.block);
        markDirty();
        renderCanvas();
        selectBlock(id, { focusWrapper: true });
        announce(`Przeniesiono blok ${dir < 0 ? 'w górę' : 'w dół'} — pozycja ${to + 1} z ${r.list.length}`);
    }
    function moveBlockTo(id, targetId, after) {
        if (id === targetId || isDescendant(id, targetId)) return;
        const src = find(id);
        const dst = find(targetId);
        if (!src || !dst) return;
        const dstParent = dst.parent;
        if (!canPlace(src.block, dstParent)) { announce('Tu nie można przenieść tego bloku — w sekcji nie zagnieździsz kolejnej sekcji.'); return; }
        pushHistory();
        src.list.splice(src.index, 1);
        const d = find(targetId);
        d.list.splice(d.index + (after ? 1 : 0), 0, src.block);
        if ((src.parent?.type === 'columns' || src.parent?.type === 'tabs') && src.list.length === 0) {
            const pr = find(src.parent.id);
            pr?.list.splice(pr.index, 1);
        }
        markDirty();
        renderCanvas();
        selectBlock(id);
        announce('Przeniesiono blok');
    }
    function duplicateBlock(id) {
        const r = find(id);
        if (!r) return;
        const copy = withNewIds(r.block);
        insertBlocks([copy], { afterId: id });
        selectBlock(copy.id, { focusWrapper: true });
        announce('Zduplikowano blok');
    }
    // Schowek bloków: Ctrl+C / X / V na zaznaczonym bloku (tryb nawigacji) albo z menu „Więcej opcji”.
    // Do schowka systemowego trafia JSON (można wkleić do innej strony) i zwykły tekst; pamięć edytora
    // służy jako zapas dla pozycji menu.
    const BLOCK_CLIP = 'application/x-feer-blocks';
    let blockClip = null;
    function blockPlainText(b) {
        const tmp = document.createElement('div');
        tmp.innerHTML = [b.attrs.text, b.attrs.summary, b.attrs.title, b.attrs.html, ...(b.attrs.items || []).map((i) => (typeof i === 'string' ? i : i?.label || ''))].filter((v) => typeof v === 'string').join('\n');
        return tmp.textContent.trim();
    }
    function copyBlock(id, clipboardData = null) {
        const r = find(id);
        if (!r) return false;
        if (PART_OF[r.block.type]) { announce(r.block.type === 'tab' ? 'Zakładki nie można skopiować osobno — skopiuj cały blok „Zakładki”' : 'Kolumny nie można skopiować — skopiuj cały blok „Kolumny”'); return false; }
        const json = JSON.stringify(serialize([r.block]));
        blockClip = json;
        if (clipboardData) {
            clipboardData.setData(BLOCK_CLIP, json);
            clipboardData.setData('text/plain', blockPlainText(r.block));
        } else {
            navigator.clipboard?.writeText(blockPlainText(r.block)).catch(() => {});
        }
        announce('Skopiowano blok: ' + BLOCKS[r.block.type].title);
        return true;
    }
    function cutBlock(id, clipboardData = null) {
        if (copyBlock(id, clipboardData)) removeBlock(id);
    }
    function pasteBlocks(json, afterId) {
        let list;
        try { list = permitted(hydrate(JSON.parse(json))); } catch (e) { list = []; }
        if (!list.length) return false;
        const r = find(afterId);
        insertBlocks(list, PART_OF[r?.block.type] ? { parentId: r.block.id } : (r ? { afterId } : null));
        selectBlock(list[list.length - 1].id, { focusWrapper: true });
        announce('Wklejono blok: ' + BLOCKS[list[0].type].title);
        return true;
    }

    function replaceBlock(id, blocks, focus = 'start') {
        const r = find(id);
        if (!r) return;
        pushHistory();
        blocks = fitToParent(blocks, r.parent);
        r.list.splice(r.index, 1, ...blocks);
        markDirty();
        renderCanvas();
        if (blocks[0]) focusBlock(blocks[blocks.length - 1].id, focus);
        return blocks;
    }
    function updateAttrs(b, patch, { rerender = true, typing = false } = {}) {
        typing ? typingHistory() : pushHistory();
        Object.assign(b.attrs, patch);
        markDirty();
        if (rerender) rerenderBlock(b.id);
    }

    // Przekształcenia między typami (pasek bloku → ikona typu).
    function transform(b, to) {
        const text = b.type === 'list' ? b.attrs.items.join('<br>') : (b.attrs.text || '');
        let out;
        if (to === 'callout') out = [block('callout', {}, [clone({ ...b, id: uid() })])];
        else if (b.type === 'list' && to === 'paragraph') out = b.attrs.items.filter((i) => textOf(i)).map((i) => block('paragraph', { text: i }));
        else if (to === 'list') out = [block('list', { items: text.split(/<br\s*\/?>/i).filter((t) => textOf(t)) })];
        else if (to === 'heading') out = [block('heading', { text, align: b.attrs.align || 'left' })];
        else out = [block(to, { text })];
        if (!out.length) out = [block('paragraph')];
        replaceBlock(b.id, out, 'end');
        announce('Zmieniono blok na: ' + BLOCKS[to].title);
    }

    // ── Konwersja HTML → bloki (treść z klasycznego edytora, wklejanie) ────
    function htmlToBlocks(html) {
        const doc = new DOMParser().parseFromString('<body>' + (html || '') + '</body>', 'text/html');
        return nodesToBlocks([...doc.body.childNodes]);
    }
    // Klasy, które mają style na stronie (arkusze wczytane w edytorze, m.in. app.css) — takich <div> nie rozpakowujemy.
    let styledClasses = null;
    function isStyledClass(name) {
        if (!styledClasses) {
            styledClasses = new Set();
            const collect = (rules) => {
                for (const r of rules || []) {
                    if (r.selectorText) for (const m of r.selectorText.matchAll(/\.([A-Za-z0-9_-]+)/g)) styledClasses.add(m[1]);
                    if (r.cssRules) collect(r.cssRules);
                }
            };
            for (const sheet of document.styleSheets) { try { collect(sheet.cssRules); } catch (e) { /* arkusz z innej domeny */ } }
        }
        return styledClasses.has(name);
    }
    function isWrapperDiv(n) {
        return !n.id && !n.getAttribute('style') && ![...n.classList].some(isStyledClass);
    }
    function nodesToBlocks(nodes) {
        const out = [];
        const SHORTCODE = /^\[[a-z0-9_-]+(?::[^\]\r\n]{1,200})?\]$/i;
        const alignOf = (el) => (el.className.match(/has-text-align-(center|right)/) || [])[1] || (['center', 'right'].includes(el.style?.textAlign) ? el.style.textAlign : 'left');
        for (const n of nodes) {
            if (n.nodeType === 3) {
                if (n.textContent.trim()) out.push(block('paragraph', { text: escapeHtml(n.textContent.trim()) }));
                continue;
            }
            if (n.nodeType !== 1) continue;
            const tag = n.tagName;
            const cls = n.classList;
            if (tag === 'P') {
                const t = n.textContent.replace(/ /g, ' ').trim();
                const imgs = n.querySelectorAll('img');
                const ctas = n.querySelectorAll('a.cta-button');
                if (!t && !imgs.length) continue;
                if (SHORTCODE.test(t) && n.children.length === 0) { out.push(listBlockFromCode(t) || block('shortcode', { code: t })); continue; }
                if (imgs.length === 1 && !t) { out.push(imageFrom(imgs[0], n.querySelector('a')?.getAttribute('href'))); continue; }
                if (ctas.length && ctas.length === n.querySelectorAll('a').length && t === [...ctas].map((a) => a.textContent.trim()).join(' ').trim()) {
                    out.push(block('buttons', { align: alignOf(n), items: [...ctas].map((a) => ({ label: a.textContent.trim(), url: a.getAttribute('href') || '', variant: a.classList.contains('cta-red') ? 'red' : (a.classList.contains('cta-green') ? 'green' : 'brand'), newTab: a.target === '_blank' })) }));
                    continue;
                }
                if (n.tagName === 'DIV' && n.hasAttribute('data-phone-reveal')) {
                    out.push(block('phone', { label: n.querySelector('.phone-reveal-label')?.textContent.trim() || '', number: n.querySelector('.phone-reveal-number')?.textContent.trim() || '', note: n.querySelector('.phone-reveal-note')?.textContent.trim() || '' }));
                    continue;
                }
                if (cls.contains('content-file') && n.querySelector('a')) {
                    const a = n.querySelector('a');
                    out.push(block('file', { url: a.getAttribute('href') || '', label: (a.firstChild?.textContent || a.textContent).trim(), description: n.querySelector('.content-file-desc')?.textContent.trim() || '' }));
                    continue;
                }
                out.push(block('paragraph', { text: cleanInline(n.innerHTML), align: alignOf(n), lead: cls.contains('is-lead') }));
            } else if (/^H[1-6]$/.test(tag)) {
                if (!n.textContent.trim()) continue;
                out.push(block('heading', { text: cleanInline(n.innerHTML), level: Math.max(2, Math.min(4, Number(tag[1]))), align: alignOf(n), anchor: n.id || '' }));
            } else if (tag === 'UL' || tag === 'OL') {
                const items = [...n.children].filter((li) => li.tagName === 'LI').map((li) => cleanInline(li.innerHTML)).filter((i) => textOf(i));
                if (items.length) out.push(block('list', { ordered: tag === 'OL', items }));
            } else if (tag === 'BLOCKQUOTE') {
                out.push(block('quote', { text: cleanInline(n.innerHTML), cite: cleanInline(n.querySelector('footer, cite')?.innerHTML || '') }));
            } else if (tag === 'FIGURE') {
                const img = n.querySelector('img');
                const iframe = n.querySelector('iframe');
                const bq = n.querySelector('blockquote');
                const cap = n.querySelector('figcaption');
                if (bq) out.push(block('quote', { text: cleanInline(bq.innerHTML), cite: cleanInline((cap?.innerHTML || '').replace(/^\s*[—–-]\s*/, '')) }));
                else if (iframe) out.push(block('embed', { url: iframe.getAttribute('src') || '', title: iframe.getAttribute('title') || '', caption: cleanInline(cap?.innerHTML || '') }));
                else if (img) {
                    const b = imageFrom(img, n.querySelector('a')?.getAttribute('href'));
                    b.attrs.caption = cleanInline(cap?.innerHTML || '');
                    const w = (n.className.match(/content-figure--(full|wide|medium|small)/) || [])[1];
                    if (w) b.attrs.width = w;
                    out.push(b);
                } else out.push(block('html', { html: n.outerHTML }));
            } else if (tag === 'IMG') {
                out.push(imageFrom(n));
            } else if (tag === 'HR') {
                out.push(block('separator'));
            } else if (tag === 'TABLE') {
                const trs = [...n.querySelectorAll('tr')];
                if (!trs.length) continue;
                const rows = trs.map((tr) => [...tr.children].map((c) => cleanInline(c.innerHTML)));
                const width = Math.max(...rows.map((r) => r.length));
                rows.forEach((r) => { while (r.length < width) r.push(''); });
                const headerRow = !!n.querySelector('thead') || [...trs[0].children].every((c) => c.tagName === 'TH');
                const headerColumn = trs.slice(1).length > 0 && trs.slice(1).every((tr) => tr.firstElementChild?.tagName === 'TH');
                out.push(block('table', { caption: n.querySelector('caption')?.textContent.trim() || '', headerRow, headerColumn, rows }));
            } else if (tag === 'DETAILS') {
                const summary = n.querySelector(':scope > summary');
                const body = [...n.childNodes].filter((c) => c !== summary);
                const inner = nodesToBlocks(body.flatMap((c) => (c.nodeType === 1 && c.classList.contains('content-details-body') ? [...c.childNodes] : [c])));
                out.push(block('details', { summary: summary?.textContent.trim() || '', open: n.open }, inner.length ? inner : [block('paragraph')]));
            } else if (tag === 'DIV' && cls.contains('content-columns')) {
                const cols = [...n.children].map((c) => block('column', {}, nodesToBlocks([...c.childNodes]).concat([]).filter(Boolean)));
                cols.forEach((c) => { if (!c.inner.length) c.inner.push(block('paragraph')); });
                const ratio = (n.className.match(/content-columns--(33-67|67-33)/) || [])[1] || 'equal';
                if (cols.length) out.push(block('columns', { ratio }, cols.slice(0, 4)));
            } else if (tag === 'DIV' && cls.contains('partner-event-box')) {
                const ps = n.querySelectorAll('p');
                out.push(block('partnerevent', { text: cleanInline((ps.length > 1 ? ps[ps.length - 1] : n).innerHTML) }));
            } else if (tag === 'DIV' && (cls.contains('content-box') || cls.contains('content-note') || cls.contains('content-important'))) {
                const variant = cls.contains('content-note') ? 'note' : (cls.contains('content-important') ? 'important' : 'box');
                const inner = nodesToBlocks([...n.childNodes]);
                out.push(block('callout', { variant }, inner.length ? inner : [block('paragraph')]));
            } else if (tag === 'DIV' && cls.contains('content-imagebanner') && n.querySelector('img')) {
                const img = n.querySelector('img');
                const link = n.querySelector('a');
                out.push(block('imagebanner', { url: img.getAttribute('src') || '', alt: img.getAttribute('alt') || '', href: link?.getAttribute('href') || '', newTab: link?.target === '_blank', width: Number(img.getAttribute('width')) || 0, height: Number(img.getAttribute('height')) || 0 }));
            } else if (tag === 'DIV' && cls.contains('content-banner')) {
                const img = n.querySelector('.content-banner-media img');
                const titleEl = n.querySelector('.content-banner-title');
                const alt = img?.getAttribute('alt') || '';
                out.push(block('banner', {
                    title: (titleEl?.textContent || '').replace(/\s+/g, ' ').trim(),
                    level: Math.max(2, Math.min(4, Number((titleEl?.tagName || 'H2')[1]) || 2)),
                    url: img?.getAttribute('src') || '', alt, decorative: !alt,
                    size: cls.contains('content-banner--small') ? 'small' : 'large',
                    tone: cls.contains('content-banner--brand') ? 'brand' : 'gray',
                    href: titleEl?.querySelector('a')?.getAttribute('href') || '',
                }));
            } else if (tag === 'DIV' && cls.contains('content-gallery')) {
                const images = [...n.querySelectorAll('img')].map((img) => ({ url: img.getAttribute('src') || '', alt: img.getAttribute('alt') || '', caption: img.closest('figure')?.querySelector('figcaption')?.textContent.trim() || '' }));
                const cols = Number((n.className.match(/content-gallery--cols-(\d)/) || [])[1] || 3);
                out.push(block('gallery', { images, columns: cols }));
            } else if (tag === 'DIV' && isWrapperDiv(n)) {
                // Opakowania bez wyglądu (np. wklejka z Teams/Worda: role, aria-*, tabindex, klasy bez stylów) — rozpakowujemy.
                out.push(...nodesToBlocks([...n.childNodes]));
            } else if (tag === 'IFRAME' && embedSrc(n.getAttribute('src') || '')) {
                out.push(block('embed', { url: n.getAttribute('src'), title: n.getAttribute('title') || '' }));
            } else if (['B', 'STRONG', 'EM', 'I', 'A', 'SPAN', 'CODE', 'BR'].includes(tag)) {
                const html = cleanInline(n.outerHTML);
                if (textOf(html)) out.push(block('paragraph', { text: html }));
            } else {
                out.push(block('html', { html: n.outerHTML }));
            }
        }
        // Sąsiadujące bloki HTML łączymy w jeden; akapity „- …” stają się listami.
        return dashLists(out).reduce((acc, b) => {
            const last = acc[acc.length - 1];
            if (last && last.type === 'html' && b.type === 'html') last.attrs.html += '\n' + b.attrs.html;
            else acc.push(b);
            return acc;
        }, []);
    }
    function imageFrom(img, href) {
        const alt = img.getAttribute('alt');
        return block('image', { url: img.getAttribute('src') || '', alt: alt || '', decorative: alt === '', href: href && safeUrl(href) ? href : '' });
    }

    // ── Kursor ─────────────────────────────────────────────────────────────
    function placeCaret(el, atStart) {
        el.focus({ preventScroll: false });
        const sel = window.getSelection();
        const r = document.createRange();
        r.selectNodeContents(el);
        r.collapse(!!atStart);
        sel.removeAllRanges();
        sel.addRange(r);
    }
    function caretEdge(el, start) {
        const sel = window.getSelection();
        if (!sel.rangeCount || !sel.isCollapsed) return false;
        const r = sel.getRangeAt(0);
        if (!el.contains(r.startContainer)) return false;
        const probe = document.createRange();
        probe.selectNodeContents(el);
        if (start) probe.setEnd(r.startContainer, r.startOffset);
        else probe.setStart(r.endContainer, r.endOffset);
        const frag = probe.cloneContents();
        return probe.toString().replace(/​/g, '').length === 0 && !frag.querySelector?.('img');
    }
    function setCaretAtTextOffset(el, offset) {
        el.focus();
        const tw = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
        let node; let left = offset;
        while ((node = tw.nextNode())) {
            if (left <= node.textContent.length) {
                const r = document.createRange();
                r.setStart(node, left);
                r.collapse(true);
                const sel = window.getSelection();
                sel.removeAllRanges();
                sel.addRange(r);
                return;
            }
            left -= node.textContent.length;
        }
        placeCaret(el, false);
    }
    const isEmptyEl = (el) => el.textContent.replace(/[​ ]/g, '').trim() === '' && !el.querySelector('img');
    function splitAtCaret(el) {
        const sel = window.getSelection();
        const r = sel.getRangeAt(0);
        if (!r.collapsed) r.deleteContents();
        const tail = document.createRange();
        tail.setStart(r.endContainer, r.endOffset);
        tail.setEnd(el, el.childNodes.length);
        const frag = tail.extractContents();
        const div = document.createElement('div');
        div.appendChild(frag);
        return [el.innerHTML.replace(/(<br\s*\/?>\s*)+$/i, ''), div.innerHTML.replace(/^(<br\s*\/?>\s*)+/i, '')];
    }
    function editablesIn(scope = canvas) { return [...scope.querySelectorAll('[data-be-editable]')]; }
    function neighbourEditableBlockId(id, dir) {
        const wrap = wrapperOf(id);
        if (!wrap) return null;
        const all = editablesIn();
        const own = editablesIn(wrap);
        const idx = dir < 0 ? all.indexOf(own[0]) - 1 : all.indexOf(own[own.length - 1]) + 1;
        const el = all[idx];
        return el ? el.closest('.be-block')?.dataset.id : null;
    }
    const wrapperOf = (id) => canvas.querySelector(`.be-block[data-id="${id}"]`);
    // Płótno renderuje się synchronicznie, więc fokus ustawiamy od razu
    // (requestAnimationFrame bywa wstrzymywany w nieaktywnej karcie).
    function focusBlock(id, where = 'end') {
        const wrap = wrapperOf(id);
        if (!wrap) return;
        const eds = editablesIn(wrap);
        const el = where === 'start' ? eds[0] : eds[eds.length - 1];
        if (el) { placeCaret(el, where === 'start'); selectBlock(id); } else selectBlock(id, { focusWrapper: true });
    }

    // Kafelki strony (pole „Kafelki na stronie”, nawigacja kafelkowa podstron) — tylko podgląd w miejscu,
    // w którym pokazuje je strona; edytuje się je w formularzu strony.
    // Podgląd elementu z modułu, którego nie edytuje się w tym miejscu: dymek „Element modułu — edytuj w …”
    // przy najechaniu. WCAG 1.4.13: dymek leży w obszarze podglądu (można go najechać), nie znika sam, Esc go chowa;
    // czytniki dostają ten sam tekst ukryty wizualnie (sam podgląd jest aria-hidden).
    function moduleTip(el, where) {
        const text = 'Element modułu — edytuj w ' + where + '.';
        el.classList.add('be-modtip');
        let bubble = el.querySelector(':scope > .be-modtip-bubble');
        if (!bubble) {
            bubble = h('span', { class: 'be-modtip-bubble', 'aria-hidden': 'true' });
            el.append(bubble, h('span', { class: 'be-sr-only be-modtip-sr' }));
            el.addEventListener('mouseleave', () => el.classList.remove('is-tip-dismissed'));
        }
        bubble.replaceChildren(icon('lock'), ' ' + text);
        el.querySelector(':scope > .be-modtip-sr').textContent = text;
        return el;
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') document.querySelectorAll('.be-modtip:hover').forEach((el) => el.classList.add('is-tip-dismissed'));
    });

    function pageTilesPreview(html, where) {
        if (!html) return null;
        return h('section', { class: 'be-page-tiles', 'aria-label': 'Kafelki strony ' + where + ' (podgląd)' },
            h('p', { class: 'be-page-tiles-note' }, icon('table-cells-large'), ' Kafelki strony ' + where + ' — podgląd. ',
                h('a', { href: config.urls.admin }, 'Zmień je w formularzu strony'), '.'),
            moduleTip(h('div', { class: 'be-page-tiles-frame' }, h('div', { inert: true, 'aria-hidden': 'true', class: 'be-page-tiles-body' }, sanitizePreview(html))), 'formularzu strony (pole „Kafelki na stronie”)'));
    }

    // ── Szkielet interfejsu ────────────────────────────────────────────────
    const live = h('div', { class: 'be-sr-only', role: 'status', 'aria-live': 'polite' });
    let liveTimer = null;
    function announce(msg) { live.textContent = ''; clearTimeout(liveTimer); liveTimer = setTimeout(() => { live.textContent = msg; }, 50); }

    const topbar = h('header', { class: 'be-topbar', role: 'banner' });
    const leftPanel = h('aside', { class: 'be-panel be-panel--left', hidden: true });
    const canvas = h('div', { class: 'be-canvas-inner prose max-w-none text-ink' });
    const titleEl = h('h1', { class: 'be-title', contenteditable: 'true', role: 'textbox', 'aria-label': L.title, 'data-placeholder': 'Dodaj tytuł', spellcheck: 'true' });
    const notices = h('div', { class: 'be-notices' });
    // Działanie: płótno w układzie strony działania — kategoria, tytuł z kreską, „Opis działania”
    // i obok podgląd menu bocznego (tylko podgląd; menu ustawia się w formularzu działania).
    const projLayout = config.layout && config.layout.kind === 'project' ? config.layout : null;
    const canvasPage = h('div', { class: 'be-canvas-page' + (projLayout ? ' be-canvas-page--project' : '') },
        notices,
        projLayout && projLayout.kicker ? h('p', { class: 'be-proj-kicker' }, projLayout.kicker) : null,
        titleEl,
        projLayout ? [h('span', { class: 'be-proj-bar', 'aria-hidden': 'true' }), h('h2', { class: 'be-proj-h2' }, projLayout.heading)] : null,
        pageTilesPreview(config.pageTiles?.before, 'nad treścią'),
        canvas,
        pageTilesPreview(config.pageTiles?.after, 'pod treścią'));
    const projNav = projLayout ? moduleTip(h('aside', { class: 'be-proj-nav', 'aria-label': 'Podgląd menu bocznego działania' },
        h('p', { class: 'be-proj-nav-title' }, projLayout.navTitle),
        h('span', { class: 'be-proj-bar', 'aria-hidden': 'true' }),
        h('ul', { class: 'be-proj-nav-list' }, (projLayout.nav || []).map((t, i) => h('li', { class: i === 0 ? 'is-current' : null }, t))),
        h('p', { class: 'be-proj-nav-note' }, 'Podgląd. Sekcje i podstrony ustawiasz w formularzu działania.')), 'formularzu działania') : null;
    const canvasWrap = h('main', { class: 'be-canvas', id: 'be-canvas', 'aria-label': L.contentLabel },
        projLayout ? h('div', { class: 'be-proj' }, canvasPage, projNav) : canvasPage);
    const sidebar = h('aside', { class: 'be-panel be-panel--right', 'aria-label': 'Ustawienia' });
    const toolbar = h('div', { class: 'be-toolbar', role: 'toolbar', 'aria-label': 'Narzędzia bloku' });
    const slashMenu = h('div', { class: 'be-slash', role: 'listbox', id: 'be-slash', 'aria-label': 'Wybierz blok', hidden: true });
    const dropLine = h('div', { class: 'be-drop-line', hidden: true, 'aria-hidden': 'true' });

    mount.append(
        h('a', { class: 'be-skip', href: '#be-canvas' }, 'Przejdź do treści'),
        topbar,
        h('div', { class: 'be-layout' }, leftPanel, canvasWrap, sidebar),
        slashMenu, dropLine, live,
    );

    titleEl.textContent = S.title;
    titleEl.addEventListener('input', () => {
        typingHistory();
        S.title = titleEl.textContent.replace(/\n/g, ' ');
        titleEl.classList.toggle('is-empty', !S.title.trim());
        const side = sidebar.querySelector('#be-page-title');
        if (side) side.value = S.title;
        markDirty();
    });
    titleEl.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            const first = S.blocks[0];
            if (first && ['paragraph', 'heading'].includes(first.type) && !textOf(first.attrs.text)) focusBlock(first.id, 'start');
            else { const p = block('paragraph'); insertBlocks([p], { index: 0 }); focusBlock(p.id, 'start'); }
        }
    });
    titleEl.addEventListener('paste', (e) => { e.preventDefault(); document.execCommand('insertText', false, e.clipboardData.getData('text/plain').replace(/\s+/g, ' ')); });
    titleEl.addEventListener('focus', () => { S.selectedId = null; S.sidebarTab = 'page'; applySelection(); renderSidebar(); });
    titleEl.classList.toggle('is-empty', !S.title.trim());

    // ── Górny pasek ────────────────────────────────────────────────────────
    function tbButton(label, iconName, onClick, extra = {}) {
        return h('button', { type: 'button', class: 'be-btn be-btn--icon', 'data-key': label, 'aria-label': label, title: label + (extra.shortcut ? ` (${extra.shortcut})` : ''), onClick, ...extra.attrs }, icon(iconName), extra.text ? h('span', { class: 'be-btn-text' }, extra.text) : null);
    }
    const mod = /Mac|iPhone|iPad/.test(navigator.platform) ? '⌘' : 'Ctrl';
    function updateTopbar() {
        const focusedKey = topbar.contains(document.activeElement) ? document.activeElement.dataset.key : null;
        const count = [...S.warnings.values()].reduce((n, w) => n + w.length, 0);
        // Nazwa przycisku jest też w aria-label: na wąskich ekranach tekst obok ikony jest ukryty, a przycisk nie może zostać bez nazwy.
        const a11yLabel = count ? `Dostępność: ${count} ${plural(count, 'uwaga', 'uwagi', 'uwag')}` : 'Dostępność: OK';
        const saveLabel = S.saving ? 'Zapisywanie…' : (S.dirty || !S.savedAt ? 'Zapisz' : 'Zapisano');
        const status = S.error ? h('span', { class: 'be-status be-status--error', role: 'alert' }, icon('triangle-exclamation'), ' ', S.error)
            : h('span', { class: 'be-status' }, S.dirty ? 'Niezapisane zmiany' : (S.savedAt ? 'Zapisano o ' + S.savedAt : ''));
        topbar.replaceChildren(
            h('div', { class: 'be-topbar-start' },
                h('a', { href: config.urls.view, class: 'be-btn be-btn--icon be-back', 'aria-label': L.back, title: L.back }, icon('arrow-left')),
                tbButton('Dodaj blok', 'plus', () => togglePanel('inserter'), { shortcut: '/', attrs: { 'aria-pressed': String(S.panel === 'inserter'), class: 'be-btn be-btn--icon be-btn--primary-soft' } }),
                tbButton('Cofnij', 'rotate-left', undo, { shortcut: mod + '+Z', attrs: { 'aria-disabled': String(!S.past.length) } }),
                tbButton('Ponów', 'rotate-right', redo, { shortcut: mod + '+Shift+Z', attrs: { 'aria-disabled': String(!S.future.length) } }),
                tbButton('Widok listy', 'bars-staggered', () => togglePanel('list'), { attrs: { 'aria-pressed': String(S.panel === 'list') } }),
                config.urls.history ? tbButton('Historia wersji', 'clock-rotate-left', openHistoryDialog) : null,
                config.urls.templates ? tbButton('Dodaj z szablonu / Zarządzaj szablonami', 'layer-group', openTemplatesDialog) : null,
                tbButton(config.urls.docx ? 'Importuj z pliku (DOCX, TXT)' : 'Importuj z pliku TXT', 'file-import', () => importInput.click(), { text: config.urls.docx ? 'Import z Worda' : 'Import TXT' }),
                h('button', { type: 'button', 'data-key': 'a11y', class: 'be-btn be-a11y-btn' + (count ? ' has-issues' : ''), 'aria-pressed': String(S.panel === 'a11y'), 'aria-label': a11yLabel, title: a11yLabel, onClick: () => togglePanel('a11y') },
                    icon('universal-access'), h('span', {}, a11yLabel), count ? h('span', { class: 'be-a11y-count', 'aria-hidden': 'true' }, String(count)) : null),
            ),
            h('div', { class: 'be-topbar-center' },
                h('span', { class: 'be-doc-title' }, S.title || 'Bez tytułu'),
                h('span', { class: 'be-doc-meta' }, config.page.type + ' · ' + (config.page.is_published ? L.published : 'szkic')),
            ),
            h('div', { class: 'be-topbar-end' },
                status,
                !config.page.is_published && config.urls.preview ? h('a', { href: config.urls.preview, target: '_blank', rel: 'noopener', class: 'be-btn be-btn--ghost', title: 'Podgląd ostatnio zapisanej wersji (link ważny 14 dni)' }, 'Podgląd wersji roboczej', h('span', { class: 'be-sr-only' }, ' (otwiera się w nowej karcie)'), ' ', icon('eye')) : null,
                h('a', { href: config.urls.view, target: '_blank', rel: 'noopener', class: 'be-btn be-btn--ghost' }, L.view, h('span', { class: 'be-sr-only' }, ' (otwiera się w nowej karcie)'), ' ', icon('arrow-up-right-from-square')),
                h('button', { type: 'button', 'data-key': 'save', class: 'be-btn be-btn--primary', onClick: save, 'aria-disabled': String(S.saving), title: `Zapisz (${mod}+S)` }, saveLabel),
                tbButton('Ustawienia', 'gear', () => { S.sidebarOpen = !S.sidebarOpen; renderSidebar(); updateTopbar(); }, { attrs: { 'aria-pressed': String(S.sidebarOpen), 'aria-controls': 'be-sidebar' } }),
                tbButton('Skróty klawiszowe', 'keyboard', openShortcuts),
            ),
        );
        if (focusedKey) topbar.querySelector(`[data-key="${focusedKey}"]`)?.focus();
    }
    // Import treści z pliku (jak „Import” klasycznego edytora): DOCX przez serwer (czysty HTML) albo TXT
    // (akapity rozdzielone pustą linią). Bloki trafiają w miejsce wstawiania.
    const importInput = h('input', { type: 'file', accept: (config.urls.docx ? '.docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document,' : '') + '.txt,text/plain', class: 'be-sr-only', tabindex: '-1', 'aria-hidden': 'true' });
    importInput.addEventListener('change', async () => {
        const file = importInput.files?.[0];
        importInput.value = '';
        if (!file) return;
        try {
            let blocks;
            let headingNote = '';
            if (/\.docx$/i.test(file.name)) {
                if (!config.urls.docx) throw new Error('Import DOCX nie jest dostępny w tej wersji.');
                announce('Importowanie pliku…');
                const fd = new FormData();
                fd.append('docx', file);
                const res = await apiFetch(config.urls.docx, { method: 'POST', body: fd, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' } });
                const json = await res.json().catch(() => ({}));
                if (!res.ok || json.error) throw new Error(json.error || json.message || 'Błąd serwera (' + res.status + ').');
                blocks = htmlToBlocks(json.html || '');
                const st = json.stats || {};
                if (st.images) headingNote += ` Obrazy dodane do biblioteki mediów: ${st.images} — sprawdź ich teksty alternatywne.`;
                if (st.images_skipped) headingNote += ` Pominięte obrazy: ${st.images_skipped} (format spoza WWW, np. EMF).`;
                const hd = json.headings || {};
                if (hd.changed || hd.removed) headingNote += ' Poprawiono strukturę nagłówków z Worda (' + [hd.changed ? `zmieniono poziom ${hd.changed} ${plural(hd.changed, 'nagłówka', 'nagłówków', 'nagłówków')}` : '', hd.removed ? `usunięto ${hd.removed} ${plural(hd.removed, 'pusty nagłówek', 'puste nagłówki', 'pustych nagłówków')}` : ''].filter(Boolean).join(', ') + ').';
            } else {
                const text = await file.text();
                blocks = text.replace(/\r\n?/g, '\n').split(/\n\s*\n/).map((p) => p.trim()).filter(Boolean)
                    .map((p) => block('paragraph', { text: escapeHtml(dashes(p)).replace(/\n/g, '<br>') }));
                blocks = dashLists(blocks);
            }
            if (!blocks.length) { announce('Plik nie zawiera treści do zaimportowania.'); return; }
            insertFromPanel(blocks);
            announce(`Zaimportowano ${blocks.length} ${plural(blocks.length, 'blok', 'bloki', 'bloków')} z pliku ${file.name}.${headingNote}`);
        } catch (e) {
            S.error = 'Nie udało się zaimportować pliku: ' + e.message;
            updateTopbar();
        }
    });
    mount.append(importInput);

    // Szablony treści — to samo co „Dodaj z szablonu / Zarządzaj szablonami” w formularzu (admin/szablony).
    // Szablon z edytora blokowego ma bloki (i HTML do klasycznego); szablon z formularza — HTML zamieniany na bloki.
    async function templatesRequest(path = '', opts = {}) {
        const res = await apiFetch(config.urls.templates.base + path, { ...opts, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest', ...(opts.body ? { 'Content-Type': 'application/json' } : {}) } });
        const json = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(Object.values(json.errors || {})[0]?.[0] || json.message || 'Błąd serwera (' + res.status + ').');
        return json;
    }
    function openTemplatesDialog() {
        const T = config.urls.templates;
        const n = ++dialogSeq;
        let tab = 'load';
        let templates = [];
        const trigger = document.activeElement;
        const msg = h('p', { class: 'be-help', role: 'status', 'aria-live': 'polite' });
        const error = h('p', { class: 'be-error', role: 'alert' });
        const body = h('div', {});
        const dlg = h('dialog', { class: 'be-dialog', 'aria-labelledby': `be-tpl-title-${n}` });
        const done = () => { dlg.close(); dlg.remove(); if (trigger?.isConnected) trigger.focus(); };
        const tabBtn = (key, label, iconName) => h('button', { type: 'button', role: 'tab', class: 'be-tab', id: `be-tpl-tab-${key}-${n}`, 'aria-selected': String(tab === key), 'aria-controls': `be-tpl-panel-${n}`, onClick: () => { tab = key; draw(); dlg.querySelector('[role=tab][aria-selected=true]')?.focus(); } }, icon(iconName), ' ' + label);
        const tabs = h('div', { class: 'be-tabs', role: 'tablist', 'aria-label': 'Zakładki szablonów' });
        const apply = async (t, mode) => {
            error.textContent = '';
            let data;
            try { data = await templatesRequest('/' + t.id + '/dane'); } catch (e) { error.textContent = 'Nie udało się załadować szablonu: ' + e.message; return; }
            const blocks = Array.isArray(data.blocks) ? hydrate(data.blocks) : htmlToBlocks(data.content || '');
            if (!blocks.length) { error.textContent = 'Szablon nie zawiera treści.'; return; }
            done();
            if (mode === 'replace') {
                pushHistory();
                S.blocks = blocks;
                if (data.meta_description && !S.meta) S.meta = String(data.meta_description);
                markDirty(); renderCanvas(); renderSidebar();
                focusBlock(blocks[0].id, 'start');
            } else insertFromPanel(blocks);
            announce(`Załadowano szablon „${t.name}” (${blocks.length} ${plural(blocks.length, 'blok', 'bloki', 'bloków')})`);
        };
        const draw = () => {
            tabs.replaceChildren(tabBtn('load', 'Dodaj z szablonu', 'file-import'), tabBtn('manage', 'Zarządzaj szablonami', 'list-check'));
            const list = (rowFor) => templates.length
                ? h('ul', { class: 'be-tpl-list' }, ...templates.map((t) => h('li', {}, h('span', { class: 'be-tpl-name' }, t.name), ...rowFor(t))))
                : h('p', { class: 'be-muted' }, tab === 'load' ? 'Brak szablonów tego typu. Zapisz bieżącą treść jako szablon w zakładce „Zarządzaj szablonami”.' : 'Brak zapisanych szablonów.');
            if (tab === 'load') {
                body.replaceChildren(
                    h('p', { class: 'be-help' }, '„Wstaw” dodaje bloki szablonu w miejscu kursora, „Zastąp” zamienia całą treść (można to cofnąć).'),
                    list((t) => [
                        h('button', { type: 'button', class: 'be-btn be-btn--secondary', 'aria-label': 'Wstaw szablon: ' + t.name, onClick: () => apply(t, 'insert') }, 'Wstaw'),
                        h('button', { type: 'button', class: 'be-btn be-btn--primary', 'aria-label': 'Zastąp treść szablonem: ' + t.name, onClick: () => apply(t, 'replace') }, 'Zastąp')]));
            } else {
                const name = h('input', { type: 'text', class: 'be-input', id: `be-tpl-name-${n}`, maxlength: '120', placeholder: 'np. Szkolenie FEER — standardowy' });
                const save = async () => {
                    error.textContent = '';
                    if (!name.value.trim()) { error.textContent = 'Podaj nazwę szablonu.'; name.focus(); return; }
                    try {
                        const json = await templatesRequest('', { method: 'POST', body: JSON.stringify({ type: T.type, name: name.value.trim(), data: { blocks: serialize(S.blocks), meta_description: S.meta } }) });
                        msg.textContent = json.status || 'Zapisano szablon.';
                        await load();
                    } catch (e) { error.textContent = 'Nie udało się zapisać szablonu: ' + e.message; }
                };
                name.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); save(); } });
                body.replaceChildren(
                    T.store ? h('section', { class: 'be-tpl-save' },
                        h('label', { for: name.id }, 'Zapisz bieżącą treść jako szablon'),
                        h('div', { class: 'be-row' }, name, h('button', { type: 'button', class: 'be-btn be-btn--primary', onClick: save }, icon('floppy-disk'), ' Zapisz'))) : h('p', { class: 'be-muted' }, 'Zapisywanie szablonów nie jest dostępne w tej wersji.'),
                    h('h3', {}, 'Zapisane szablony'),
                    list((t) => [h('button', { type: 'button', class: 'be-btn be-btn--ghost be-danger', 'aria-label': 'Usuń szablon: ' + t.name, onClick: async () => {
                        if (!window.confirm(`Usunąć szablon „${t.name}”?`)) return;
                        try { await templatesRequest('/' + t.id, { method: 'DELETE' }); msg.textContent = `Szablon „${t.name}” usunięty.`; await load(); } catch (e) { error.textContent = 'Nie udało się usunąć szablonu: ' + e.message; }
                    } }, icon('trash'), ' Usuń')]));
            }
        };
        const load = async () => {
            try { templates = await templatesRequest('?type=' + encodeURIComponent(T.type)); } catch (e) { error.textContent = 'Nie udało się wczytać szablonów: ' + e.message; templates = []; }
            draw();
        };
        dlg.append(
            h('div', { class: 'be-dialog-head' }, h('h2', { id: `be-tpl-title-${n}` }, 'Szablony treści'),
                h('button', { type: 'button', class: 'be-btn be-btn--icon', 'aria-label': 'Zamknij okno', onClick: done }, icon('xmark'))),
            tabs, h('div', { role: 'tabpanel', id: `be-tpl-panel-${n}`, class: 'be-mt' }, body), msg, error);
        dlg.addEventListener('cancel', (e) => { e.preventDefault(); done(); });
        document.body.append(dlg);
        dlg.showModal();
        draw();
        load();
    }

    // Historia wersji (jak w klasycznym edytorze): lista zapisanych wersji z podglądem; „Przywróć” wczytuje
    // wybraną wersję do edytora jako bloki — zapis tworzy z niej nową bieżącą wersję.
    async function openHistoryDialog() {
        const n = ++dialogSeq;
        const trigger = document.activeElement;
        const listEl = h('ul', { class: 'be-tpl-list', 'aria-label': 'Zapisane wersje' }, h('li', {}, 'Wczytywanie…'));
        const preview = h('div', { class: 'be-history-preview prose max-w-none', inert: true, 'aria-hidden': 'true' });
        const label = h('p', { class: 'be-help', role: 'status', 'aria-live': 'polite' }, 'Wybierz wersję, aby zobaczyć podgląd.');
        const error = h('p', { class: 'be-error', role: 'alert' });
        const restoreBtn = h('button', { type: 'button', class: 'be-btn be-btn--primary', disabled: true }, icon('rotate-left'), ' Przywróć tę wersję');
        const dlg = h('dialog', { class: 'be-dialog be-dialog--wide', 'aria-labelledby': `be-hist-title-${n}` });
        const done = () => { dlg.close(); dlg.remove(); if (trigger?.isConnected) trigger.focus(); };
        let current = null;
        restoreBtn.addEventListener('click', () => {
            if (!current) return;
            // Wersje z edytora blokowego mają drzewo bloków — przywracamy je wprost (starsze: z HTML).
            const blocks = Array.isArray(current.blocks) ? hydrate(current.blocks) : htmlToBlocks(current.content || '');
            done();
            pushHistory();
            S.blocks = blocks.length ? blocks : [block('paragraph')];
            markDirty(); renderCanvas();
            focusBlock(S.blocks[0].id, 'start');
            announce(`Wczytano wersję z ${current.label}. Zapisz, aby ją przywrócić (można też cofnąć).`);
        });
        dlg.append(
            h('div', { class: 'be-dialog-head' }, h('h2', { id: `be-hist-title-${n}` }, 'Historia wersji'),
                h('button', { type: 'button', class: 'be-btn be-btn--icon', 'aria-label': 'Zamknij okno', onClick: done }, icon('xmark'))),
            h('div', { class: 'be-history' }, listEl, h('div', {}, label, preview)),
            error,
            h('div', { class: 'be-dialog-actions' }, h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: done }, 'Zamknij'), restoreBtn));
        dlg.addEventListener('cancel', (e) => { e.preventDefault(); done(); });
        document.body.append(dlg);
        dlg.showModal();
        let versions = [];
        try {
            const res = await apiFetch(config.urls.history, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            versions = await res.json();
        } catch (e) { error.textContent = 'Nie udało się wczytać historii: ' + e.message; }
        listEl.replaceChildren(...(versions.length ? versions.map((r) => h('li', {}, h('button', {
            type: 'button', class: 'be-btn be-btn--ghost be-history-item', 'aria-pressed': 'false',
            onClick: (e) => {
                current = r;
                listEl.querySelectorAll('[aria-pressed]').forEach((b) => b.setAttribute('aria-pressed', 'false'));
                e.currentTarget.setAttribute('aria-pressed', 'true');
                preview.replaceChildren(sanitizePreview(r.content));
                label.textContent = `Wersja z ${r.label} (${r.ago}), autor: ${r.user}, ${r.word_count} ${plural(r.word_count, 'słowo', 'słowa', 'słów')}.`;
                restoreBtn.disabled = false;
            },
        }, h('strong', {}, r.label), h('span', { class: 'be-list-sub' }, r.user + ' · ' + r.ago)))) : [h('li', {}, 'Brak zapisanych wersji.')]));
        listEl.querySelector('button')?.focus();
    }

    function plural(n, one, few, many) {
        if (n === 1) return one;
        const d = n % 10; const t = n % 100;
        return d >= 2 && d <= 4 && (t < 12 || t > 14) ? few : many;
    }

    // ── Lewy panel: wstawianie, widok listy, dostępność ────────────────────
    // Kontrolka, która otworzyła lewy panel — na nią wraca fokus po zamknięciu (Esc, „Zamknij panel”), jak w oknach dialogowych.
    // Górny pasek jest przebudowywany (updateTopbar), więc zapamiętujemy też klucz jego przycisku. `fromTopbar`: panel otwarty
    // z paska (bez celu wstawiania); otwarty z treści (plus pod blokiem, „Dodaj blok” w kontenerze, menu bloku) wraca do bloku.
    let panelOpener = null;
    function togglePanel(name, target = null) {
        const opener = document.activeElement;
        const wasOpen = !!S.panel;
        S.panel = S.panel === name && !target ? null : name;
        S.insertTarget = target;
        if (!S.panel) panelOpener = null;
        else if (!wasOpen || !leftPanel.contains(opener)) {
            const usable = opener && opener !== document.body && opener !== document.documentElement;
            panelOpener = { el: usable ? opener : null, key: usable && opener.closest?.('.be-topbar') ? opener.dataset.key || null : null, fromTopbar: !target };
        }
        renderPanel();
        updateTopbar();
        if (S.panel === 'inserter') leftPanel.querySelector('input')?.focus();
        else if (S.panel) leftPanel.querySelector('button, a')?.focus();
    }
    // Przyciski górnego paska otwierające lewy panel — ostatnia deska ratunku dla fokusu po zamknięciu panelu.
    const PANEL_BUTTONS = { inserter: 'Dodaj blok', list: 'Widok listy', a11y: 'a11y' };
    function closePanel({ restoreFocus = true } = {}) {
        const name = S.panel;
        const opener = panelOpener;
        const hadFocus = leftPanel.contains(document.activeElement);
        S.panel = null; S.insertTarget = null; panelOpener = null;
        renderPanel(); updateTopbar();
        if (!restoreFocus || !hadFocus || !name) return;
        // Pole z fokusem znika razem z panelem — bez tego fokus ląduje na początku dokumentu. Wracamy na kontrolkę, która panel
        // otworzyła; gdy jej już nie ma — na przycisk paska o tym samym kluczu (panel z paska) albo na zaznaczony blok (panel z treści).
        const topbarButton = (key) => key && [...topbar.querySelectorAll('[data-key]')].find((btn) => btn.dataset.key === key);
        const target = (opener?.el?.isConnected && opener.el)
            || (opener?.fromTopbar !== false && (topbarButton(opener?.key) || topbarButton(PANEL_BUTTONS[name])))
            || (S.selectedId && wrapperOf(S.selectedId))
            || topbarButton(PANEL_BUTTONS[name]);
        target?.focus();
    }
    leftPanel.addEventListener('keydown', (e) => { if (e.key === 'Escape' && S.panel) { e.preventDefault(); closePanel(); } });

    function renderPanel() {
        leftPanel.hidden = !S.panel;
        if (!S.panel) { leftPanel.replaceChildren(); return; }
        const close = h('button', { type: 'button', class: 'be-btn be-btn--icon', 'aria-label': 'Zamknij panel', onClick: () => closePanel() }, icon('xmark'));
        if (S.panel === 'inserter') renderInserter(close);
        if (S.panel === 'list') renderListView(close);
        if (S.panel === 'a11y') renderA11yPanel(close);
    }

    function insertionTarget() {
        if (S.insertTarget) return S.insertTarget;
        if (S.selectedId) {
            const r = find(S.selectedId);
            if (PART_OF[r?.block.type]) return { parentId: r.block.id };
            if (r) return { afterId: r.block.id };
        }
        return null;
    }
    function insertFromPanel(blocks) {
        const target = insertionTarget();
        // Pusty akapit na pozycji wstawiania zamieniamy (jak w Gutenbergu).
        const sel = S.selectedId && !S.insertTarget ? find(S.selectedId) : null;
        if (sel && sel.block.type === 'paragraph' && !textOf(sel.block.attrs.text)) blocks = replaceBlock(sel.block.id, blocks) || blocks;
        else blocks = insertBlocks(blocks, target);
        closePanel({ restoreFocus: false }); // fokus ustawiamy zaraz na wstawionym bloku
        const first = blocks.find((x) => find(x.id)) || null;
        if (first) {
            const def = BLOCKS[first.type];
            def.rich || def.container ? focusBlock(first.id, 'start') : selectBlock(first.id, { focusWrapper: true });
        }
        if (first) announce('Wstawiono: ' + (blocks.length > 1 ? 'wzorzec' : BLOCKS[first.type].title));
    }

    let inserterTab = 'blocks';
    function renderInserter(close) {
        const searchLabel = inserterTab === 'patterns' ? 'Szukaj wzorca' : 'Szukaj bloku';
        const search = h('input', { type: 'search', class: 'be-input', placeholder: searchLabel, 'aria-label': searchLabel });
        const results = h('div', { class: 'be-inserter-results' });
        const tabs = h('div', { class: 'be-tabs', role: 'tablist' },
            ...[['blocks', 'Bloki'], ['patterns', 'Wzorce']].map(([key, label]) => h('button', {
                type: 'button', role: 'tab', class: 'be-tab', 'aria-selected': String(inserterTab === key),
                onClick: () => { inserterTab = key; renderPanel(); leftPanel.querySelector('[role=tab][aria-selected=true]')?.focus(); },
            }, label)));
        // W kontenerze (kolumna, zakładka, sekcja) bez kolejnych kontenerów — jeden poziom zagnieżdżenia.
        const inContainer = targetInContainer(insertionTarget());
        const nestNote = inContainer ? h('p', { class: 'be-help' }, 'Wstawiasz do sekcji — kolumny, zakładki i rozwijane sekcje dodasz tylko na głównym poziomie treści.') : null;
        const draw = () => {
            const q = search.value.trim().toLowerCase();
            if (inserterTab === 'patterns') {
                const shown = PATTERNS.filter((p) => (!q || (p.title + ' ' + p.desc).toLowerCase().includes(q)) && !(inContainer && p.build().some((x) => isWrapper(x.type))) && p.build().every(allowedDeep));
                // Wzorce w grupach (jak bloki): kolejność kategorii z serwera, nieznana kategoria trafia do „Wstawek”.
                const catOf = (p) => (PATTERN_CATS[p.cat] ? p.cat : 'wstawki');
                const pgroups = Object.entries(PATTERN_CATS).map(([cat, label]) => {
                    const items = shown.filter((p) => catOf(p) === cat);
                    return items.length ? h('section', { class: 'be-inserter-group' }, h('h2', {}, label), ...items.map((p) =>
                        h('button', { type: 'button', class: 'be-pattern', onClick: () => insertFromPanel(p.build()) }, h('strong', {}, p.title), h('span', {}, p.desc)))) : null;
                }).filter(Boolean);
                results.replaceChildren(...(pgroups.length ? pgroups : [h('p', { class: 'be-muted' }, 'Brak wzorców pasujących do wyszukiwania.')]));
                return;
            }
            const groups = Object.entries(CATEGORIES).map(([cat, label]) => {
                const items = Object.entries(BLOCKS).filter(([type, d]) => !d.hidden && d.cat === cat && matches(type, q) && !(inContainer && isWrapper(type)));
                if (!items.length) return null;
                return h('section', { class: 'be-inserter-group' }, h('h2', {}, label),
                    h('div', { class: 'be-inserter-grid' }, ...items.map(([type, d]) => h('button', {
                        type: 'button', class: 'be-inserter-item', title: d.desc,
                        onClick: () => insertFromPanel([block(type)]),
                    }, icon(d.icon), h('span', {}, d.title)))));
            }).filter(Boolean);
            results.replaceChildren(...(groups.length ? groups : [h('p', { class: 'be-muted' }, 'Brak bloków pasujących do wyszukiwania.')]));
        };
        search.addEventListener('input', draw);
        search.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); results.querySelector('button')?.click(); }
            if (e.key === 'Escape') closePanel();
        });
        draw();
        leftPanel.setAttribute('aria-label', 'Wstaw blok');
        leftPanel.replaceChildren(h('div', { class: 'be-panel-head' }, h('h2', {}, 'Wstaw'), close), h('div', { class: 'be-panel-body' }, tabs, search, nestNote, results));
    }
    function matches(type, q) {
        if (!q) return true;
        const d = BLOCKS[type];
        return [d.title, type, ...(d.keywords || [])].some((s) => s.toLowerCase().includes(q));
    }

    // Zaznaczanie kilku bloków w widoku listy i owijanie ich w ramkę, rozwijaną sekcję albo dwie kolumny.
    const listChecked = new Set();
    function wrapChecked(kind) {
        const chosen = S.blocks.filter((b) => listChecked.has(b.id));
        if (!chosen.length) return;
        pushHistory();
        const at = S.blocks.indexOf(chosen[0]);
        S.blocks = S.blocks.filter((b) => !listChecked.has(b.id));
        // Zaznaczone sekcje oddają samą treść — w nowym opakowaniu nie może być kolejnego (jeden poziom).
        const picked = chosen.flatMap((b) => (isWrapper(b.type) ? unwrapBlock(b) : [b]));
        let wrapper;
        if (kind === 'columns') {
            const half = Math.ceil(picked.length / 2);
            wrapper = block('columns', {}, [block('column', {}, picked.slice(0, half)), block('column', {}, picked.length > 1 ? picked.slice(half) : [block('paragraph')])]);
        } else wrapper = block(kind, kind === 'details' ? { summary: 'Tytuł sekcji' } : { variant: 'box' }, picked);
        S.blocks.splice(at, 0, wrapper);
        listChecked.clear();
        markDirty(); renderCanvas(); renderPanel();
        selectBlock(wrapper.id, { focusWrapper: true });
        announce(`Owinięto ${picked.length} ${plural(picked.length, 'blok', 'bloki', 'bloków')}: ${BLOCKS[wrapper.type].title}`);
    }
    function renderListView(close) {
        const build = (list, depth) => h('ul', { 'aria-label': depth ? null : 'Bloki: ' + L.contentLabel.toLowerCase() }, ...list.map((b) => {
            const d = BLOCKS[b.type];
            const label = blockLabel(b);
            const pick = depth === 0 && !PART_OF[b.type] ? h('input', { type: 'checkbox', class: 'be-list-check', checked: listChecked.has(b.id), 'aria-label': 'Zaznacz blok: ' + d.title + (label ? ' — ' + label : '') }) : null;
            pick?.addEventListener('change', () => { pick.checked ? listChecked.add(b.id) : listChecked.delete(b.id); renderPanel(); leftPanel.querySelector(`[data-check-id="${b.id}"]`)?.focus(); });
            if (pick) pick.dataset.checkId = b.id;
            return h('li', { class: pick ? 'be-list-row' : null }, pick,
                h('button', {
                    type: 'button', 'aria-current': b.id === S.selectedId ? 'true' : null, class: 'be-list-item' + (b.id === S.selectedId ? ' is-current' : ''), style: `padding-left:${0.5 + depth * 1}rem`,
                    // Płynne przewijanie tylko dla osób, które nie wyłączyły animacji w systemie (WCAG 2.3.3).
                    onClick: () => { selectBlock(b.id, { focusWrapper: true }); wrapperOf(b.id)?.scrollIntoView({ block: 'center', behavior: window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); },
                }, icon(d.icon), h('span', {}, d.title), label ? h('span', { class: 'be-list-sub' }, label) : null, S.warnings.has(b.id) ? h('span', { class: 'be-list-warn', 'aria-label': 'ma uwagi dostępności' }, icon('triangle-exclamation')) : null),
                b.inner?.length ? build(b.inner, depth + 1) : null);
        }));
        [...listChecked].forEach((id) => { if (!S.blocks.some((b) => b.id === id)) listChecked.delete(id); });
        const n = listChecked.size;
        const actions = h('div', { class: 'be-list-actions', role: 'group', 'aria-label': 'Zaznaczone bloki' },
            h('p', { class: 'be-help', 'aria-live': 'polite' }, n ? `Zaznaczono: ${n}. Owiń w:` : 'Zaznacz bloki polami wyboru, aby owinąć je w rozwijaną sekcję albo kolumny.'),
            n ? h('div', { class: 'be-row' },
                h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => wrapChecked('details') }, icon('caret-down'), ' Rozwijaną sekcję'),
                h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => wrapChecked('columns') }, icon('table-columns'), ' Dwie kolumny'),
                h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: () => { listChecked.clear(); renderPanel(); } }, 'Odznacz')) : null);
        leftPanel.setAttribute('aria-label', 'Widok listy');
        leftPanel.replaceChildren(h('div', { class: 'be-panel-head' }, h('h2', {}, 'Widok listy'), close),
            h('div', { class: 'be-panel-body be-list' }, actions, S.blocks.length ? build(S.blocks, 0) : h('p', { class: 'be-muted' }, L.empty)));
    }
    function blockLabel(b) {
        const a = b.attrs;
        const first = (a.items || [])[0];
        const t = a.text ? textOf(a.text) : (a.summary || a.title || a.caption || a.label || a.code || (typeof first === 'string' ? textOf(first) : (first?.q || first?.name || first?.title || '')) || '');
        return t.length > 40 ? t.slice(0, 40) + '…' : t;
    }

    // Automatyczna poprawka struktury nagłówków (ten sam algorytm co App\Support\HeadingStructure i edytor klasyczny):
    // treść od H2 (H1 to tytuł strony), poziomy według zagnieżdżenia — bez przeskoków i bez spłaszczania, w edytorze
    // najwyżej H4. Liczą się nagłówki bloków typowanych, tak jak w computeWarnings(). Puste bloki „Nagłówek” są usuwane.
    function headingFixPlan() {
        const stack = [];
        const changes = [];
        const empty = [];
        walk(S.blocks, (b) => {
            const a = b.attrs;
            let level = null;
            switch (b.type) {
                case 'heading': if (!textOf(a.text)) { empty.push(b.id); return; } level = a.level; break;
                case 'tabs': level = a.level; break;
                case 'faq': case 'cta': case 'pictograms': if (a.title.trim()) level = a.level; break;
                case 'faqmodule': level = a.level || 2; break; // sekcja zawsze ma nagłówek (domyślnie „Najczęstsze pytania”)
                case 'people': if (a.items.some((p) => p.name.trim())) level = a.level; break;
                case 'cards': if (a.items.some((c) => c.title.trim())) level = a.level; break;
                case 'logos': if (a.title.trim() && a.items.some((l) => l.name.trim())) level = a.level; break;
                case 'timeline': if (a.items.some((t) => t.title.trim())) level = a.level; break;
                case 'stats': case 'checklist': if (a.title.trim() && a.items.some((x) => (typeof x === 'string' ? x : x.value).trim())) level = a.level; break;
                case 'steps': if (a.items.some((x) => x.title.trim())) level = a.level; break;
            }
            if (level === null) return;
            while (stack.length && stack[stack.length - 1][0] >= level) stack.pop();
            const next = Math.min(4, Math.max(2, (stack.length ? stack[stack.length - 1][1] : 1) + 1));
            stack.push([level, next]);
            if (next !== level) changes.push({ b, level: next });
        });
        return { changes, empty };
    }
    function fixHeadingStructure() {
        const { changes, empty } = headingFixPlan();
        if (!changes.length && !empty.length) { S.a11yNote = 'Struktura nagłówków jest już poprawna.'; renderPanel(); return; }
        pushHistory();
        changes.forEach(({ b, level }) => { b.attrs.level = level; });
        empty.forEach((id) => { const r = find(id); if (r) r.list.splice(r.index, 1); });
        if (empty.includes(S.selectedId)) S.selectedId = null;
        const parts = [];
        if (changes.length) parts.push(`zmieniono poziom ${changes.length} ${plural(changes.length, 'nagłówka', 'nagłówków', 'nagłówków')}`);
        if (empty.length) parts.push(`usunięto ${empty.length} ${plural(empty.length, 'pusty nagłówek', 'puste nagłówki', 'pustych nagłówków')}`);
        S.a11yNote = `Poprawiono strukturę nagłówków: ${parts.join(', ')}. Możesz to cofnąć (${mod}+Z).`;
        announce(S.a11yNote);
        markDirty();
        renderAll();
        refreshWarnings();
        renderPanel();
        leftPanel.querySelector('.be-a11y-note')?.focus();
    }

    function renderA11yPanel(close) {
        const items = [];
        walk(S.blocks, (b) => { (S.warnings.get(b.id) || []).forEach((msg) => items.push({ b, msg })); });
        const plan = headingFixPlan();
        const note = S.a11yNote;
        S.a11yNote = '';
        leftPanel.setAttribute('aria-label', 'Uwagi dostępności');
        leftPanel.replaceChildren(h('div', { class: 'be-panel-head' }, h('h2', {}, 'Dostępność'), close),
            h('div', { class: 'be-panel-body' },
                h('p', { class: 'be-help be-a11y-note', role: 'status', tabindex: '-1' }, note || ''),
                plan.changes.length || plan.empty.length
                    ? h('button', { type: 'button', class: 'be-btn be-btn--primary', onClick: fixHeadingStructure,
                        title: 'Nagłówki od H2, bez pomijania poziomów; puste nagłówki zostaną usunięte' }, icon('wand-magic-sparkles'), ' Popraw strukturę nagłówków')
                    : null,
                items.length
                    ? h('ul', { class: 'be-a11y-list' }, ...items.map(({ b, msg }) => h('li', {}, h('button', {
                        type: 'button', class: 'be-a11y-item',
                        onClick: () => { S.sidebarOpen = true; S.sidebarTab = 'block'; selectBlock(b.id, { focusWrapper: true }); wrapperOf(b.id)?.scrollIntoView({ block: 'center' }); updateTopbar(); },
                    }, h('strong', {}, BLOCKS[b.type].title), h('span', {}, msg)))))
                    : h('p', { class: 'be-ok' }, icon('circle-check'), ' Nie znaleziono problemów. Pamiętaj też o napisach do filmów i zrozumiałym języku.'),
                h('p', { class: 'be-muted be-small' }, 'Sprawdzamy: teksty alternatywne obrazów, kolejność nagłówków, tytuły filmów, nagłówki i podpisy tabel, opisy przycisków i odnośników.'),
            ));
    }

    // ── Uwagi dostępności (WCAG) ───────────────────────────────────────────
    const GENERIC_LINK = /^(kliknij( tutaj| tu)?|tutaj|tu|więcej|czytaj (dalej|więcej)|zobacz|link|szczegóły|>+|»)$/i;
    function computeWarnings() {
        const map = new Map();
        let lastLevel = 1;
        walk(S.blocks, (b) => {
            const a = b.attrs;
            const w = [];
            // Nagłówki w blokach typowanych (FAQ, wezwanie, zakładki, osoby, karty) liczą się do kolejności poziomów.
            const headingCheck = (level) => {
                if (level > lastLevel + 1) w.push(`Pominięty poziom nagłówka: po H${lastLevel} jest H${level}. Użyj H${lastLevel + 1}.`);
                lastLevel = level;
            };
            const linkCheck = (html) => {
                const d = document.createElement('div'); d.innerHTML = html || '';
                d.querySelectorAll('a').forEach((link) => {
                    const t = link.textContent.trim();
                    if (GENERIC_LINK.test(t)) w.push(`Odnośnik „${t}” nie mówi, dokąd prowadzi. Opisz cel odnośnika.`);
                });
            };
            switch (b.type) {
                case 'heading':
                    if (!textOf(a.text)) w.push('Pusty nagłówek — uzupełnij go albo usuń.');
                    if (a.level > lastLevel + 1) w.push(`Pominięty poziom nagłówka: po H${lastLevel} jest H${a.level}. Użyj H${lastLevel + 1}.`);
                    lastLevel = a.level;
                    linkCheck(a.text);
                    break;
                case 'paragraph': {
                    linkCheck(a.text);
                    const d = document.createElement('div'); d.innerHTML = a.text || '';
                    const t = d.textContent.trim();
                    const strong = [...d.querySelectorAll('strong, b')].map((s) => s.textContent).join('').trim();
                    if (t && t.length < 80 && strong === t && !/[.!?:]$/.test(t)) w.push('Pogrubiony krótki akapit wygląda jak nagłówek. Jeśli to śródtytuł — zmień go na blok „Nagłówek”.');
                    break;
                }
                case 'list': a.items.forEach(linkCheck); break;
                case 'quote': linkCheck(a.text); break;
                case 'partnerevent': linkCheck(a.text); break;
                case 'image':
                    if (a.url && !a.decorative && !a.alt.trim()) w.push('Obraz nie ma tekstu alternatywnego. Opisz go albo oznacz jako dekoracyjny.');
                    if (a.alt && /^(zdjęcie|obraz|grafika|img|image|foto)[\s_-]*\d*(\.\w+)?$/i.test(a.alt.trim())) w.push('Tekst alternatywny nic nie mówi o obrazie. Opisz, co na nim widać.');
                    break;
                case 'gallery': {
                    const n = a.images.filter((img) => !img.alt.trim()).length;
                    if (n) w.push(`${n} ${plural(n, 'zdjęcie', 'zdjęcia', 'zdjęć')} w galerii bez tekstu alternatywnego.`);
                    break;
                }
                case 'embed':
                    if (a.url && !a.title.trim()) w.push('Film nie ma tytułu — czytnik ekranu nie powie, co zawiera.');
                    if (a.url && !embedSrc(a.url)) w.push('Nieobsługiwany adres filmu — na stronie pojawi się zwykły odnośnik.');
                    break;
                case 'buttons':
                    a.items.forEach((btn) => {
                        if (!btn.url) w.push(`Przycisk „${btn.label}” nie ma adresu.`);
                        if (GENERIC_LINK.test(btn.label.trim())) w.push(`Tekst przycisku „${btn.label}” nie mówi, dokąd prowadzi.`);
                    });
                    break;
                case 'table':
                    if (!a.headerRow && !a.headerColumn) w.push('Tabela nie ma nagłówków — włącz wiersz lub kolumnę nagłówków.');
                    if (!a.caption.trim()) w.push('Dodaj podpis tabeli (krótki opis jej zawartości).');
                    break;
                case 'details': if (!a.summary.trim()) w.push('Rozwijana sekcja nie ma tytułu.'); break;
                case 'tabs':
                    headingCheck(a.level);
                    if (b.inner.length < 2) w.push('Zakładki mają sens od dwóch — przy jednej wystarczy zwykły nagłówek.');
                    b.inner.forEach((t, i) => { if (!t.attrs.label.trim()) w.push(`Zakładka ${i + 1} nie ma nazwy — na stronie pojawi się „Zakładka ${i + 1}”.`); });
                    break;
                case 'faq':
                    if (a.title.trim()) headingCheck(a.level);
                    if (!a.items.some((it) => it.q.trim())) w.push('Wpisz co najmniej jedno pytanie — bez pytań blok nie pojawi się na stronie.');
                    a.items.forEach((it, i) => { if (it.q.trim() && !textOf(it.a)) w.push(`Pytanie ${i + 1} nie ma odpowiedzi.`); linkCheck(it.a); });
                    break;
                case 'cta':
                    if (a.title.trim()) headingCheck(a.level);
                    if (a.label.trim() && !a.url) w.push(`Przycisk „${a.label}” nie ma adresu — na stronie się nie pokaże.`);
                    if (GENERIC_LINK.test(a.label.trim())) w.push(`Tekst przycisku „${a.label}” nie mówi, dokąd prowadzi.`);
                    linkCheck(a.text);
                    break;
                case 'people':
                    if (a.items.some((p) => p.name.trim())) headingCheck(a.level);
                    a.items.forEach((p, i) => {
                        if (!p.name.trim()) w.push(`Osoba ${i + 1} nie ma imienia i nazwiska — na stronie zostanie pominięta.`);
                        if (p.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(p.email.trim())) w.push(`Adres e-mail osoby ${i + 1} wygląda na błędny — na stronie zostanie pominięty.`);
                    });
                    break;
                case 'cards':
                    if (a.items.some((c) => c.title.trim())) headingCheck(a.level);
                    a.items.forEach((c, i) => {
                        if (!c.title.trim()) w.push(`Karta ${i + 1} nie ma tytułu — na stronie zostanie pominięta.`);
                        if (c.alt && /^(zdjęcie|obraz|grafika|img|image|foto)[\s_-]*\d*(\.\w+)?$/i.test(c.alt.trim())) w.push(`Opis grafiki karty ${i + 1} nic nie mówi — opisz ją albo zostaw puste (grafika dekoracyjna).`);
                    });
                    break;
                case 'logos':
                    if (a.title.trim() && a.items.some((l) => l.name.trim())) headingCheck(a.level);
                    a.items.forEach((l, i) => {
                        if (!l.name.trim()) w.push(`Logo ${i + 1} nie ma nazwy — na stronie zostanie pominięte. Nazwa to tekst alternatywny logo.`);
                        else if (/^(logo|logotyp|grafika|obraz|img|image)[\s_-]*\d*(\.\w+)?$/i.test(l.name.trim())) w.push(`Nazwa logo ${i + 1} nic nie mówi — wpisz nazwę organizacji, np. „Miasto Kraków”.`);
                    });
                    break;
                case 'stats':
                    if (a.title.trim() && a.items.some((x) => x.value.trim())) headingCheck(a.level);
                    a.items.forEach((x, i) => {
                        if (!x.value.trim()) w.push(`Liczba ${i + 1} nie ma wartości — na stronie zostanie pominięta.`);
                        else if (!x.label.trim()) w.push(`Liczba ${i + 1} nie ma podpisu — sama wartość nic nie mówi. Dopisz, czego dotyczy.`);
                    });
                    break;
                case 'steps':
                    if (a.items.some((x) => x.title.trim())) headingCheck(a.level);
                    a.items.forEach((x, i) => { if (!x.title.trim()) w.push(`Krok ${i + 1} nie ma tytułu — na stronie zostanie pominięty.`); });
                    break;
                case 'checklist':
                    if (a.title.trim() && a.items.some((x) => x.trim())) headingCheck(a.level);
                    if (!a.items.some((x) => x.trim())) w.push('Lista z ptaszkami jest pusta — nie pojawi się na stronie.');
                    break;
                case 'timeline':
                    if (a.items.some((t) => t.title.trim())) headingCheck(a.level);
                    a.items.forEach((t, i) => { if (!t.title.trim()) w.push(`Etap ${i + 1} osi czasu nie ma tytułu — na stronie zostanie pominięty.`); });
                    break;
                case 'pictograms':
                    if (a.title.trim()) headingCheck(a.level);
                    if (!a.items.length) w.push('Zaznacz co najmniej jeden piktogram — pusty blok nie pojawi się na stronie.');
                    break;
                case 'phone':
                    if (!a.number.replace(/\D/g, '')) w.push('Wpisz numer telefonu — bez niego klocek nie pokaże się na stronie.');
                    break;
                case 'file':
                    if (a.url && !a.label.trim()) w.push('Podaj czytelną nazwę pliku zamiast nazwy technicznej.');
                    break;
                case 'imagebanner':
                    if (a.url && !a.alt.trim()) w.push('Przepisz tekst z grafiki do tekstu alternatywnego — bez niego czytnik ekranu nie odczyta banera ani linku.');
                    if (a.url && !a.href) w.push('Baner graficzny nie ma adresu — zwykle prowadzi do strony lub serwisu.');
                    if (a.width && a.width < 1000) w.push(`Grafika ma tylko ${a.width} px szerokości — na szerokim ekranie będzie nieostra. Zalecane 1200 × 120 px lub 2400 × 240 px.`);
                    if (a.width && a.height && a.width / a.height < 5) w.push(`Grafika jest wysoka (${a.width} × ${a.height} px) — baner zajmie dużo miejsca, a na stronie zostanie ograniczony do 16rem wysokości. Zalecane proporcje 10:1.`);
                    break;
                case 'banner':
                    if (!a.title.trim()) w.push('Baner nie ma tytułu — bez niego nie pojawi się na stronie.');
                    if (a.url && !a.decorative && !a.alt.trim()) w.push('Grafika banera nie ma opisu — dodaj go albo oznacz grafikę jako dekoracyjną.');
                    break;
                default: break;
            }
            if (b.from && b.until && b.until <= b.from) w.push('Termin „Ukryj od” jest wcześniejszy niż „Pokaż od” — blok nigdy się nie pokaże.');
            if (w.length) map.set(b.id, w);
        });
        return map;
    }
    let warnTimer = null;
    function scheduleWarnings() { clearTimeout(warnTimer); warnTimer = setTimeout(refreshWarnings, 400); }
    function refreshWarnings() {
        S.warnings = computeWarnings();
        canvas.querySelectorAll('.be-block').forEach((wrap) => {
            const w = S.warnings.get(wrap.dataset.id);
            let badge = wrap.querySelector(':scope > .be-warn-badge');
            if (!w) { badge?.remove(); return; }
            if (!badge) {
                badge = h('button', { type: 'button', class: 'be-warn-badge', onClick: (e) => { e.stopPropagation(); S.sidebarOpen = true; S.sidebarTab = 'block'; selectBlock(wrap.dataset.id); updateTopbar(); sidebar.querySelector('.be-warnings')?.focus(); } }, icon('triangle-exclamation'));
                wrap.append(badge);
            }
            badge.setAttribute('aria-label', `${w.length} ${plural(w.length, 'uwaga', 'uwagi', 'uwag')} dostępności: ${w.join(' ')}`);
            badge.title = w.join('\n');
        });
        updateTopbar();
        if (S.panel === 'a11y' || S.panel === 'list') {
            const focused = leftPanel.contains(document.activeElement);
            if (!focused) renderPanel();
        }
        if (S.sidebarTab === 'block' && !sidebar.contains(document.activeElement)) renderSidebar();
    }

    // ── Płótno ─────────────────────────────────────────────────────────────
    function renderCanvas() {
        canvas.replaceChildren(...S.blocks.map(renderBlock), rootAppender());
        applySelection();
        refreshWarnings();
        renderNotices();
    }
    function renderAll() {
        titleEl.textContent = S.title;
        titleEl.classList.toggle('is-empty', !S.title.trim());
        renderCanvas();
        renderPanel();
        renderSidebar();
        updateTopbar();
    }
    // Przyciski paska narzędzi bloku (bez pozycji rozwijanego menu); po przebudowie paska mają tę samą kolejność.
    const toolButtons = () => [...toolbar.querySelectorAll('button')].filter((btn) => !btn.closest('.be-menu'));
    function rerenderBlock(id) {
        const r = find(id);
        const old = wrapperOf(id);
        if (!r || !old) { renderCanvas(); return; }
        // Pasek narzędzi leży w przerysowywanym bloku: przycisk z fokusem (np. „Wyśrodkuj”) znika, więc wracamy na ten sam.
        const toolAt = toolbar.contains(document.activeElement) ? toolButtons().indexOf(document.activeElement) : -1;
        old.replaceWith(renderBlock(r.block));
        applySelection();
        if (toolAt >= 0) toolButtons()[toolAt]?.focus();
        scheduleWarnings();
    }

    function renderBlock(b) {
        const def = BLOCKS[b.type];
        const wrap = h('div', {
            class: `be-block be-block--${b.type}`, 'data-id': b.id, tabindex: '-1',
            role: 'group', 'aria-label': 'Blok: ' + def.title,
        });
        if (b.hidden) {
            wrap.classList.add('is-hidden-block');
            wrap.append(h('p', { class: 'be-hidden-note' }, 'Ukryty na stronie — odwiedzający go nie widzą. Pokażesz go w karcie strony (Strony Nawigator → Treść strony).'));
        }
        const sched = scheduleState(b);
        if (sched) {
            if (sched !== 'active') wrap.classList.add('is-hidden-block');
            wrap.append(h('p', { class: 'be-hidden-note' }, icon('clock'), ' ', {
                scheduled: `Zaplanowany — odwiedzający zobaczą go ${fmtWhen(b.from)}${b.until ? ', zniknie ' + fmtWhen(b.until) : ''}.`,
                expired: `Po terminie — zniknął ze strony ${fmtWhen(b.until)}. Zmienisz to w panelu „Blok” → „Widoczność”.`,
                active: `Widoczny${b.until ? ' do ' + fmtWhen(b.until) : ''} — ma ustawiony harmonogram.`,
            }[sched]));
        }
        const body = def.edit ? def.edit(b) : editors[b.type](b);
        // Blok typu spoza uprawnień grupy: widać go, można go przesunąć albo usunąć, ale nie zmienić treści.
        if (!typeAllowed(b.type)) {
            wrap.classList.add('is-hidden-block');
            wrap.append(h('p', { class: 'be-hidden-note' }, icon('lock'), MODULE_OFF[b.type]
                ? ` ${moduleOffText(b.type)} Możesz go przesunąć albo usunąć.`
                : ` Tego bloku nie zmienisz — Twoja grupa nie używa bloków „${def.title}”. Możesz go przesunąć albo usunąć.`));
            if (!def.container) body.inert = true;
        }
        wrap.append(body);
        // Szybkie wstawianie „w miejscu”: plus pod blokiem (tylko dla myszy; z klawiatury — „/”, menu bloku
        // „Wstaw blok po” i przycisk „Dodaj blok”, więc plus nie zwiększa liczby tabulatorów).
        if (!PART_OF[b.type]) {
            const add = h('button', { type: 'button', class: 'be-between', tabindex: '-1', 'aria-hidden': 'true', title: 'Wstaw blok poniżej', onMousedown: (e) => e.preventDefault() }, icon('plus'));
            add.addEventListener('click', (e) => {
                e.stopPropagation();
                const r = find(b.id);
                if (r) togglePanel('inserter', r.parent ? { parentId: r.parent.id, index: r.index + 1 } : { index: r.index + 1 });
            });
            wrap.append(add);
        }
        wrap.addEventListener('dragover', onDragOver);
        wrap.addEventListener('drop', onDrop);
        return wrap;
    }
    function innerList(b, label = 'Dodaj blok') {
        return h('div', { class: 'be-inner' }, ...b.inner.map(renderBlock), appender(b, label));
    }
    function appender(parent, label) {
        return h('button', {
            type: 'button', class: 'be-appender' + (parent.inner.length ? '' : ' is-empty'),
            onClick: (e) => { e.stopPropagation(); togglePanel('inserter', { parentId: parent.id, index: parent.inner.length }); },
        }, icon('plus'), h('span', {}, label));
    }
    function rootAppender() {
        return h('div', { class: 'be-root-appender' },
            h('button', {
                type: 'button', class: 'be-root-appender-text',
                onClick: () => { const p = block('paragraph'); insertBlocks([p]); focusBlock(p.id, 'start'); },
            }, 'Wpisz tekst albo „/”, aby wybrać blok'),
            h('button', { type: 'button', class: 'be-btn be-btn--icon be-btn--dark', 'aria-label': 'Dodaj blok na końcu', onClick: () => togglePanel('inserter', { index: S.blocks.length }) }, icon('plus')));
    }

    function renderNotices() {
        const items = [];
        if (S.imported && S.blocks.length === 1 && S.blocks[0].type === 'html') {
            const htmlBlock = S.blocks[0];
            items.push(h('div', { class: 'be-notice', role: 'note' },
                icon('circle-info'),
                h('p', {}, L.imported + ', więc treść jest teraz w bloku „Własny HTML”. Przekształć ją w bloki, aby edytować wygodnie akapitami, nagłówkami i obrazami.'),
                h('button', { type: 'button', class: 'be-btn be-btn--primary', onClick: () => { S.imported = false; convertHtmlBlock(htmlBlock); } }, icon('wand-magic-sparkles'), ' Przekształć w bloki'),
                h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: () => { S.imported = false; renderNotices(); } }, 'Nie teraz')));
        }
        if (S.flattened) {
            items.push(h('div', { class: 'be-notice', role: 'note' },
                icon('object-ungroup'),
                h('p', {}, `Uproszczono ${S.flattened} ${plural(S.flattened, 'sekcję zagnieżdżoną', 'sekcje zagnieżdżone', 'sekcji zagnieżdżonych')} w innej sekcji (np. rozwijaną sekcję w kolumnie): treść została, zniknęło tylko opakowanie. Strona zmieni się po zapisie.`),
                h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: () => { S.flattened = 0; renderNotices(); } }, 'OK')));
        }
        if (S.dashConverted) {
            items.push(h('div', { class: 'be-notice', role: 'note' },
                icon('list-ul'),
                h('p', {}, `Zamieniono ${S.dashConverted} ${plural(S.dashConverted, 'wypunktowanie', 'wypunktowania', 'wypunktowań')} pisane myślnikami („- …”) na listy. Zapisz stronę, aby zachować zmianę.`),
                h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: () => { pushHistory(); S.blocks = hydrate(config.blocks); S.dashConverted = 0; S.dirty = false; renderCanvas(); renderNotices(); updateTopbar(); announce('Przywrócono akapity z myślnikami'); } }, 'Cofnij'),
                h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: () => { S.dashConverted = 0; renderNotices(); } }, 'OK')));
        }
        const draft = draftOffer;
        if (draft) {
            items.push(h('div', { class: 'be-notice be-notice--warn', role: 'note' },
                icon('clock-rotate-left'),
                h('p', {}, `Masz niezapisane zmiany z ${new Date(draft.at).toLocaleString('pl-PL')}. Przywrócić je?`),
                h('button', { type: 'button', class: 'be-btn be-btn--primary', onClick: () => { draftOffer = null; pushHistory(); S.imported = false; restore(draft.data); announce('Przywrócono niezapisane zmiany'); } }, 'Przywróć'),
                h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: () => { draftOffer = null; clearDraft(); renderNotices(); } }, 'Odrzuć')));
        }
        notices.replaceChildren(...items);
    }
    function convertHtmlBlock(b) {
        const blocks = htmlToBlocks(b.attrs.html);
        replaceBlock(b.id, blocks.length ? blocks : [block('paragraph')]);
        announce(`Przekształcono w ${blocks.length} ${plural(blocks.length, 'blok', 'bloki', 'bloków')}`);
    }

    // ── Pola tekstowe (rich text) ──────────────────────────────────────────
    function richField(b, key, opts = {}) {
        const el = h(opts.tag || 'div', {
            class: (opts.class || '') + ' be-rich',
            contenteditable: 'true', 'data-be-editable': '', role: 'textbox', 'aria-multiline': 'true',
            'aria-label': opts.label || BLOCKS[b.type].title, 'data-placeholder': opts.placeholder || '', spellcheck: 'true',
        });
        el.innerHTML = b.attrs[key] || '';
        const sync = () => el.classList.toggle('is-empty', isEmptyEl(el));
        sync();
        el.addEventListener('input', (e) => {
            if (e.inputType === 'insertText' && e.data === ' ') typeEnDash();
            typingHistory();
            b.attrs[key] = el.innerHTML;
            sync();
            markDirty();
            if (opts.slash) handleSlash(b, el);
            if (opts.markdown) handleMarkdown(b, el);
        });
        el.addEventListener('keydown', (e) => onRichKeydown(e, b, el, key, opts));
        el.addEventListener('paste', (e) => onPaste(e, b, el, key, opts));
        el.addEventListener('blur', () => { if (S.slash?.el === el) closeSlash(); });
        return el;
    }

    function onRichKeydown(e, b, el, key, opts) {
        if (S.slash && S.slash.el === el) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); moveSlash(e.key === 'ArrowDown' ? 1 : -1); return; }
            if (e.key === 'Enter' || e.key === 'Tab') { e.preventDefault(); chooseSlash(); return; }
            if (e.key === 'Escape') { e.preventDefault(); closeSlash(); return; }
        }
        const modKey = e.ctrlKey || e.metaKey;
        if (modKey && e.key.toLowerCase() === 'k') { e.preventDefault(); openLinkDialog(el); return; }
        if (e.key === 'Enter' && !e.shiftKey) {
            if (opts.split) {
                e.preventDefault();
                const [before, after] = splitAtCaret(el);
                b.attrs[key] = before;
                el.innerHTML = before;
                el.classList.toggle('is-empty', isEmptyEl(el));
                const p = block('paragraph', { text: after });
                insertBlocks([p], { afterId: b.id });
                focusBlock(p.id, 'start');
                return;
            }
            if (opts.lineBreak) { e.preventDefault(); document.execCommand('insertLineBreak'); return; }
        }
        if (e.key === 'Backspace' && opts.mergeable && caretEdge(el, true)) {
            const r = find(b.id);
            const prev = r.list[r.index - 1];
            if (isEmptyEl(el)) {
                if (!prev && !r.parent && S.blocks.length === 1) return;
                e.preventDefault();
                removeBlock(b.id);
                return;
            }
            if (b.type === 'heading') { e.preventDefault(); replaceBlock(b.id, [{ ...block('paragraph', { text: b.attrs.text }), id: b.id }], 'start'); return; }
            if (prev && ['paragraph', 'heading'].includes(prev.type)) {
                e.preventDefault();
                const offset = wrapperText(prev);
                pushHistory();
                prev.attrs.text = (prev.attrs.text || '').replace(/(<br\s*\/?>\s*)+$/i, '') + b.attrs[key];
                r.list.splice(r.index, 1);
                markDirty();
                renderCanvas();
                const pel = editablesIn(wrapperOf(prev.id))[0];
                if (pel) { setCaretAtTextOffset(pel, offset); selectBlock(prev.id); }
            }
            return;
        }
        if ((e.key === 'ArrowUp' || e.key === 'ArrowLeft') && caretEdge(el, true) && !e.shiftKey) {
            const all = editablesIn();
            const prevEl = all[all.indexOf(el) - 1];
            if (prevEl && (e.key === 'ArrowUp' || isEmptyEl(el) || caretEdge(el, true))) { e.preventDefault(); placeCaret(prevEl, false); }
            return;
        }
        if ((e.key === 'ArrowDown' || e.key === 'ArrowRight') && caretEdge(el, false) && !e.shiftKey) {
            const all = editablesIn();
            const nextEl = all[all.indexOf(el) + 1];
            if (nextEl) { e.preventDefault(); placeCaret(nextEl, true); }
        }
    }
    function wrapperText(b) {
        const d = document.createElement('div');
        d.innerHTML = (b.attrs.text || '').replace(/(<br\s*\/?>\s*)+$/i, '');
        return d.textContent.length;
    }

    function onPaste(e, b, el, key, opts) {
        const html = e.clipboardData.getData('text/html');
        const text = e.clipboardData.getData('text/plain');
        e.preventDefault();
        if (html) {
            const blocks = htmlToBlocks(html);
            const inlineOnly = blocks.length === 1 && blocks[0].type === 'paragraph';
            if (inlineOnly || !opts.split || !blocks.length) {
                document.execCommand('insertHTML', false, inlineOnly ? blocks[0].attrs.text : cleanInline(html));
                return;
            }
            pasteBlocks(b, el, key, blocks);
            return;
        }
        if (!text) return;
        const paras = text.split(/\r?\n\s*\r?\n/).map((t) => t.trim()).filter(Boolean);
        if (opts.split && paras.length > 1) {
            pasteBlocks(b, el, key, dashLists(paras.map((p) => block('paragraph', { text: escapeHtml(dashes(p)).replace(/\r?\n/g, '<br>') }))));
            return;
        }
        // Jeden akapit z liniami „- …” → lista.
        const lines = opts.split ? dashLines(escapeHtml(text.trim()).replace(/\r?\n/g, '<br>')) : null;
        if (lines && lines.length > 1) { pasteBlocks(b, el, key, [block('list', { items: lines.map(dashes) })]); return; }
        document.execCommand('insertText', false, dashes(text));
    }
    // „ - ” między słowami → półpauza „ – ” (polska typografia); dywiz w wyrazach („biało-czerwony”) zostaje.
    const dashes = (t) => String(t).replace(/(\S)([ \u00a0])-(?=[ \u00a0]\S)/g, '$1$2–');
    function pasteBlocks(b, el, key, blocks) {
        const [before, after] = splitAtCaret(el);
        pushHistory();
        b.attrs[key] = before;
        const r = find(b.id);
        const tail = textOf(after) ? [block('paragraph', { text: after })] : [];
        const replaceSelf = b.type === 'paragraph' && !textOf(before);
        r.list.splice(replaceSelf ? r.index : r.index + 1, replaceSelf ? 1 : 0, ...blocks, ...tail);
        markDirty();
        renderCanvas();
        focusBlock(blocks[blocks.length - 1].id, 'end');
        announce(`Wklejono ${blocks.length} ${plural(blocks.length, 'blok', 'bloki', 'bloków')}`);
    }

    // Po spacji: „słowo - ” → „słowo – ” (półpauza tuż przed kursorem).
    function typeEnDash() {
        const sel = window.getSelection();
        if (!sel || !sel.isCollapsed || sel.anchorNode?.nodeType !== 3) return;
        const node = sel.anchorNode, o = sel.anchorOffset;
        if (o < 4 || !/\S[ \u00a0]-[ \u00a0]$/.test(node.data.slice(0, o))) return;
        node.data = node.data.slice(0, o - 2) + '–' + node.data.slice(o - 1);
        sel.collapse(node, o);
    }
    // Skróty Markdown w pustym akapicie: „## ”, „- ”, „1. ”, „> ”, „---”.
    function handleMarkdown(b, el) {
        // „- ” dopisane na początku akapitu z tekstem → lista z tym tekstem jako pierwszym punktem.
        const sel = window.getSelection();
        if (b.type === 'paragraph' && sel?.isCollapsed && sel.anchorNode === el.firstChild && sel.anchorNode?.nodeType === 3 && sel.anchorOffset === 2
            && /^[-*•][ \u00a0]\S/.test(el.firstChild.data)) {
            replaceBlock(b.id, [block('list', { items: [el.innerHTML.replace(/^\s*[-*•](?:&nbsp;|\s)/, '')] })]);
            return;
        }
        if (el.querySelector(':not(br)')) return;
        const t = el.textContent.replace(/ /g, ' ');
        let m;
        if ((m = t.match(/^(#{2,4}) $/))) replaceBlock(b.id, [block('heading', { level: m[1].length })]);
        else if (/^[-*] $/.test(t)) replaceBlock(b.id, [block('list')]);
        else if (/^1[.)] $/.test(t)) replaceBlock(b.id, [block('list', { ordered: true })]);
        else if (/^> $/.test(t)) replaceBlock(b.id, [block('quote')]);
        else if (/^(---|\*\*\*)$/.test(t)) { const p = block('paragraph'); replaceBlock(b.id, [block('separator'), p]); }
    }

    // Menu „/” — wybór bloku z klawiatury w pustym akapicie.
    function handleSlash(b, el) {
        const t = el.textContent.replace(/ /g, ' ');
        const m = t.match(/^\/([\p{L}\d -]{0,20})$/u);
        if (!m) { closeSlash(); return; }
        const q = m[1].trim().toLowerCase();
        const inContainer = !!find(b.id)?.parent;
        const items = Object.keys(BLOCKS).filter((type) => !BLOCKS[type].hidden && matches(type, q) && !(inContainer && isWrapper(type))).slice(0, 9);
        S.slash = { blockId: b.id, el, items, index: 0 };
        drawSlash();
    }
    function drawSlash() {
        const s = S.slash;
        if (!s || !s.items.length) {
            slashMenu.replaceChildren(h('div', { class: 'be-slash-empty' }, 'Brak pasujących bloków'));
        } else {
            slashMenu.replaceChildren(...s.items.map((type, i) => h('div', {
                id: 'be-slash-' + i, role: 'option', class: 'be-slash-item', 'aria-selected': String(i === s.index),
                onMousedown: (e) => { e.preventDefault(); s.index = i; chooseSlash(); },
            }, icon(BLOCKS[type].icon), h('span', {}, BLOCKS[type].title))));
        }
        const rect = s.el.getBoundingClientRect();
        slashMenu.hidden = false;
        slashMenu.style.top = Math.min(rect.bottom + 6, window.innerHeight - 320) + 'px';
        slashMenu.style.left = Math.max(8, rect.left) + 'px';
        s.el.setAttribute('aria-controls', 'be-slash');
        s.el.setAttribute('aria-expanded', 'true');
        if (s.items.length) s.el.setAttribute('aria-activedescendant', 'be-slash-' + s.index);
    }
    function moveSlash(dir) {
        const s = S.slash;
        if (!s.items.length) return;
        s.index = (s.index + dir + s.items.length) % s.items.length;
        drawSlash();
    }
    function chooseSlash() {
        const s = S.slash;
        const type = s?.items[s.index];
        closeSlash();
        if (!type) return;
        const nb = block(type);
        replaceBlock(s.blockId, [nb]);
        const d = BLOCKS[type];
        if (!d.rich && !d.container) selectBlock(nb.id, { focusWrapper: true });
        announce('Wstawiono: ' + d.title);
    }
    function closeSlash() {
        if (!S.slash) return;
        S.slash.el.removeAttribute('aria-expanded');
        S.slash.el.removeAttribute('aria-activedescendant');
        S.slash = null;
        slashMenu.hidden = true;
    }

    // ── Edytory poszczególnych bloków ──────────────────────────────────────
    const alignCls = (a) => (a.align && a.align !== 'left' ? 'has-text-align-' + a.align : '');
    const editors = {
        paragraph: (b) => richField(b, 'text', { tag: 'p', class: [alignCls(b.attrs), b.attrs.lead ? 'is-lead' : ''].join(' '), placeholder: 'Wpisz tekst albo „/”, aby wybrać blok', slash: true, markdown: true, split: true, mergeable: true, label: 'Akapit' }),
        heading: (b) => richField(b, 'text', { tag: 'h' + b.attrs.level, class: alignCls(b.attrs), placeholder: 'Nagłówek', split: true, mergeable: true, label: 'Nagłówek H' + b.attrs.level }),
        quote: (b) => h('figure', { class: 'content-quote' },
            h('blockquote', {}, richField(b, 'text', { tag: 'p', placeholder: 'Treść cytatu', lineBreak: true, mergeable: false, label: 'Treść cytatu' })),
            richField(b, 'cite', { tag: 'figcaption', placeholder: 'Autor cytatu (opcjonalnie)', lineBreak: true, label: 'Autor cytatu' })),
        partnerevent: (b) => h('div', { class: 'partner-event-box' },
            h('p', { class: 'partner-event-tag' }, 'Materiał partnera – innej organizacji'),
            richField(b, 'text', { tag: 'p', placeholder: 'Kontakt do organizatora', lineBreak: true, mergeable: false, label: 'Treść ramki partnera' })),
        list: (b) => listEditor(b),
        image: (b) => imageEditor(b),
        gallery: (b) => galleryEditor(b),
        buttons: (b) => buttonsEditor(b),
        callout: (b) => h('div', { class: { box: 'content-box', note: 'content-note', important: 'content-important' }[b.attrs.variant] }, innerList(b)),
        columns: (b) => h('div', { class: `content-columns content-columns--${b.inner.length}` + (b.attrs.ratio !== 'equal' && b.inner.length === 2 ? ' content-columns--' + b.attrs.ratio : '') }, ...b.inner.map(renderBlock)),
        column: (b) => h('div', { class: 'content-column' }, innerList(b)),
        details: (b) => detailsEditor(b),
        tabs: (b) => h('div', { class: 'content-tabs be-tabs-edit' }, ...b.inner.map(renderBlock)),
        tab: (b) => tabEditor(b),
        faq: (b) => faqEditor(b),
        cta: (b) => ctaEditor(b),
        people: (b) => peoplePreview(b),
        cards: (b) => cardsPreview(b),
        pictograms: (b) => pictogramsPreview(b),
        logos: (b) => logosPreview(b),
        timeline: (b) => timelinePreview(b),
        stats: (b) => statsPreview(b),
        steps: (b) => stepsPreview(b),
        checklist: (b) => checklistPreview(b),
        table: (b) => tableEditor(b),
        separator: () => h('hr', {}),
        embed: (b) => embedEditor(b),
        phone: (b) => phoneEditor(b),
        file: (b) => fileEditor(b),
        banner: (b) => bannerEditor(b),
        imagebanner: (b) => imageBannerEditor(b),
        html: (b) => htmlEditor(b),
        shortcode: (b) => shortcodeEditor(b),
        subpages: (b) => linkListEditor(b, subpagesCode(b.attrs), subpagesSummary(b.attrs)),
        newslist: (b) => linkListEditor(b, newsCode(b.attrs), newsSummary(b.attrs)),
        materials: (b) => linkListEditor(b, materialsCode(b.attrs), materialsSummary(b.attrs)),
        faqmodule: (b) => linkListEditor(b, faqCode(b.attrs), faqSummary(b.attrs)),
    };

    for (const key of Object.keys(STRUCTURED)) editors[key] = (b) => structuredPreview(b);

    // Podgląd bloku strukturalnego: HTML z serwera (ten sam widok Blade co na stronie), z opóźnieniem przy pisaniu.
    const structuredCache = new Map();
    const structuredTimers = new Map();
    function structuredPreview(b) {
        const def = BLOCKS[b.type];
        const box = h('div', { class: 'be-structured' });
        const key = JSON.stringify([b.type, b.attrs]);
        const fill = (r) => {
            if (!r.html) {
                box.replaceChildren(emptyTyped(b, def.icon, def.title, r.errors?.length ? r.errors.join(' ') : 'Uzupełnij pola w panelu po prawej.'));
                return;
            }
            const view = h('div', { inert: true });
            view.append(sanitizePreview(r.html));
            box.replaceChildren(view);
        };
        const fail = (e) => box.replaceChildren(h('p', { class: 'be-muted' }, e.message || 'Nie udało się wczytać podglądu.'));
        if (structuredCache.has(key)) {
            structuredCache.get(key).then(fill, fail);
            return box;
        }
        box.append(h('p', { class: 'be-muted' }, 'Wczytuję podgląd…'));
        clearTimeout(structuredTimers.get(b.id));
        structuredTimers.set(b.id, setTimeout(() => {
            const p = postJson(config.urls.shortcode, { block: { type: b.type, attrs: b.attrs } });
            p.catch(() => structuredCache.delete(key));
            structuredCache.set(key, p);
            p.then(fill, fail);
        }, 350));
        return box;
    }

    // Formularz bloku strukturalnego zbudowany ze schematu pól (Field::toArray po stronie serwera).
    function structuredForm(b, d) {
        const a = b.attrs;
        const changed = (sidebar = false) => { markDirty(); rerenderBlock(b.id); if (sidebar) renderSidebar(); };
        const typed = (obj, key, v) => { typingHistory(); obj[key] = v; changed(); };
        const label = (f) => f.label + (f.required ? ' (wymagane)' : '');
        const input = (f, obj, attrs = {}) => {
            const el = textInput(obj[f.key], (v) => typed(obj, f.key, f.type === 'number' ? Number(v) : v), { maxlength: f.max, placeholder: f.placeholder, ...attrs });
            if (f.required) el.setAttribute('aria-required', 'true');
            return field(label(f), el, f.help);
        };
        const control = (f, obj) => {
            switch (f.type) {
                case 'toggle': return checkbox(f.label, !!obj[f.key], (on) => { pushHistory(); obj[f.key] = on; changed(); }, f.help);
                case 'select': return field(label(f), select(obj[f.key], f.options || [], (v) => { pushHistory(); obj[f.key] = v; changed(); }), f.help);
                case 'number': return input(f, obj, { type: 'number' });
                case 'date': return input(f, obj, { type: 'date' });
                case 'textarea': return input(f, obj, { multiline: true, rows: 5 });
                case 'image': return h('div', {}, input(f, obj),
                    h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: async () => {
                        const picked = await openMediaLibrary();
                        if (!picked?.length) return;
                        pushHistory(); obj[f.key] = picked[0].url; changed(true);
                    } }, icon('images'), ' Wybierz z biblioteki'));
                case 'cells': {
                    const cols = a[f.columnsFrom] || [];
                    if (!Array.isArray(obj[f.key])) obj[f.key] = [];
                    while (obj[f.key].length < cols.length) obj[f.key].push('');
                    return h('fieldset', { class: 'be-fieldset' }, h('legend', null, f.label),
                        ...cols.map((c, i) => field(c.name || c.title || ('Kolumna ' + (i + 1)),
                            textInput(obj[f.key][i], (v) => typed(obj[f.key], i, v), { maxlength: f.max }))),
                        f.help ? h('p', { class: 'be-help' }, f.help) : null);
                }
                case 'repeater': return null;
                default: return input(f, obj);
            }
        };
        // Repeater, z którego biorą się komórki innych pól: usunięcie i przesunięcie elementu przesuwa też komórki.
        const cellsOf = (repeaterKey) => d.fields.filter((r) => r.type === 'repeater')
            .flatMap((r) => (r.fields || []).filter((c) => c.type === 'cells' && c.columnsFrom === repeaterKey).map((c) => [r.key, c.key]));
        const out = [];
        const simple = d.fields.filter((f) => f.type !== 'repeater');
        if (simple.length) out.push(panelSection('Treść', ...simple.map((f) => control(f, a))));
        for (const f of d.fields.filter((x) => x.type === 'repeater')) {
            const arr = a[f.key] || (a[f.key] = []);
            const linked = cellsOf(f.key);
            const eachCells = (fn) => linked.forEach(([rk, ck]) => (a[rk] || []).forEach((row) => { if (Array.isArray(row[ck])) fn(row[ck]); }));
            out.push(panelSection(f.label, f.minItems ? h('p', { class: 'be-help' }, `Co najmniej ${f.minItems}, najwyżej ${f.maxItems || 20}. Kolejność zmienisz strzałkami.`) : null));
            arr.forEach((item, i) => out.push(panelSection(f.itemLabel + ' ' + (i + 1),
                ...(f.fields || []).map((sf) => control(sf, item)),
                itemButtons(b, arr, i, f.itemLabel, {
                    min: f.minItems || 0,
                    afterRemove: (at, len) => len ? 'section:' + f.itemLabel + ' ' + (Math.min(at, len - 1) + 1) : 'section:' + f.label,
                    onRemove: (_, at) => eachCells((cells) => cells.splice(at, 1)),
                    onMove: (from, to) => eachCells((cells) => { const [x] = cells.splice(from, 1); cells.splice(to, 0, x ?? ''); }),
                }))));
            if (arr.length < (f.maxItems || 20)) {
                out.push(panelSection(null, h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => {
                    pushHistory();
                    arr.push(JSON.parse(JSON.stringify(d.blank?.[f.key] || {})));
                    changed();
                    renderSidebar({ focusKey: 'section:' + f.itemLabel + ' ' + arr.length });
                    announce('Dodano: ' + f.itemLabel.toLowerCase() + ' ' + arr.length);
                } }, icon('plus'), ' Dodaj: ' + f.itemLabel.toLowerCase())));
            }
        }
        return out;
    }

    function listEditor(b) {
        const tag = b.attrs.ordered ? 'ol' : 'ul';
        const el = h(tag, { contenteditable: 'true', 'data-be-editable': '', role: 'textbox', 'aria-multiline': 'true', 'aria-label': b.attrs.ordered ? 'Lista numerowana' : 'Lista punktowana', class: 'be-rich', 'data-placeholder': 'Element listy' });
        el.innerHTML = (b.attrs.items.length ? b.attrs.items : ['']).map((i) => `<li>${i || '<br>'}</li>`).join('');
        const read = () => {
            if (!el.querySelector('li')) el.innerHTML = '<li><br></li>';
            b.attrs.items = [...el.children].filter((c) => c.tagName === 'LI').map((li) => li.innerHTML.replace(/(<br\s*\/?>\s*)+$/i, ''));
        };
        el.addEventListener('input', () => { typingHistory(); read(); markDirty(); });
        el.addEventListener('paste', (e) => {
            const text = e.clipboardData.getData('text/plain');
            e.preventDefault();
            const lines = text.split(/\r?\n/).map((l) => l.replace(/^\s*([-*•]|\d+[.)])\s+/, '').trim()).filter(Boolean);
            document.execCommand('insertText', false, lines[0] || '');
            if (lines.length < 2) return;
            // Kolejne wiersze schowka → kolejne elementy listy.
            const sel = window.getSelection();
            let li = sel.anchorNode && (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement)?.closest('li');
            if (!li) return;
            pushHistory();
            for (const line of lines.slice(1)) { const n = document.createElement('li'); n.textContent = line; li.after(n); li = n; }
            placeCaret(li, false);
            read();
            markDirty();
        });
        el.addEventListener('keydown', (e) => {
            const sel = window.getSelection();
            const li = sel.anchorNode && (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement)?.closest('li');
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openLinkDialog(el); return; }
            if (e.key === 'Enter' && !e.shiftKey && li && isEmptyEl(li)) {
                // Pusty element na końcu → wyjście z listy do nowego akapitu.
                e.preventDefault();
                li.remove();
                read();
                const p = block('paragraph');
                if (!b.attrs.items.some((i) => textOf(i))) replaceBlock(b.id, [p]);
                else insertBlocks([p], { afterId: b.id });
                focusBlock(p.id, 'start');
                return;
            }
            if (e.key === 'Backspace' && li === el.firstElementChild && caretEdge(li, true)) {
                if (el.children.length === 1 && isEmptyEl(li)) { e.preventDefault(); replaceBlock(b.id, [block('paragraph')]); return; }
                if (caretEdge(el, true)) { e.preventDefault(); transform(b, 'paragraph'); }
                return;
            }
            if (e.key === 'ArrowUp' && caretEdge(el, true)) { const all = editablesIn(); const p = all[all.indexOf(el) - 1]; if (p) { e.preventDefault(); placeCaret(p, false); } }
            if (e.key === 'ArrowDown' && caretEdge(el, false)) { const all = editablesIn(); const n = all[all.indexOf(el) + 1]; if (n) { e.preventDefault(); placeCaret(n, true); } }
        });
        return el;
    }

    function mediaPlaceholder({ iconName, title, desc, accept, multiple = false, library = true, onFiles, onLibrary, onUrl }) {
        const fileInput = h('input', { type: 'file', accept, multiple, class: 'be-sr-only', tabindex: '-1', 'aria-hidden': 'true' });
        const urlInput = h('input', { type: 'url', class: 'be-input', placeholder: 'https://…', 'aria-label': 'Adres URL' });
        const urlRow = h('form', { class: 'be-url-row', hidden: true, onSubmit: (e) => { e.preventDefault(); if (urlInput.value.trim()) onUrl(urlInput.value.trim()); } },
            urlInput, h('button', { type: 'submit', class: 'be-btn be-btn--primary' }, 'Wstaw'));
        fileInput.addEventListener('change', async () => { if (fileInput.files.length) await onFiles([...fileInput.files]); });
        const zone = h('div', { class: 'be-placeholder' },
            h('div', { class: 'be-placeholder-title' }, icon(iconName), ' ', title),
            h('p', {}, desc),
            h('div', { class: 'be-placeholder-actions' },
                h('button', { type: 'button', class: 'be-btn be-btn--primary', onClick: () => fileInput.click() }, icon('upload'), ' Prześlij'),
                library ? h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: onLibrary }, icon('photo-film'), ' Biblioteka mediów') : null,
                onUrl ? h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: () => { urlRow.hidden = false; urlInput.focus(); } }, icon('link'), ' Z adresu URL') : null),
            urlRow, fileInput);
        // Upuszczanie plików na pole.
        zone.addEventListener('dragover', (e) => { if (e.dataTransfer.types.includes('Files')) { e.preventDefault(); e.stopPropagation(); zone.classList.add('is-dragover'); } });
        zone.addEventListener('dragleave', () => zone.classList.remove('is-dragover'));
        zone.addEventListener('drop', async (e) => { if (!e.dataTransfer.files.length) return; e.preventDefault(); e.stopPropagation(); zone.classList.remove('is-dragover'); await onFiles([...e.dataTransfer.files]); });
        return zone;
    }

    function imageEditor(b) {
        const a = b.attrs;
        if (!a.url) {
            return mediaPlaceholder({
                iconName: 'image', title: 'Obraz', desc: 'Prześlij plik, wybierz z biblioteki albo przeciągnij go tutaj.', accept: 'image/*',
                onFiles: async (files) => { const up = await uploadFiles(files.slice(0, 1)); if (up[0]) await setImageWithAlt(b, up[0].url, { alt: a.alt, decorative: a.decorative }); },
                onLibrary: async () => { const picked = await openMediaLibrary(); if (picked[0]) await setImageWithAlt(b, picked[0].url, { alt: a.alt || picked[0].alt || '', decorative: a.decorative }); },
                onUrl: async (url) => { if (safeUrl(url)) await setImageWithAlt(b, url, { alt: a.alt, decorative: a.decorative }); else announce('Nieprawidłowy adres obrazu'); },
            });
        }
        return h('figure', { class: `content-figure content-figure--${a.width}` },
            h('img', { src: a.url, alt: a.decorative ? '' : a.alt }),
            richField(b, 'caption', { tag: 'figcaption', placeholder: 'Dodaj podpis (opcjonalnie)', lineBreak: true, label: 'Podpis obrazu' }));
    }

    function galleryEditor(b) {
        const a = b.attrs;
        const add = (images) => addGalleryImages(b, images);
        if (!a.images.length) {
            return mediaPlaceholder({
                iconName: 'images', title: 'Galeria', desc: 'Wybierz kilka zdjęć z biblioteki albo prześlij nowe.', accept: 'image/*', multiple: true,
                onFiles: async (files) => add(await uploadFiles(files)),
                onLibrary: async () => add(await openMediaLibrary({ multiple: true })),
            });
        }
        return h('div', {},
            h('div', { class: 'content-gallery' + (a.columns !== 3 ? ' content-gallery--cols-' + a.columns : '') },
                ...a.images.map((img, i) => h('figure', { class: 'be-gallery-item' },
                    h('img', { src: img.url, alt: img.alt }),
                    img.caption ? h('figcaption', {}, img.caption) : null,
                    h('button', { type: 'button', class: 'be-gallery-remove', 'aria-label': `Usuń zdjęcie ${i + 1}`, onClick: () => updateAttrs(b, { images: a.images.filter((_, j) => j !== i) }) }, icon('xmark'))))),
            h('button', { type: 'button', class: 'be-btn be-btn--secondary be-mt', onClick: async () => add(await openMediaLibrary({ multiple: true })) }, icon('plus'), ' Dodaj zdjęcia'));
    }

    function buttonsEditor(b) {
        const a = b.attrs;
        return h('p', { class: 'content-buttons ' + alignCls(a) },
            ...a.items.map((btn, i) => {
                const label = h('span', {
                    contenteditable: 'plaintext-only', 'data-be-editable': '', role: 'textbox', 'aria-label': `Tekst przycisku ${i + 1}`,
                    class: 'be-button-label', 'data-placeholder': 'Tekst przycisku',
                });
                label.textContent = btn.label;
                label.addEventListener('input', () => { typingHistory(); btn.label = label.textContent.replace(/\s+/g, ' '); markDirty(); });
                label.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
                label.addEventListener('focus', () => { S.buttonIndex = i; if (S.sidebarTab === 'block') renderSidebar(); });
                return h('span', { class: 'cta-button be-cta' + (btn.variant !== 'brand' ? ' cta-' + btn.variant : '') }, label);
            }),
            a.items.length < 6 ? h('button', { type: 'button', class: 'be-btn be-btn--icon be-btn--dark be-add-inline', 'aria-label': 'Dodaj przycisk', onClick: () => {
                updateAttrs(b, { items: [...a.items, { label: 'Przycisk', url: '', variant: 'brand', newTab: false }] });
                S.buttonIndex = a.items.length - 1;
                renderSidebar();
                // Przycisk „Dodaj” znika przy przerysowaniu bloku — fokus przechodzi na napis nowego przycisku, który i tak trzeba zmienić.
                const labels = wrapperOf(b.id)?.querySelectorAll('.be-button-label');
                if (labels?.length) placeCaret(labels[labels.length - 1], false);
            } }, icon('plus')) : null);
    }

    function detailsEditor(b) {
        const summary = h('div', { class: 'be-summary', contenteditable: 'plaintext-only', 'data-be-editable': '', role: 'textbox', 'aria-label': 'Tytuł rozwijanej sekcji', 'data-placeholder': 'Tytuł sekcji, np. pytanie' });
        summary.textContent = b.attrs.summary;
        summary.classList.toggle('is-empty', !b.attrs.summary);
        summary.addEventListener('input', () => { typingHistory(); b.attrs.summary = summary.textContent.replace(/\s+/g, ' ').trim(); summary.classList.toggle('is-empty', !b.attrs.summary); markDirty(); });
        summary.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); const first = b.inner[0]; if (first) focusBlock(first.id, 'start'); } });
        return h('div', { class: 'content-details be-details' }, summary, h('div', { class: 'content-details-body' }, innerList(b)));
    }

    // Jednowierszowe pole edytowane w miejscu (nazwa zakładki, pytanie, nagłówek bloku) — bez formatowania.
    function plainEditable(value, { tag = 'div', cls = '', label, placeholder, onInput, onEnter }) {
        const el = h(tag, { class: (cls + ' be-plain').trim(), contenteditable: 'plaintext-only', 'data-be-editable': '', role: 'textbox', 'aria-label': label, 'data-placeholder': placeholder || '' });
        el.textContent = value || '';
        el.classList.toggle('is-empty', !value);
        el.addEventListener('input', () => {
            typingHistory();
            const v = el.textContent.replace(/\s+/g, ' ').trim();
            onInput(v);
            el.classList.toggle('is-empty', !v);
            markDirty();
            scheduleWarnings();
        });
        el.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); onEnter?.(); } });
        el.addEventListener('paste', (e) => { e.preventDefault(); document.execCommand('insertText', false, e.clipboardData.getData('text/plain').replace(/\s+/g, ' ')); });
        return el;
    }
    // Pole z odnośnikami i pogrubieniem w elemencie listy (odpowiedź w FAQ): Enter łamie wiersz, Ctrl+K — odnośnik.
    function inlineRich(value, { cls = '', label, placeholder, onInput }) {
        const el = h('div', { class: (cls + ' be-rich').trim(), contenteditable: 'true', 'data-be-editable': '', role: 'textbox', 'aria-multiline': 'true', 'aria-label': label, 'data-placeholder': placeholder || '' });
        el.innerHTML = value || '';
        const sync = () => el.classList.toggle('is-empty', isEmptyEl(el));
        sync();
        el.addEventListener('input', () => { typingHistory(); onInput(el.innerHTML.replace(/(<br\s*\/?>\s*)+$/i, '')); sync(); markDirty(); scheduleWarnings(); });
        el.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); document.execCommand('insertLineBreak'); }
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openLinkDialog(el); }
        });
        el.addEventListener('paste', (e) => { e.preventDefault(); document.execCommand('insertText', false, e.clipboardData.getData('text/plain')); });
        return el;
    }
    function openBlockSettings(b) {
        S.sidebarOpen = true; S.sidebarTab = 'block';
        selectBlock(b.id);
        renderSidebar(); updateTopbar();
        sidebar.querySelector('.be-side-section h3')?.focus();
    }

    function tabEditor(b) {
        const r = find(b.id);
        const n = r ? r.index + 1 : 1;
        const level = r?.parent?.attrs.level || 2;
        return h('section', { class: 'content-tab be-tab-edit' },
            plainEditable(b.attrs.label, {
                tag: 'h' + level, cls: 'content-tab-title', label: 'Nazwa zakładki ' + n, placeholder: 'Nazwa zakładki, np. „Program”',
                onInput: (v) => { b.attrs.label = v; }, onEnter: () => { const first = b.inner[0]; if (first) focusBlock(first.id, 'start'); },
            }),
            h('div', { class: 'content-tab-body' }, innerList(b)));
    }

    function faqEditor(b) {
        const a = b.attrs;
        const items = a.items.map((it, i) => {
            const answer = inlineRich(it.a, { cls: 'be-faq-answer', label: `Odpowiedź na pytanie ${i + 1}`, placeholder: 'Odpowiedź (Enter = nowy wiersz, pusta linia = nowy akapit)', onInput: (v) => { it.a = v; } });
            return h('div', { class: 'content-details be-details' },
                plainEditable(it.q, { cls: 'be-summary', label: `Pytanie ${i + 1}`, placeholder: 'Pytanie', onInput: (v) => { it.q = v; }, onEnter: () => answer.focus() }),
                h('div', { class: 'content-details-body' }, answer));
        });
        return h('div', { class: 'content-faq' },
            plainEditable(a.title, { tag: 'h' + a.level, cls: 'content-faq-title', label: 'Nagłówek sekcji pytań (opcjonalnie)', placeholder: 'Nagłówek sekcji (opcjonalnie)', onInput: (v) => { a.title = v; } }),
            ...items,
            a.items.length < 50 ? h('button', { type: 'button', class: 'be-btn be-btn--secondary be-mt', onClick: () => {
                updateAttrs(b, { items: [...a.items, { q: '', a: '' }] });
                [...(wrapperOf(b.id)?.querySelectorAll('.be-summary') || [])].pop()?.focus();
                announce('Dodano pytanie ' + b.attrs.items.length);
            } }, icon('plus'), ' Dodaj pytanie') : null);
    }

    function ctaEditor(b) {
        const a = b.attrs;
        return h('div', { class: `content-cta content-cta--${a.tone}` },
            plainEditable(a.title, { tag: 'h' + a.level, cls: 'content-cta-title', label: 'Nagłówek wezwania', placeholder: 'Nagłówek, np. „Dołącz do wolontariatu”', onInput: (v) => { a.title = v; } }),
            richField(b, 'text', { tag: 'p', class: 'content-cta-text', placeholder: 'Jedno, dwa zdania: co zyska osoba, która kliknie przycisk', lineBreak: true, mergeable: false, label: 'Tekst wezwania' }),
            h('p', { class: 'content-cta-action' }, h('span', { class: 'cta-button' },
                plainEditable(a.label, { tag: 'span', cls: 'be-cta-label', label: 'Tekst przycisku', placeholder: 'Tekst przycisku', onInput: (v) => { a.label = v; } }))),
            a.label && !a.url ? h('p', { class: 'be-help' }, h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: () => openBlockSettings(b) }, icon('link'), ' Ustaw adres przycisku')) : null);
    }

    // Osoby i karty edytuje się w panelu „Blok” (dane w polach), a płótno pokazuje wynik jak na stronie.
    function emptyTyped(b, iconName, title, text) {
        return h('div', { class: 'be-placeholder' }, h('div', { class: 'be-placeholder-title' }, icon(iconName), ' ' + title), h('p', {}, text),
            h('button', { type: 'button', class: 'be-btn be-btn--primary', onClick: () => openBlockSettings(b) }, icon('sliders'), ' Uzupełnij w panelu'));
    }
    function peoplePreview(b) {
        const a = b.attrs;
        const named = a.items.filter((p) => p.name.trim());
        if (!named.length) return emptyTyped(b, 'users', BLOCKS.people.title, 'Wpisz dane osób w panelu po prawej. Na stronie pojawią się osoby z imieniem i nazwiskiem.');
        return h('ul', { class: `content-people content-people--cols-${a.columns}`, role: 'list' }, ...named.map((p) => h('li', { class: 'content-person' },
            p.photo ? h('img', { class: 'content-person-photo', src: p.photo, alt: '' }) : null,
            h('div', { class: 'content-person-body' },
                h('h' + a.level, { class: 'content-person-name' }, p.name),
                p.role ? h('p', { class: 'content-person-role' }, p.role) : null,
                p.bio ? h('p', { class: 'content-person-bio' }, p.bio) : null,
                p.email || p.phone ? h('p', { class: 'content-person-contact' }, p.email || null, p.email && p.phone ? h('br', {}) : null, p.phone || null) : null))));
    }
    // Piktogramy dostępności: katalog z serwera (App\Support\AccessibilityPictograms::catalog()).
    const PICTOGRAMS = config.pictograms || [];
    const pictogramName = (it) => (it.label || '').trim() || (PICTOGRAMS.find((p) => p.key === it.key) || {}).name || it.key;
    const PICTOGRAM_PX = { small: 32, medium: 48, large: 64 };
    function pictogramsPreview(b) {
        const a = b.attrs;
        const items = a.items.filter((it) => PICTOGRAMS.some((p) => p.key === it.key));
        if (!items.length) return emptyTyped(b, 'universal-access', BLOCKS.pictograms.title, 'Zaznacz piktogramy w panelu po prawej. Każdy ma nazwę, którą odczyta czytnik ekranu.');
        const px = PICTOGRAM_PX[a.size] || 48;
        return h('div', { class: `content-pictograms content-pictograms--${a.size}` + (a.labels ? '' : ' content-pictograms--icons') },
            a.title.trim() ? h('h' + a.level, { class: 'content-pictograms-title' }, a.title) : null,
            h('ul', { class: 'content-pictograms-list', role: 'list' }, ...items.map((it) => h('li', { class: 'content-pictogram' },
                h('img', { class: 'content-pictogram-image', src: (PICTOGRAMS.find((p) => p.key === it.key) || {}).url, alt: a.labels ? '' : pictogramName(it), width: px, height: px }),
                a.labels ? h('span', { class: 'content-pictogram-label' }, pictogramName(it)) : null))));
    }
    function cardsPreview(b) {
        const a = b.attrs;
        const titled = a.items.filter((c) => c.title.trim());
        if (!titled.length) return emptyTyped(b, 'table-cells', BLOCKS.cards.title, 'Wpisz tytuły, opisy i adresy kart w panelu po prawej. Karta bez tytułu nie pojawi się na stronie.');
        return h('ul', { class: `content-cards content-cards--cols-${a.columns}`, role: 'list' }, ...titled.map((c) => h('li', { class: 'content-card' },
            h('div', { class: 'content-card-body' },
                h('h' + a.level, { class: 'content-card-title' }, c.url ? h('span', { class: 'content-card-link' }, c.title) : c.title),
                c.text ? h('p', { class: 'content-card-text' }, c.text) : null),
            c.image ? h('img', { class: 'content-card-image', src: c.image, alt: '' }) : null)));
    }

    function logosPreview(b) {
        const a = b.attrs;
        const named = a.items.filter((l) => l.name.trim());
        if (!named.length) return emptyTyped(b, 'handshake', BLOCKS.logos.title, 'Dodaj logo i nazwę każdej organizacji w panelu po prawej. Nazwa to tekst alternatywny — logo bez nazwy nie pojawi się na stronie.');
        return h('div', { class: 'content-logos' },
            a.title.trim() ? h('h' + a.level, { class: 'content-logos-title' }, a.title) : null,
            h('ul', { class: `content-logos-list content-logos--cols-${a.columns}`, role: 'list' }, ...named.map((l) => h('li', { class: 'content-logo' },
                l.image ? h('img', { class: 'content-logo-image', src: l.image, alt: l.name }) : h('span', { class: 'content-logo-name' }, l.name)))));
    }
    function statsPreview(b) {
        const a = b.attrs;
        const filled = a.items.filter((x) => x.value.trim());
        if (!filled.length) return emptyTyped(b, 'chart-simple', BLOCKS.stats.title, 'Wpisz wartości i podpisy w panelu po prawej, np. „1200” i „osób na szkoleniach”.');
        return h('div', { class: 'content-stats' },
            a.title.trim() ? h('h' + a.level, { class: 'content-stats-title' }, a.title) : null,
            h('dl', { class: `content-stats-list content-stats--cols-${a.columns}` }, ...filled.map((x) => h('div', { class: 'content-stat' },
                h('dt', { class: 'content-stat-label' }, x.label || x.value), h('dd', { class: 'content-stat-value' }, x.value)))));
    }
    function stepsPreview(b) {
        const a = b.attrs;
        const titled = a.items.filter((x) => x.title.trim());
        if (!titled.length) return emptyTyped(b, 'list-ol', BLOCKS.steps.title, 'Wpisz tytuły i opisy kroków w panelu po prawej. Numery dodają się same.');
        return h('ol', { class: 'content-steps' }, ...titled.map((x) => h('li', { class: 'content-step' },
            h('h' + a.level, { class: 'content-step-title' }, x.title), x.text ? h('p', { class: 'content-step-text' }, x.text) : null)));
    }
    function checklistPreview(b) {
        const a = b.attrs;
        const items = a.items.filter((x) => x.trim());
        if (!items.length) return emptyTyped(b, 'list-check', BLOCKS.checklist.title, 'Wpisz punkty listy w panelu po prawej.');
        return h('div', { class: 'content-checklist' },
            a.title.trim() ? h('h' + a.level, { class: 'content-checklist-title' }, a.title) : null,
            h('ul', { class: 'content-checklist-list', role: 'list' }, ...items.map((x) => h('li', {}, x))));
    }
    function timelinePreview(b) {
        const a = b.attrs;
        const titled = a.items.filter((t) => t.title.trim());
        if (!titled.length) return emptyTyped(b, 'timeline', BLOCKS.timeline.title, 'Wpisz daty, tytuły i opisy etapów w panelu po prawej. Etap bez tytułu nie pojawi się na stronie.');
        return h('ol', { class: 'content-timeline', role: 'list' }, ...titled.map((t) => h('li', { class: 'content-timeline-item' },
            t.date ? h('p', { class: 'content-timeline-date' }, t.date) : null,
            h('h' + a.level, { class: 'content-timeline-title' }, t.title),
            t.text ? h('p', { class: 'content-timeline-text' }, t.text) : null)));
    }

    function tableEditor(b) {
        const a = b.attrs;
        const cell = (r, c) => {
            const isHead = (a.headerRow && r === 0) || (a.headerColumn && c === 0);
            const el = h(isHead ? 'th' : 'td', {
                contenteditable: 'true', 'data-be-editable': '', role: 'textbox', class: 'be-rich',
                'aria-label': `Wiersz ${r + 1}, kolumna ${c + 1}`, scope: isHead ? (a.headerRow && r === 0 ? 'col' : 'row') : null,
            });
            el.innerHTML = a.rows[r][c] || '';
            el.addEventListener('input', () => { typingHistory(); a.rows[r][c] = el.innerHTML.replace(/(<br\s*\/?>\s*)+$/i, ''); markDirty(); });
            el.addEventListener('focus', () => { S.tableCell = { id: b.id, r, c }; });
            el.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); document.execCommand('insertLineBreak'); }
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openLinkDialog(el); }
            });
            el.addEventListener('paste', (e) => { e.preventDefault(); document.execCommand('insertText', false, e.clipboardData.getData('text/plain')); });
            return el;
        };
        const rows = a.rows.map((row, r) => h('tr', {}, ...row.map((_, c) => cell(r, c))));
        return h('div', { class: 'be-table-wrap' },
            h('table', {},
                a.caption ? h('caption', {}, a.caption) : null,
                a.headerRow ? h('thead', {}, rows[0]) : null,
                h('tbody', {}, ...(a.headerRow ? rows.slice(1) : rows))));
    }

    function embedEditor(b) {
        const a = b.attrs;
        if (!a.url) {
            const input = h('input', { type: 'url', class: 'be-input', placeholder: 'https://www.youtube.com/watch?v=…', 'aria-label': 'Adres filmu' });
            return h('form', { class: 'be-placeholder', onSubmit: (e) => { e.preventDefault(); const url = input.value.trim(); if (!embedSrc(url)) { announce('Obsługiwane są adresy YouTube i Vimeo'); input.setAttribute('aria-invalid', 'true'); return; } updateAttrs(b, { url }); } },
                h('div', { class: 'be-placeholder-title' }, icon('circle-play'), ' Film'),
                h('p', {}, 'Wklej adres filmu z YouTube lub Vimeo. Pamiętaj o napisach — wymaga ich WCAG.'),
                h('div', { class: 'be-url-row' }, input, h('button', { type: 'submit', class: 'be-btn be-btn--primary' }, 'Osadź')));
        }
        const src = embedSrc(a.url);
        return h('figure', { class: 'content-embed' },
            src ? h('div', { class: 'content-embed-frame' }, h('iframe', { src, title: a.title || 'Osadzony film', loading: 'lazy', tabindex: '-1' }), h('div', { class: 'be-embed-overlay', 'aria-hidden': 'true' }))
                : h('p', { class: 'be-muted' }, 'Nieobsługiwany adres: ', a.url),
            richField(b, 'caption', { tag: 'figcaption', placeholder: 'Dodaj podpis (opcjonalnie)', lineBreak: true, label: 'Podpis filmu' }));
    }

    // Podgląd w edytorze: numer widoczny od razu (na stronie jest ukryty za przyciskiem); treść ustawia się w panelu bocznym.
    function phoneEditor(b) {
        const a = b.attrs;
        return h('div', { class: 'phone-reveal is-open' },
            h('span', { class: 'phone-reveal-icon', 'aria-hidden': 'true' }, icon('phone')),
            h('div', { class: 'phone-reveal-body' },
                a.label ? h('p', { class: 'phone-reveal-label' }, a.label) : null,
                h('p', { class: 'phone-reveal-number' }, a.number || 'Wpisz numer w panelu po prawej'),
                a.note ? h('p', { class: 'phone-reveal-note' }, a.note) : null,
                h('p', { class: 'be-help' }, 'Na stronie numer pojawi się po najechaniu, ustawieniu fokusu albo kliknięciu przycisku „Pokaż numer telefonu”.')));
    }

    function fileEditor(b) {
        const a = b.attrs;
        if (!a.url) {
            return mediaPlaceholder({
                iconName: 'file-arrow-down', title: 'Plik do pobrania', desc: 'Prześlij dokument (PDF, DOCX, XLSX…) albo wklej jego adres.', accept: '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.ods,.odp,.zip',
                library: false,
                onFiles: async (files) => { const up = await uploadFiles(files.slice(0, 1)); if (up[0]) updateAttrs(b, { url: up[0].url, label: a.label || up[0].name.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ') }); },
                onUrl: (url) => { if (safeUrl(url)) updateAttrs(b, { url }); },
            });
        }
        const ext = ((a.url.split('?')[0].match(/\.([a-z0-9]{2,5})$/i) || [])[1] || '').toUpperCase();
        const label = h('span', { contenteditable: 'plaintext-only', 'data-be-editable': '', role: 'textbox', 'aria-label': 'Nazwa pliku', 'data-placeholder': 'Nazwa pliku', class: 'be-file-label' });
        label.textContent = a.label;
        label.addEventListener('input', () => { typingHistory(); a.label = label.textContent.replace(/\s+/g, ' ').trim(); markDirty(); });
        label.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
        return h('p', { class: 'content-file' }, h('span', { class: 'be-file-link' }, icon('file-arrow-down'), ' ', label, ext ? h('span', { class: 'content-file-meta' }, ` (${ext})`) : null),
            a.description ? h('span', { class: 'content-file-desc' }, a.description) : null);
    }

    function bannerEditor(b) {
        const a = b.attrs;
        const title = h('span', { contenteditable: 'plaintext-only', 'data-be-editable': '', role: 'textbox', 'aria-label': 'Tytuł banera', 'data-placeholder': 'Tytuł sekcji, np. Nasze media społecznościowe', class: 'be-banner-title' });
        title.textContent = a.title;
        title.addEventListener('input', () => { typingHistory(); a.title = title.textContent.replace(/\s+/g, ' ').trim(); markDirty(); scheduleWarnings(); });
        title.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
        title.addEventListener('paste', (e) => { e.preventDefault(); document.execCommand('insertText', false, e.clipboardData.getData('text/plain').replace(/\s+/g, ' ')); });
        const media = a.url
            ? [h('div', { class: 'content-banner-media' }, h('img', { src: a.url, alt: '' })), bannerLines()]
            : [h('div', { class: 'be-banner-pick' }, mediaPlaceholder({
                iconName: 'image', title: 'Grafika banera', desc: 'Opcjonalnie: prześlij grafikę albo wybierz ją z biblioteki.', accept: 'image/*',
                onFiles: async (files) => { const up = await uploadFiles(files.slice(0, 1)); if (up[0]) updateAttrs(find(b.id).block, { url: up[0].url }); },
                onLibrary: async () => { const picked = await openMediaLibrary(); if (picked[0]) updateAttrs(find(b.id).block, { url: picked[0].url }); },
                onUrl: (url) => { if (safeUrl(url)) updateAttrs(find(b.id).block, { url }); else announce('Nieprawidłowy adres obrazu'); },
            }))];
        return h('div', { class: `content-banner content-banner--${a.size} content-banner--${a.tone}` + (a.url ? '' : ' content-banner--no-media') },
            ...media, h('div', { class: 'content-banner-title' }, title));
    }

    // Zalecane wymiary banerów (jak w app.css): graficzny 1200 × 120 px (10:1), grafika banera sekcji 1200 × 240 px.
    const BANNER_SIZE_HINT = 'Zalecany rozmiar: 1200 × 120 px (proporcje 10:1), a dla ostrości na ekranach o dużej gęstości 2400 × 240 px. Ważny tekst trzymaj z dala od krawędzi.';
    const SECTION_BANNER_HINT = 'Zalecana grafika: 1200 × 240 px. Baner ma stałą wysokość, więc grafika jest kadrowana do swojej części — nie umieszczaj na niej tekstu.';
    const imageSize = (url) => new Promise((resolve) => {
        const img = new Image();
        img.onload = () => resolve({ width: img.naturalWidth, height: img.naturalHeight });
        img.onerror = () => resolve({ width: 0, height: 0 });
        img.src = url;
    });

    // Grafika z tekstem: opis alternatywny jest obowiązkowy (przepisany tekst z grafiki) — bez opcji „dekoracyjna”.
    async function setImageBanner(b, url, alt = '') {
        let cur = find(b.id)?.block;
        if (!cur) return;
        updateAttrs(cur, { url, alt: alt || cur.attrs.alt || '', ...(await imageSize(url)) });
        scheduleWarnings();
        const r = await promptAltText({ url, alt: alt || cur.attrs.alt || '', allowDecorative: false });
        cur = find(b.id)?.block;
        if (!cur) return;
        if (r && typeof r === 'object') { updateAttrs(cur, { alt: r.alt }); announce('Zapisano tekst z grafiki'); } else announce('Pominięto opis — uwaga dostępności pozostaje na liście.');
        selectBlock(cur.id, { focusWrapper: true });
    }

    function imageBannerEditor(b) {
        const a = b.attrs;
        if (!a.url) {
            return mediaPlaceholder({
                iconName: 'rectangle-ad', title: 'Baner graficzny', desc: 'Prześlij grafikę banera, wybierz ją z biblioteki albo przeciągnij tutaj. Potem przepisz tekst z grafiki i dodaj adres. ' + BANNER_SIZE_HINT, accept: 'image/*',
                onFiles: async (files) => { const up = await uploadFiles(files.slice(0, 1)); if (up[0]) await setImageBanner(b, up[0].url); },
                onLibrary: async () => { const picked = await openMediaLibrary(); if (picked[0]) await setImageBanner(b, picked[0].url, picked[0].alt || ''); },
                onUrl: async (url) => { if (safeUrl(url)) await setImageBanner(b, url); else announce('Nieprawidłowy adres obrazu'); },
            });
        }
        const img = h('img', { src: a.url, alt: a.alt, width: a.width || null, height: a.height || null });
        // Starsze banery bez zapisanych wymiarów — uzupełniamy je po wczytaniu grafiki (zapiszą się przy następnym zapisie).
        if (!a.width) img.addEventListener('load', () => { a.width = img.naturalWidth; a.height = img.naturalHeight; scheduleWarnings(); }, { once: true });
        return h('div', { class: 'content-imagebanner' }, img);
    }

    function bannerLines() {
        const ns = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(ns, 'svg');
        svg.setAttribute('class', 'content-banner-lines');
        svg.setAttribute('viewBox', '0 0 45 100');
        svg.setAttribute('preserveAspectRatio', 'none');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');
        [[36, 6], [44, 14]].forEach(([x1, x2]) => {
            const line = document.createElementNS(ns, 'line');
            line.setAttribute('x1', x1); line.setAttribute('y1', 0); line.setAttribute('x2', x2); line.setAttribute('y2', 100);
            svg.appendChild(line);
        });
        return svg;
    }

    function htmlEditor(b) {
        let preview = false;
        const box = h('div', { class: 'be-html' });
        const draw = () => {
            const code = h('textarea', { class: 'be-code', 'aria-label': 'Kod HTML', spellcheck: 'false', rows: String(Math.min(24, Math.max(4, (b.attrs.html.match(/\n/g) || []).length + 2))) });
            code.value = b.attrs.html;
            code.addEventListener('input', () => { typingHistory(); b.attrs.html = code.value; markDirty(); });
            box.replaceChildren(
                h('div', { class: 'be-html-bar' },
                    h('div', { class: 'be-tabs', role: 'tablist', 'aria-label': 'Tryb bloku HTML' },
                        h('button', { type: 'button', role: 'tab', class: 'be-tab', 'aria-selected': String(!preview), onClick: () => { preview = false; draw(); } }, 'Kod'),
                        h('button', { type: 'button', role: 'tab', class: 'be-tab', 'aria-selected': String(preview), onClick: () => { preview = true; draw(); } }, 'Podgląd')),
                    h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => convertHtmlBlock(b) }, icon('wand-magic-sparkles'), ' Przekształć w bloki')),
                preview ? htmlPreview(b.attrs.html) : code);
        };
        draw();
        return box;
    }

    // Podgląd HTML-a bloku „Własny HTML”. Gdy zawiera shortcode'y, renderuje je
    // serwer (ten sam ShortcodeParser co na stronie). Skrypty i obsługa zdarzeń są
    // usuwane, a odnośniki i formularze w podglądzie nie działają.
    let htmlPreviewCache = { html: null, promise: null };
    function htmlPreview(html) {
        const box = h('div', { class: 'be-html-preview', role: 'region', 'aria-label': 'Podgląd HTML' });
        box.addEventListener('click', (e) => { if (e.target.closest('a, button')) e.preventDefault(); });
        box.addEventListener('submit', (e) => e.preventDefault(), true);
        if (!SHORTCODE_DETECT.test(html || '')) { box.append(sanitizePreview(html)); return box; }
        box.append(h('p', { class: 'be-muted' }, 'Wczytywanie podglądu modułów…'));
        if (htmlPreviewCache.html !== html) {
            htmlPreviewCache = { html, promise: postJson(config.urls.shortcode, { html }).then((j) => j.html || '') };
            htmlPreviewCache.promise.catch(() => { htmlPreviewCache = { html: null, promise: null }; });
        }
        htmlPreviewCache.promise
            .then((out) => box.replaceChildren(sanitizePreview(out)))
            .catch((e) => box.replaceChildren(h('p', { class: 'be-error', role: 'alert' }, 'Nie udało się wyrenderować shortcode’ów: ' + e.message), sanitizePreview(html)));
        return box;
    }

    // Blok „Shortcode” z podglądem na żywo (nieaktywnym — tylko do oglądania).
    const shortcodePreviewCache = new Map();
    function fetchShortcodePreview(code) {
        if (!shortcodePreviewCache.has(code)) {
            const p = postJson(config.urls.shortcode, { code, page_id: config.subpages?.contextPage || null }).then((j) => j.html || '');
            p.catch(() => shortcodePreviewCache.delete(code));
            shortcodePreviewCache.set(code, p);
        }
        return shortcodePreviewCache.get(code);
    }
    // Rodzaj modułu po prefiksie shortcode'u: [etykieta, ikona, gdzie się go edytuje].
    const SC_KINDS = [
        ...(MB.kinds || []).map((k) => [new RegExp(k.re), k.label, k.icon || 'puzzle-piece', k.where || 'module']),
        [/^\[formularz:/, 'Formularz', 'rectangle-list', 'module Formularze'],
        [/^\[kafelki-zestaw:/, 'Zestaw kafelków', 'grip', 'kreatorze kafelków (przycisk „Edytuj zestaw”)'],
        [/^\[kafelki:/, 'Siatka kafelków', 'table-cells-large', 'stronie typu „Siatka kafelków”'],
        [/^\[blok:/, 'Blok z kreatora', 'cubes', 'kreatorze bloków (przycisk „Edytuj blok”)'],
        [/^\[pasek:/, 'Pasek FEER', 'grip-lines', 'module FEER Paski'],
        [/^\[banery:/, 'Zestaw banerów (strefa)', 'layer-group', 'module Banery'],
        [/^\[baner:/, 'Baner z modułu', 'rectangle-ad', 'module Banery'],
        [/^\[materialy/, 'Materiały edukacyjne', 'book-open', 'module Materiały edukacyjne'],
        [/^\[faq/, 'FAQ z modułu', 'circle-question', 'module FAQ'],
        [/^\[klauzule-rodo/, 'Lista', 'list', 'SZO (klauzule RODO)'],
        [/^\[nabory\]/, 'Lista', 'list', 'module Nabory'],
        [/^\[zapytania-ofertowe\]/, 'Lista', 'list', 'module Zapytania ofertowe'],
    ];

    // Dlaczego moduł nic nie pokazuje — podpowiedź zależna od rodzaju.
    const emptyMessage = (code) => {
        const mk = (MB.kinds || []).find((k) => k.empty && new RegExp(k.re).test(code));
        if (mk) return mk.empty;
        if (/^\[kafelki:/.test(code)) return 'Siatka kafelków nic nie pokazuje — strona-siatka nie istnieje, nie jest opublikowana albo nie ma kafelków z nazwą i adresem.';
        if (/^\[kafelki-zestaw:/.test(code)) return 'Zestaw kafelków jest pusty albo został usunięty — otwórz „Edytuj zestaw” lub wybierz inny.';
        if (/^\[formularz:/.test(code)) return 'Formularz nie istnieje albo jest wyłączony — sprawdź go w module Formularze.';
        if (/^\[blok:/.test(code)) return 'Blok z kreatora jest pusty albo został usunięty — otwórz „Edytuj blok” lub wybierz inny.';
        if (/^\[banery:/.test(code)) return 'Strefa nie ma teraz aktywnych banerów — dodaj je w module Banery albo sprawdź harmonogram.';
        if (/^\[baner:/.test(code)) return 'Baner jest wyłączony, poza harmonogramem albo nie istnieje.';
        return 'Moduł nic nie wyświetla — sprawdź, czy wskazany element istnieje i jest opublikowany.';
    };

    // Blok „Shortcode”: po wyborze — rodzaj i nazwa modułu, akcje „Edytuj” / „Zmień moduł” i podgląd;
    // bez modułu (albo po „Zmień moduł”) — wybór z listy, kreatory nowych elementów i kod wpisany ręcznie.
    function shortcodeEditor(b) {
        const root = h('div', { class: 'be-placeholder be-sc' });
        const uid = 'sc-' + b.id;
        let choosing = !b.attrs.code;
        const status = h('p', { id: uid + '-status', class: 'be-small be-sc-status', 'aria-live': 'polite' });
        const body = h('div', { class: 'be-sc-preview-body' });
        // inert: podgląd nie przyjmuje fokusu ani kliknięć i jest pomijany przez czytniki ekranu — stan opisuje komunikat.
        const preview = h('div', { class: 'be-sc-preview', hidden: true },
            h('p', { class: 'be-sc-preview-label', 'aria-hidden': 'true' }, icon('eye'), ' Podgląd'),
            h('div', { inert: true, 'aria-hidden': 'true' }, body));
        const showStatus = (msg, isError = false) => {
            status.replaceChildren(...(!msg ? [] : isError ? [icon('triangle-exclamation'), ' ' + msg] : [msg]));
            status.classList.toggle('be-error', isError);
        };
        let loaded = null;
        const load = async () => {
            const code = b.attrs.code || '';
            if (!code) { preview.hidden = true; showStatus(''); return; }
            if (!SHORTCODE_RE.test(code)) { preview.hidden = true; showStatus('Nieprawidłowy kod — wpisz go w nawiasach kwadratowych, np. [formularz:nazwa].', true); return; }
            if (loaded === code && !preview.hidden) return;
            showStatus('Wczytywanie podglądu…');
            let html;
            try { html = await fetchShortcodePreview(code); } catch (e) {
                if (b.attrs.code === code) { preview.hidden = true; showStatus('Nie udało się wczytać podglądu: ' + e.message, true); }
                return;
            }
            if (b.attrs.code !== code) return;
            const frag = sanitizePreview(html);
            const text = frag.textContent.replace(/\s+/g, ' ').trim();
            if (text === code) { preview.hidden = true; showStatus('Ten kod nie jest rozpoznawany — sprawdź nazwę albo wybierz moduł z listy.', true); return; }
            if (!text && !frag.querySelector('img, iframe, form, svg, video')) { preview.hidden = true; showStatus(emptyMessage(code), true); return; }
            body.replaceChildren(frag);
            moduleTip(preview, kindOf(code)[3]);
            preview.hidden = false;
            loaded = code;
            showStatus('');
        };
        // Lista modułów (jak menu „Wstaw” klasycznego edytora).
        const groups = [
            ['Formularze', (CI.forms || []).map((o) => ['[formularz:' + o.value + ']', o.label])],
            ['Zestawy kafelków', (CI.tileSets || []).map((o) => ['[kafelki-zestaw:' + o.value + ']', o.label])],
            ['Bloki wspólne', config.shared ? [] : (CI.sharedBlocks || []).map((o) => ['[blok:' + o.value + ']', o.label])],
            ['Bloki z kreatora', (CI.contentBlocks || []).filter((o) => o.type !== 'blocks').map((o) => ['[blok:' + o.value + ']', o.label])],
            ['Siatki kafelków', (CI.tilesGrids || []).map((o) => ['[kafelki:' + o.value + ']', o.label])],
            ['Paski FEER', (CI.bands || []).map((o) => ['[pasek:' + o.value + ']', o.label])],
            ['Strefy banerów', (CI.bannerZones || []).map((o) => ['[banery:' + o.value + ']', o.label + ' (' + o.count + ')'])],
            ['Banery z modułu', (CI.banners || []).map((o) => ['[baner:' + o.value + ']', o.label])],
            ...(MB.groups || []).map((g) => [g.label, (g.items || []).map((i) => [i.code, i.title])]),
            ['Listy', [['[klauzule-rodo]', 'Klauzule RODO'], ['[klauzule-rodo:en]', 'Klauzule RODO (wersje angielskie)'], ['[nabory]', 'Lista naborów'], ['[zapytania-ofertowe]', 'Zapytania ofertowe']]],
        ].filter(([, opts]) => opts.length);
        const nameOf = (code) => { for (const [, opts] of groups) { const o = opts.find(([v]) => v === code); if (o) return o[1]; } return null; };
        const sharedIdOf = (code) => { const m = code.match(/^\[blok:(\d+)\]$/); return m && (CI.sharedBlocks || []).some((x) => x.value === Number(m[1])) ? Number(m[1]) : null; };
        const kindOf = (code) => (sharedIdOf(code) ? [null, 'Blok wspólny', 'link', 'edytorze bloku wspólnego'] : SC_KINDS.find(([re]) => re.test(code)) || [null, 'Moduł', 'code', 'module, z którego pochodzi']);

        const setCode = (code, { focus = true } = {}) => {
            pushHistory();
            b.attrs.code = code.trim();
            markDirty();
            choosing = false;
            loaded = null;
            draw();
            load();
            const name = nameOf(b.attrs.code);
            announce('Wybrano moduł: ' + (name || b.attrs.code));
            if (focus) root.querySelector('[data-sc-change]')?.focus();
        };
        // Kreator nowego zestawu kafelków ('tileset') albo bloku (cta, accordion, callout, pricing); zapis wpisuje shortcode.
        const openNew = (kind, trigger) => {
            if (kind === 'tileset') {
                if (!window.TilesBuilder) return;
                window.TilesBuilder.open({ id: null, trigger, onSave: (set) => {
                    if (!(CI.tileSets ||= []).some((x) => x.value === set.id)) CI.tileSets.push({ value: set.id, label: set.name });
                    groups.find(([l]) => l === 'Zestawy kafelków')?.[1].push(['[kafelki-zestaw:' + set.id + ']', set.name]);
                    setCode('[kafelki-zestaw:' + set.id + ']');
                } });
                return;
            }
            if (!window.BlockBuilder) return;
            window.BlockBuilder.open({ type: kind, id: null, trigger, onSave: (nb) => {
                const label = ((CI.blockTypes || {})[nb.type] || nb.type) + ': ' + nb.name;
                if (!(CI.contentBlocks ||= []).some((x) => x.value === nb.id)) CI.contentBlocks.push({ value: nb.id, type: nb.type, label });
                groups.find(([l]) => l === 'Bloki z kreatora')?.[1].push(['[blok:' + nb.id + ']', label]);
                setCode('[blok:' + nb.id + ']');
            } });
        };
        const btn = (label, iconName, onClick, cls = 'be-btn--secondary', extra = {}) => h('button', { type: 'button', class: 'be-btn ' + cls, onClick: (e) => onClick(e.currentTarget), ...extra }, icon(iconName), ' ' + label);
        const editButton = (code) => {
            const ts = code.match(/^\[kafelki-zestaw:(\d+)\]$/);
            if (ts && window.TilesBuilder) return btn('Edytuj zestaw', 'pen', (t) => window.TilesBuilder.open({ id: Number(ts[1]), trigger: t, onSave: () => { shortcodePreviewCache.delete(code); loaded = null; load(); } }));
            // Blok wspólny edytuje się w edytorze blokowym (nowa karta); po powrocie podgląd się odświeża.
            const sid = sharedIdOf(code);
            if (sid && config.urls.sharedEdit) {
                return h('a', { href: config.urls.sharedEdit.replace(/\/0$/, '/' + sid), target: '_blank', rel: 'noopener', class: 'be-btn be-btn--secondary',
                    onClick: () => window.addEventListener('focus', () => { shortcodePreviewCache.delete(code); loaded = null; load(); }, { once: true }) },
                icon('pen'), ' Edytuj blok wspólny', h('span', { class: 'be-sr-only' }, ' (otwiera się w nowej karcie; zmiana obejmie wszystkie strony z tym blokiem)'));
            }
            const bm = code.match(/^\[blok:(\d+)\]$/);
            const cb = bm && (CI.contentBlocks || []).find((x) => x.value === Number(bm[1]) && x.type !== 'blocks');
            if (cb && window.BlockBuilder) return btn('Edytuj blok', 'pen', (t) => window.BlockBuilder.open({ type: cb.type, id: cb.value, trigger: t, onSave: () => { shortcodePreviewCache.delete(code); loaded = null; load(); } }));
            return null;
        };

        // Diagnoza z serwera (App\Support\ClassicInserts::diagnostics): adres edycji, szkic / pusty / wyłączony, statystyki banerów.
        const diagFor = (code) => (CI.diagnostics || {})[code] || null;
        const diagView = (code) => {
            const d = diagFor(code);
            if (!d) return null;
            const out = [];
            if (d.state === 'draft') out.push(h('p', { class: 'be-sc-diag be-sc-diag--warn' }, icon('triangle-exclamation'), ' Ta siatka jest szkicem — na stronie się nie pokaże, dopóki jej nie opublikujesz.'));
            else if (d.state === 'disabled' || d.state === 'empty') out.push(h('p', { class: 'be-sc-diag be-sc-diag--warn' }, icon('triangle-exclamation'), ' ' + (d.note || (d.state === 'disabled' ? 'Element jest wyłączony.' : 'Element jest pusty.'))));
            else if (d.note) out.push(h('p', { class: 'be-sc-diag' }, d.note));
            if (d.stats) {
                const ctr = d.stats.impressions > 0 ? (Math.round(d.stats.clicks / d.stats.impressions * 1000) / 10).toLocaleString('pl-PL') + '%' : '—';
                out.push(h('p', { class: 'be-sc-diag' }, icon('chart-simple'), ` Wyświetlenia: ${d.stats.impressions.toLocaleString('pl-PL')} · Kliknięcia: ${d.stats.clicks.toLocaleString('pl-PL')} · CTR: ${ctr}`));
            }
            const actions = [];
            if (d.publishUrl) {
                actions.push(btn('Opublikuj siatkę', 'upload', async (t) => {
                    t.disabled = true;
                    try {
                        const res = await postJson(d.publishUrl, {});
                        d.state = 'ok'; d.publishUrl = null;
                        shortcodePreviewCache.delete(code); loaded = null;
                        announce(res.message || 'Opublikowano');
                        draw(); load(); root.querySelector('[data-sc-change]')?.focus();
                    } catch (e) { t.disabled = false; announce('Nie udało się opublikować: ' + e.message); }
                }, 'be-btn--primary'));
            }
            if (d.editUrl) actions.push(h('a', { href: d.editUrl, target: '_blank', rel: 'noopener', class: 'be-btn be-btn--ghost' }, icon('arrow-up-right-from-square'), /^\[banery:/.test(code) ? ' Zarządzaj strefą' : ' Otwórz do edycji', h('span', { class: 'be-sr-only' }, ' (otwiera się w nowej karcie)')));
            if (actions.length) out.push(h('div', { class: 'be-sc-actions be-sc-diag-actions' }, ...actions));
            return out.length ? h('div', { class: 'be-sc-diagbox' }, ...out) : null;
        };

        const drawSummary = () => {
            const code = b.attrs.code;
            const [, kind, kindIcon] = kindOf(code);
            const name = nameOf(code) || diagFor(code)?.name || null;
            root.replaceChildren(
                h('div', { class: 'be-sc-head' },
                    h('span', { class: 'be-sc-icon', 'aria-hidden': 'true' }, icon(kindIcon)),
                    h('div', { class: 'be-sc-what' },
                        h('span', { class: 'be-sc-kind' }, kind),
                        h('strong', { class: 'be-sc-name' }, name || h('span', { class: 'be-mono' }, code)),
                        name ? h('span', { class: 'be-sc-code be-mono' }, code) : null),
                    h('div', { class: 'be-sc-actions' },
                        editButton(code),
                        btn('Zmień moduł', 'arrows-rotate', () => { choosing = true; draw(); root.querySelector('select, [data-sc-first]')?.focus(); }, 'be-btn--secondary', { 'data-sc-change': '' }))),
                // diagView() zwraca null, gdy dla kodu nie ma diagnozy (np. bloki modułów) — bez tego w bloku pojawiało się „null”.
                ...[diagView(code), status, preview].filter(Boolean));
        };

        const drawChooser = () => {
            const items = [];
            items.push(h('p', { class: 'be-placeholder-title' }, icon('puzzle-piece'), ' Moduł na stronie'));
            items.push(h('p', {}, 'Wstaw formularz, kafelki, pasek albo blok z kreatora — wybierz gotowy lub utwórz nowy.'));
            if (groups.length) {
                const pick = h('select', { id: uid + '-pick', class: 'be-input', 'data-sc-first': '' },
                    h('option', { value: '' }, '— wybierz z listy —'),
                    ...groups.map(([label, opts]) => h('optgroup', { label }, ...opts.map(([v, l]) => h('option', { value: v, selected: v === b.attrs.code ? true : null }, l)))));
                pick.addEventListener('change', () => { if (pick.value) setCode(pick.value); });
                items.push(h('div', { class: 'be-sc-section' }, h('label', { for: uid + '-pick', class: 'be-sc-label' }, 'Gotowy moduł'), pick));
            }
            const creators = [];
            if (window.TilesBuilder) creators.push(btn('Zestaw kafelków', 'plus', (t) => openNew('tileset', t)));
            if (window.BlockBuilder) (CI.newBlockTypes || []).forEach((bt) => creators.push(btn({ cta: 'Przyciski CTA', accordion: 'Akordeon', callout: 'Ramka informacyjna', pricing: 'Cennik' }[bt] || bt, 'plus', (t) => openNew(bt, t))));
            if (creators.length) {
                items.push(h('div', { class: 'be-sc-section', role: 'group', 'aria-labelledby': uid + '-new' },
                    h('p', { id: uid + '-new', class: 'be-sc-label' }, 'Albo utwórz nowy'),
                    h('div', { class: 'be-sc-creators' }, ...creators)));
            }
            const manual = h('input', { type: 'text', id: uid + '-code', class: 'be-input be-mono', value: b.attrs.code || '', placeholder: '[formularz:nazwa-formularza]', 'aria-describedby': uid + '-help ' + uid + '-status' });
            const manualForm = h('form', { class: 'be-url-row', onSubmit: (e) => {
                e.preventDefault();
                const code = manual.value.trim();
                if (!SHORTCODE_RE.test(code)) { manual.setAttribute('aria-invalid', 'true'); showStatus('Nieprawidłowy kod — wpisz go w nawiasach kwadratowych, np. [formularz:nazwa].', true); manual.focus(); return; }
                manual.removeAttribute('aria-invalid');
                setCode(code);
            } }, manual, h('button', { type: 'submit', class: 'be-btn be-btn--primary' }, 'Użyj kodu'));
            const details = h('details', { class: 'be-sc-manual' },
                h('summary', {}, 'Wpisz kod ręcznie'),
                h('label', { for: uid + '-code', class: 'be-sc-label' }, 'Kod shortcode'),
                manualForm,
                h('p', { id: uid + '-help', class: 'be-small' }, 'Np. [formularz:slug], [kafelki:slug], [kafelki-zestaw:ID], [blok:ID], [pasek:ID].'));
            if (b.attrs.code && !nameOf(b.attrs.code)) details.open = true;
            items.push(details, status);
            if (b.attrs.code) items.push(h('div', { class: 'be-sc-cancel' }, btn('Anuluj zmianę', 'xmark', () => { choosing = false; draw(); load(); root.querySelector('[data-sc-change]')?.focus(); }, 'be-btn--ghost')));
            root.replaceChildren(...items);
        };

        const draw = () => { root.classList.toggle('be-sc--choose', choosing); if (choosing) drawChooser(); else drawSummary(); };
        draw();
        if (!choosing) load();
        // Blok wstawiony jako „Nowy …” (np. „Nowa ramka informacyjna”) — od razu otwiera kreator.
        if (b.attrs.builder) {
            const kind = b.attrs.builder;
            delete b.attrs.builder;
            setTimeout(() => openNew(kind, root.querySelector('select, button')), 0);
        }
        return root;
    }

    // Bloki „Lista podstron” i „Lista aktualności”: opis ustawień i podgląd z serwera
    // (ten sam renderer co na stronie). Ustawienia są w panelu bocznym („Blok”).
    const pageTitle = (id) => (config.subpages?.pages || []).find((p) => p.id === Number(id))?.title || ('strona #' + id);
    const layoutLabel = (v) => (LIST_LAYOUTS.find(([k]) => k === v) || LIST_LAYOUTS[0])[1].toLowerCase();
    function subpagesSummary(a) {
        const src = a.manual && a.picked.length ? `wybrane strony (${a.picked.length})` : (a.source === 'page' && a.page ? 'podstrony strony „' + pageTitle(a.page) + '”' : 'podstrony tej strony');
        return [src, a.sort === 'alfabet' ? 'alfabetycznie' : 'kolejność z drzewa', Number(a.depth) === 2 ? 'dzieci i wnuki' : 'tylko dzieci', layoutLabel(a.layout)].join(' · ');
    }
    function newsSummary(a) {
        const cat = a.category ? (config.newsCategories || []).find((c) => c.id === Number(a.category))?.name : null;
        return [cat ? 'kategoria „' + cat + '”' : 'wszystkie kategorie', 'do ' + (Number(a.limit) || 5) + ' wpisów', a.sort === 'alfabet' ? 'alfabetycznie' : 'od najnowszych', layoutLabel(a.layout)].join(' · ');
    }
    const faqPreviewLater = debounce((id) => rerenderBlock(id), 700);
    function faqSummary(a) {
        const cats = (a.categories || []).filter(Boolean);
        return [cats.length ? (cats.length === 1 ? 'kategoria „' + cats[0] + '”' : 'kategorie: ' + cats.join(', ')) : 'wszystkie pytania',
            Number(a.limit) > 0 ? 'do ' + Number(a.limit) + ' pytań' : 'bez limitu', '„' + (String(a.title || '').trim() || 'Najczęstsze pytania') + '”'].join(' · ');
    }
    function materialsSummary(a) {
        return [a.group ? 'grupa „' + ((config.materialGroups || {})[a.group] || a.group) + '”' : 'wszystkie grupy', a.type ? ((config.materialTypes || {})[a.type] || a.type).toLowerCase() : 'wszystkie typy', 'do ' + (Number(a.limit) || 6) + ' kart'].join(' · ');
    }
    function linkListEditor(b, code, summary) {
        const def = BLOCKS[b.type];
        const status = h('p', { class: 'be-small be-sc-status', 'aria-live': 'polite' }, 'Wczytywanie podglądu…');
        const body = h('div', { class: 'be-sc-preview-body' });
        const preview = h('div', { class: 'be-sc-preview', hidden: true },
            h('p', { class: 'be-sc-preview-label', 'aria-hidden': 'true' }, icon('eye'), ' Podgląd'),
            h('div', { inert: true, 'aria-hidden': 'true' }, body));
        fetchShortcodePreview(code).then((html) => {
            const frag = sanitizePreview(html);
            if (!frag.textContent.trim()) {
                status.textContent = b.type === 'subpages'
                    ? 'Na razie nie ma opublikowanych podstron do pokazania — lista pojawi się sama, gdy się pojawią.'
                    : (b.type === 'materials' ? 'Brak opublikowanych materiałów dla tych ustawień — zmień grupę lub typ w panelu „Blok”.'
                        : (b.type === 'faqmodule' ? 'Brak opublikowanych pytań dla tych ustawień — dodaj je w Treści → FAQ albo zmień kategorie w panelu „Blok”.' : 'Na razie nie ma opublikowanych aktualności do pokazania.'));
                return;
            }
            body.replaceChildren(frag);
            moduleTip(preview, { subpages: 'podstronach (ustawienia listy w panelu „Blok”)', newslist: 'module Aktualności (ustawienia listy w panelu „Blok”)', materials: 'module Materiały edukacyjne (ustawienia listy w panelu „Blok”)', faqmodule: 'module FAQ (pytania w Treści → FAQ, ustawienia w panelu „Blok”)' }[b.type] || 'panelu „Blok”');
            preview.hidden = false;
            status.textContent = 'Podgląd poniżej — lista aktualizuje się sama przy wyświetlaniu strony.';
        }).catch((e) => { status.textContent = 'Nie udało się wczytać podglądu: ' + e.message; status.classList.add('be-error'); });
        return h('div', { class: 'be-placeholder be-placeholder--compact' },
            h('p', { class: 'be-placeholder-title' }, icon(def.icon), ' ' + def.title),
            h('p', { class: 'be-small' }, summary, ' — zmień w panelu „Blok”.'),
            status,
            preview);
    }

    // Ostatnie zaznaczenie w polu tekstowym — przyciski formatowania użyte
    // z klawiatury (fokus w pasku narzędzi) przywracają je przed wykonaniem.
    let lastSel = null;
    document.addEventListener('selectionchange', () => {
        const sel = window.getSelection();
        if (!sel.rangeCount) return;
        const node = sel.anchorNode;
        const el = (node?.nodeType === 1 ? node : node?.parentElement)?.closest?.('[data-be-editable]');
        if (el && canvas.contains(el)) lastSel = { el, range: sel.getRangeAt(0).cloneRange() };
        scheduleListSuggest();
    });
    function withSelection(fn) {
        const active = document.activeElement?.closest?.('[data-be-editable]');
        if (!active && lastSel && lastSel.el.isConnected) {
            lastSel.el.focus();
            const sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(lastSel.range);
        }
        const el = document.activeElement?.closest?.('[data-be-editable]');
        if (!el) { announce('Najpierw zaznacz tekst'); return; }
        fn(el);
    }

    // ── Zaznaczanie kilku bloków naraz ─────────────────────────────────────
    // Myszką: przeciągnięcie zaznaczenia przez co najmniej dwa kolejne bloki albo Shift+klik w drugi blok. Z klawiatury:
    // Shift+↑/↓ w trybie nawigacji (fokus na bloku). Zaznaczone bloki mają ramkę, a pod nimi pasek akcji: duplikuj,
    // przenieś w górę/w dół, usuń, odznacz (Esc). Zaznaczenie dotyczy kolejnych bloków z jednej listy (nie kolumn).
    let multi = [], multiBar = null, multiAnchor = null, multiCursor = null, multiFromDrag = false;

    function siblingRange(a, b) {
        const ra = find(a), rb = find(b);
        if (!ra || !rb || ra.list !== rb.list || ra.block.type === 'column') return [];
        const [i, j] = ra.index <= rb.index ? [ra.index, rb.index] : [rb.index, ra.index];
        return ra.list.slice(i, j + 1).map((x) => x.id);
    }
    function clearMultiMarks() { canvas.querySelectorAll('.is-multi').forEach((el) => el.classList.remove('is-multi')); }
    function clearMulti() { multi = []; multiAnchor = multiCursor = null; multiFromDrag = false; clearMultiMarks(); multiBar?.remove(); multiBar = null; }
    function multiRefs() {
        const rs = multi.map((id) => find(id));
        return rs.length > 1 && rs.every(Boolean) ? rs : null;
    }
    function setMulti(ids, { fromDrag = false } = {}) {
        if (multiBar?.isConnected && ids.length === multi.length && ids.every((x, i) => x === multi[i])) return;
        clearMultiMarks(); multiBar?.remove(); multiBar = null;
        multi = ids.length > 1 ? ids : [];
        multiFromDrag = fromDrag;
        if (!multi.length) { multiAnchor = multiCursor = null; return; }
        multi.forEach((id) => wrapperOf(id)?.classList.add('is-multi'));
        const n = multi.length;
        const keep = (e) => e.preventDefault(); // zaznaczenie zostaje
        const btn = (label, iconName, onClick, cls = 'be-btn be-btn--ghost') => h('button', { type: 'button', class: cls, onMousedown: keep, onClick }, icon(iconName), ' ' + label);
        multiBar = h('div', { class: 'be-multibar', role: 'group', 'aria-label': `Zaznaczone bloki: ${n}` },
            h('span', { class: 'be-multibar-text' }, `Zaznaczono ${n} ${plural(n, 'blok', 'bloki', 'bloków')}`),
            btn('Duplikuj', 'copy', multiDuplicate),
            btn('W górę', 'chevron-up', () => multiMove(-1)),
            btn('W dół', 'chevron-down', () => multiMove(1)),
            btn('Usuń', 'trash', multiRemove, 'be-btn be-btn--ghost be-btn--danger'),
            btn('Odznacz', 'xmark', () => { clearMulti(); }));
        wrapperOf(multi[n - 1])?.append(multiBar);
        announce(`Zaznaczono ${n} ${plural(n, 'blok', 'bloki', 'bloków')}. Pod zaznaczeniem są przyciski: duplikuj, przenieś, usuń. Esc odznacza.`);
    }
    function multiRemove() {
        const rs = multiRefs();
        if (!rs) return clearMulti();
        const { list, index } = rs[0], n = rs.length;
        pushHistory();
        list.splice(index, n);
        S.selectedId = null;
        clearMulti();
        markDirty();
        renderAll();
        announce(`Usunięto ${n} ${plural(n, 'blok', 'bloki', 'bloków')}`);
        const next = list[Math.min(index, list.length - 1)];
        if (next) focusBlock(next.id, 'start');
    }
    function multiDuplicate() {
        const rs = multiRefs();
        if (!rs) return clearMulti();
        const copies = rs.map((r) => withNewIds(r.block));
        const lastId = rs[rs.length - 1].block.id;
        clearMulti();
        insertBlocks(copies, { afterId: lastId });
        setMulti(copies.map((c) => c.id));
        multiAnchor = copies[0].id; multiCursor = copies[copies.length - 1].id;
        announce(`Zduplikowano ${copies.length} ${plural(copies.length, 'blok', 'bloki', 'bloków')}`);
    }
    function multiMove(dir) {
        const rs = multiRefs();
        if (!rs) return clearMulti();
        const { list, index } = rs[0], n = rs.length, to = index + dir;
        if (to < 0 || to + n > list.length) { announce(dir < 0 ? 'Zaznaczone bloki są już na początku' : 'Zaznaczone bloki są już na końcu'); return; }
        const ids = multi.slice();
        pushHistory();
        const moved = list.splice(index, n);
        list.splice(to, 0, ...moved);
        markDirty();
        clearMulti();
        renderCanvas();
        setMulti(ids);
        multiAnchor = ids[0]; multiCursor = ids[ids.length - 1];
        announce(`Przeniesiono ${n} ${plural(n, 'blok', 'bloki', 'bloków')} ${dir < 0 ? 'w górę' : 'w dół'}`);
    }
    // Przeciągnięcie myszką (zwykłe zaznaczenie tekstu) przez kilka bloków = zaznaczenie bloków.
    function updateMultiFromSelection() {
        if (multiBar && multiBar.contains(document.activeElement)) return;
        const drop = () => { if (multi.length && multiFromDrag) clearMulti(); };
        const sel = window.getSelection();
        if (!sel || sel.isCollapsed || !sel.rangeCount) return drop();
        const range = sel.getRangeAt(0);
        const wrapOf = (node) => (node?.nodeType === 1 ? node : node?.parentElement)?.closest?.('.be-block');
        let wa = wrapOf(range.startContainer), wb = wrapOf(range.endContainer);
        if (!wa || !wb || wa === wb || !canvas.contains(wa) || !canvas.contains(wb)) return drop();
        const ids = siblingRange(wa.dataset.id, wb.dataset.id);
        if (ids.length < 2) return drop();
        // Potrójne kliknięcie albo koniec zaznaczenia na samym początku następnego bloku nie zaznacza tego bloku.
        const bodyOf = (w) => w.querySelector('[data-be-editable]') || w;
        const head = range.cloneRange(); head.setEnd(bodyOf(wa), bodyOf(wa).childNodes.length);
        const tail = range.cloneRange(); tail.setStart(bodyOf(wb), 0);
        // Bloki bez pola tekstowego (zdjęcie, separator…) liczą się do zaznaczenia zawsze.
        const hasHead = head.toString().trim() !== '' || !wa.querySelector('[data-be-editable]');
        const hasTail = tail.toString().trim() !== '' || !wb.querySelector('[data-be-editable]');
        const from = hasHead ? 0 : 1, to = hasTail ? ids.length : ids.length - 1;
        const real = ids.slice(from, to);
        if (real.length < 2) return drop();
        setMulti(real, { fromDrag: true });
    }
    // Shift+klik w drugi blok: zaznacza wszystkie bloki między zaznaczonym a klikniętym.
    canvas.addEventListener('mousedown', (e) => {
        if (!e.shiftKey || e.button !== 0 || e.target.closest('.be-toolbar, .be-multibar, .be-suggest, .be-appender, .be-root-appender')) return;
        const wrap = e.target.closest('.be-block');
        const anchor = multiAnchor || S.selectedId;
        if (!wrap || !anchor || wrap.dataset.id === anchor) return;
        const ids = siblingRange(anchor, wrap.dataset.id);
        if (ids.length < 2) return;
        e.preventDefault();
        e.stopPropagation();
        window.getSelection()?.removeAllRanges();
        multiAnchor = anchor; multiCursor = wrap.dataset.id;
        S.selectedId = null; applySelection();
        setMulti(ids);
        multiAnchor = anchor; multiCursor = wrap.dataset.id;
    }, true);
    // Shift+↑/↓ w trybie nawigacji (fokus na bloku) rozszerza zaznaczenie o sąsiedni blok.
    canvas.addEventListener('keydown', (e) => {
        if (!e.shiftKey || (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') || !e.target.classList?.contains('be-block')) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        const anchor = multiAnchor || e.target.dataset.id;
        const cursor = multiCursor || e.target.dataset.id;
        const r = find(cursor);
        const next = r && r.list[r.index + (e.key === 'ArrowDown' ? 1 : -1)];
        if (!next || next.type === 'column') { announce('Nie ma kolejnego bloku do zaznaczenia'); return; }
        const ids = siblingRange(anchor, next.id);
        multiAnchor = anchor; multiCursor = next.id;
        setMulti(ids);
        multiAnchor = anchor; multiCursor = next.id;
    }, true);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && multi.length) { clearMulti(); announce('Odznaczono bloki'); }
    });

    // ── Podpowiedź „zamień na listę” ───────────────────────────────────────
    // Zaznaczenie co najmniej dwóch linii (w jednym akapicie albo w kilku kolejnych akapitach), z których każda zaczyna się
    // od „-”, „–”, „•”, „*” albo od „1.”, „2)” itd., pokazuje pod blokiem podpowiedź z przyciskiem „Zamień na listę”
    // (to samo: Alt+L). Zamiana obejmuje tylko zaznaczone linie; reszta akapitu zostaje akapitem.
    const BULLET_LINE = /^\s*[-–—•*]\s+(?=\S)/;
    const NUMBER_LINE = /^\s*\d{1,3}[.)]\s+(?=\S)/;
    const LINE_MARKER = /^((?:<(?:strong|b|em|i|u|span)[^>]*>)*)(?:\s|&nbsp;| )*(?:[-–—•*]|\d{1,3}[.)])(?:&nbsp;| |\s)+/i;
    let suggestEl = null, suggestSig = '', suggestDismissed = '', suggestCand = null, suggestTimer = 0;

    function lineGroups(el) {
        const groups = [[]];
        el.childNodes.forEach((n) => { if (n.nodeName === 'BR') groups.push([]); else groups[groups.length - 1].push(n); });
        return groups;
    }
    const groupHtml = (g) => g.map((n) => (n.nodeType === 1 ? n.outerHTML : escapeHtml(n.textContent))).join('');
    const groupText = (g) => g.map((n) => n.textContent).join('').replace(/ /g, ' ').trim();

    function listCandidate() {
        const sel = window.getSelection();
        if (!sel || sel.isCollapsed || !sel.rangeCount) return null;
        const range = sel.getRangeAt(0);
        const editableOf = (node) => (node?.nodeType === 1 ? node : node?.parentElement)?.closest?.('[data-be-editable]');
        const startEl = editableOf(range.startContainer), endEl = editableOf(range.endContainer);
        if (!startEl || !endEl || !canvas.contains(startEl) || !canvas.contains(endEl)) return null;
        const wrapA = startEl.closest('.be-block'), wrapB = endEl.closest('.be-block');
        const ra = wrapA && find(wrapA.dataset.id), rb = wrapB && find(wrapB.dataset.id);
        if (!ra || !rb || ra.list !== rb.list || rb.index < ra.index) return null;
        const blocks = ra.list.slice(ra.index, rb.index + 1);
        if (!blocks.every((b) => b.type === 'paragraph')) return null;
        const parts = blocks.map((b) => {
            const el = wrapperOf(b.id)?.querySelector('[data-be-editable]');
            if (!el) return null;
            const groups = lineGroups(el);
            const flags = groups.map((g) => groupText(g) !== '' && g.some((n) => range.intersectsNode(n)));
            return { b, groups, flags };
        });
        if (parts.some((p) => !p)) return null;
        const picked = parts.flatMap((p) => p.groups.filter((g, i) => p.flags[i]));
        if (picked.length < 2) return null;
        const texts = picked.map(groupText);
        const ordered = texts.every((t) => NUMBER_LINE.test(t));
        if (!ordered && !texts.every((t) => BULLET_LINE.test(t))) return null;
        return { parts, ordered, count: picked.length, sig: blocks.map((b) => b.id).join(',') + ':' + texts.join('|') };
    }

    function applyListSuggestion(c) {
        const first = c.parts[0], last = c.parts[c.parts.length - 1];
        const firstIdx = first.flags.indexOf(true);
        const lastIdx = last.flags.lastIndexOf(true);
        const paragraphOf = (groups) => {
            const html = groups.map(groupHtml).join('<br>');
            return textOf(html) ? [block('paragraph', { text: html, align: first.b.attrs.align || 'left' })] : [];
        };
        const items = c.parts.flatMap((p) => p.groups.filter((g, i) => p.flags[i]).map((g) => groupHtml(g).trim().replace(LINE_MARKER, '$1')));
        const list = block('list', { ordered: c.ordered, items });
        const out = [...paragraphOf(first.groups.slice(0, firstIdx)), list, ...paragraphOf(last.groups.slice(lastIdx + 1))];
        const r = find(first.b.id);
        if (!r) return;
        pushHistory();
        r.list.splice(r.index, c.parts.length, ...out);
        markDirty();
        renderCanvas();
        focusBlock(list.id, 'end');
        announce(`Zamieniono na ${c.ordered ? 'listę numerowaną' : 'listę punktowaną'}: ${items.length} ${plural(items.length, 'punkt', 'punkty', 'punktów')}. Cofnij: ${mod}+Z.`);
    }

    function removeListSuggest() { suggestEl?.remove(); suggestEl = null; suggestSig = ''; suggestCand = null; }

    function updateListSuggest() {
        // Fokus na przyciskach podpowiedzi (Tab z pola) nie może jej zamykać.
        if (suggestEl && suggestEl.contains(document.activeElement)) return;
        const c = listCandidate();
        if (!c || c.sig === suggestDismissed) { removeListSuggest(); return; }
        if (c.sig === suggestSig && suggestEl?.isConnected) { suggestCand = c; return; }
        removeListSuggest();
        const wrap = wrapperOf(c.parts[c.parts.length - 1].b.id);
        if (!wrap) return;
        const kind = c.ordered ? 'listę numerowaną' : 'listę punktowaną';
        const keep = (e) => e.preventDefault(); // zaznaczenie zostaje
        suggestEl = h('div', { class: 'be-suggest', role: 'group', 'aria-label': 'Podpowiedź: zamiana na listę' },
            h('span', { class: 'be-suggest-text' }, icon('list-ul'), ` Zaznaczony tekst wygląda jak lista (${c.count} ${plural(c.count, 'punkt', 'punkty', 'punktów')}).`),
            h('button', { type: 'button', class: 'be-btn be-btn--primary', onMousedown: keep, onClick: () => { const cand = suggestCand || c; removeListSuggest(); applyListSuggestion(cand); } }, `Zamień na ${kind}`, h('span', { class: 'be-sr-only' }, ' (Alt+L)')),
            h('button', { type: 'button', class: 'be-btn be-btn--ghost', onMousedown: keep, onClick: () => { suggestDismissed = c.sig; removeListSuggest(); } }, 'Nie teraz'));
        wrap.append(suggestEl);
        suggestSig = c.sig;
        suggestCand = c;
        announce(`Zaznaczony tekst wygląda jak lista. Naciśnij Alt+L, aby zamienić go na ${kind}.`);
    }
    function scheduleListSuggest() {
        clearTimeout(suggestTimer);
        suggestTimer = setTimeout(() => { updateMultiFromSelection(); updateListSuggest(); }, 150);
    }
    document.addEventListener('keydown', (e) => {
        if (e.altKey && !e.shiftKey && !e.ctrlKey && !e.metaKey && e.code === 'KeyL') {
            const c = (suggestEl && suggestCand) || listCandidate();
            if (!c) return;
            e.preventDefault();
            removeListSuggest();
            applyListSuggestion(c);
        } else if (e.key === 'Escape' && suggestEl) {
            suggestDismissed = suggestSig;
            removeListSuggest();
        }
    });

    // ── Zaznaczenie i pasek narzędzi bloku ─────────────────────────────────
    function selectBlock(id, { focusWrapper = false } = {}) {
        const changed = S.selectedId !== id;
        S.selectedId = id;
        if (changed) {
            if (multi.length && !multiFromDrag) clearMulti();
            applySelection();
            if (S.sidebarTab !== 'block' && id) S.sidebarTab = 'block';
            renderSidebar();
            if (S.panel === 'list') renderPanel();
        }
        if (focusWrapper) wrapperOf(id)?.focus({ preventScroll: false });
    }
    function applySelection() {
        canvas.querySelectorAll('.is-selected, .has-child-selected').forEach((el) => el.classList.remove('is-selected', 'has-child-selected'));
        toolbar.remove();
        const wrap = S.selectedId && wrapperOf(S.selectedId);
        if (!wrap) return;
        wrap.classList.add('is-selected');
        let p = wrap.parentElement?.closest('.be-block');
        while (p) { p.classList.add('has-child-selected'); p = p.parentElement?.closest('.be-block'); }
        buildToolbar(find(S.selectedId).block);
        wrap.prepend(toolbar);
    }

    function buildToolbar(b) {
        const def = BLOCKS[b.type];
        const keep = (e) => e.preventDefault(); // nie zabieraj zaznaczenia tekstu
        const btn = (label, iconName, onClick, attrs = {}) => h('button', { type: 'button', class: 'be-tool', 'aria-label': label, title: label, onMousedown: keep, onClick, ...attrs }, icon(iconName));
        const groups = [];

        const transforms = (def.transforms || []).filter((t) => t !== b.type && typeAllowed(t));
        groups.push(h('div', { class: 'be-tool-group' },
            transforms.length
                ? dropdown(h('span', { class: 'be-tool-type' }, icon(def.icon), h('span', { class: 'be-sr-only' }, def.title + ' — zmień typ bloku')), transforms.map((t) => ({ label: BLOCKS[t].title, icon: BLOCKS[t].icon, onClick: () => transform(b, t) })), 'Zmień typ bloku: ' + def.title)
                : h('span', { class: 'be-tool be-tool--static', title: def.title }, icon(def.icon), h('span', { class: 'be-sr-only' }, def.title)),
            dragHandle(b),
            btn('Przenieś w górę', 'chevron-up', () => moveBlock(b.id, -1)),
            btn('Przenieś w dół', 'chevron-down', () => moveBlock(b.id, 1)),
        ));

        if (b.type === 'heading') {
            groups.push(h('div', { class: 'be-tool-group' }, ...[2, 3, 4].map((lvl) => h('button', {
                type: 'button', class: 'be-tool be-tool--text', 'aria-pressed': String(b.attrs.level === lvl), title: 'Nagłówek H' + lvl, onMousedown: keep,
                onClick: () => { updateAttrs(b, { level: lvl }); focusBlock(b.id, 'end'); },
            }, 'H' + lvl))));
        }
        if (b.type === 'list') {
            groups.push(h('div', { class: 'be-tool-group' },
                btn('Lista punktowana', 'list-ul', () => { updateAttrs(b, { ordered: false }); focusBlock(b.id, 'end'); }, { 'aria-pressed': String(!b.attrs.ordered) }),
                btn('Lista numerowana', 'list-ol', () => { updateAttrs(b, { ordered: true }); focusBlock(b.id, 'end'); }, { 'aria-pressed': String(b.attrs.ordered) })));
        }
        if (def.align) {
            groups.push(h('div', { class: 'be-tool-group' }, ...[['left', 'Do lewej'], ['center', 'Wyśrodkuj'], ['right', 'Do prawej']].map(([v, l]) =>
                btn(l, 'align-' + v, () => { updateAttrs(b, { align: v }); }, { 'aria-pressed': String((b.attrs.align || 'left') === v) }))));
        }
        if (def.rich || ['table', 'image', 'embed', 'faq', 'cta'].includes(b.type)) {
            groups.push(h('div', { class: 'be-tool-group' },
                btn(`Pogrubienie (${mod}+B)`, 'bold', () => withSelection(() => document.execCommand('bold'))),
                btn(`Kursywa (${mod}+I)`, 'italic', () => withSelection(() => document.execCommand('italic'))),
                btn(`Odnośnik (${mod}+K)`, 'link', () => withSelection((el) => openLinkDialog(el))),
                btn('Przekreślenie', 'strikethrough', () => withSelection(() => document.execCommand('strikeThrough'))),
                btn('Znak specjalny', 'section', () => withSelection((el) => openCharDialog(el, 'chars'))),
                btn('Emoji', 'face-smile', () => withSelection((el) => openCharDialog(el, 'emoji')))));
        }
        if (b.type === 'image' && b.attrs.url) {
            groups.push(h('div', { class: 'be-tool-group' }, btn('Zamień obraz', 'arrows-rotate', async () => { const p = await openMediaLibrary(); if (p[0]) await setImageWithAlt(b, p[0].url, { alt: p[0].alt || b.attrs.alt, decorative: b.attrs.decorative }); })));
        }
        if (b.type === 'embed' && b.attrs.url) {
            groups.push(h('div', { class: 'be-tool-group' }, btn('Zmień adres filmu', 'pen', () => updateAttrs(b, { url: '' }))));
        }

        groups.push(h('div', { class: 'be-tool-group' }, dropdown(icon('ellipsis-vertical'), [
            ...(typeAllowed(b.type) ? [{ label: 'Duplikuj', icon: 'copy', shortcut: mod + '+Shift+D', onClick: () => duplicateBlock(b.id) }] : []),
            ...(PART_OF[b.type] || !typeAllowed(b.type) ? [] : [
                { label: 'Kopiuj blok', icon: 'copy', shortcut: mod + '+C', onClick: () => copyBlock(b.id) },
                { label: 'Wytnij blok', icon: 'scissors', shortcut: mod + '+X', onClick: () => cutBlock(b.id) },
            ]),
            ...(config.urls.shareBlock && typeAllowed('shortcode') && typeAllowed(b.type) && !PART_OF[b.type] && !(b.type === 'shortcode' && /^\[blok:\d+\]$/i.test(b.attrs.code || ''))
                ? [{ label: 'Zapisz jako blok wspólny', icon: 'share-nodes', onClick: () => saveAsShared(b) }] : []),
            ...(blockClip ? [{ label: 'Wklej blok po', icon: 'paste', shortcut: mod + '+V', onClick: () => pasteBlocks(blockClip, b.id) }] : []),
            { label: 'Wstaw blok przed', icon: 'arrow-up', onClick: () => { const r = find(b.id); togglePanel('inserter', r.parent ? { parentId: r.parent.id, index: r.index } : { index: r.index }); } },
            { label: 'Wstaw blok po', icon: 'arrow-down', onClick: () => { const r = find(b.id); togglePanel('inserter', r.parent ? { parentId: r.parent.id, index: r.index + 1 } : { index: r.index + 1 }); } },
            ...(b.type === 'callout' || b.type === 'details' ? [{ label: 'Rozgrupuj (zostaw samą treść)', icon: 'object-ungroup', onClick: () => replaceBlock(b.id, b.inner.length ? b.inner : [block('paragraph')]) }] : []),
            ...(b.type === 'tabs' ? [{ label: 'Rozgrupuj (zostaw samą treść)', icon: 'object-ungroup', onClick: () => { const out = unwrapBlock(b); replaceBlock(b.id, out.length ? out : [block('paragraph')]); } }] : []),
            { label: 'Usuń blok', icon: 'trash', shortcut: 'Shift+Alt+Z', danger: true, onClick: () => removeBlock(b.id) },
        ], 'Więcej opcji')));

        toolbar.replaceChildren(...groups);
    }

    let openDropdown = null;
    function dropdown(trigger, items, label) {
        const menu = h('div', { class: 'be-menu', role: 'menu', hidden: true });
        const button = h('button', { type: 'button', class: 'be-tool', 'aria-haspopup': 'menu', 'aria-expanded': 'false', 'aria-label': label, title: label, onMousedown: (e) => e.preventDefault() }, trigger);
        const close = (focusBack = false) => { menu.hidden = true; button.setAttribute('aria-expanded', 'false'); openDropdown = null; if (focusBack) button.focus(); };
        menu.replaceChildren(...items.map((it) => h('button', {
            type: 'button', role: 'menuitem', class: 'be-menu-item' + (it.danger ? ' is-danger' : ''), tabindex: '-1',
            onMousedown: (e) => e.preventDefault(),
            // Fokus wraca na przycisk menu (inaczej znika razem z zamykanym menu); działania, które same ustawiają fokus, nadpisują to.
            onClick: () => { close(true); it.onClick(); },
        }, icon(it.icon), h('span', {}, it.label), it.shortcut ? h('kbd', {}, it.shortcut) : null)));
        menu.addEventListener('keydown', (e) => {
            const all = [...menu.querySelectorAll('[role=menuitem]')];
            const i = all.indexOf(document.activeElement);
            if (e.key === 'ArrowDown') { e.preventDefault(); all[(i + 1) % all.length].focus(); }
            if (e.key === 'ArrowUp') { e.preventDefault(); all[(i - 1 + all.length) % all.length].focus(); }
            if (e.key === 'Home') { e.preventDefault(); all[0].focus(); }
            if (e.key === 'End') { e.preventDefault(); all[all.length - 1].focus(); }
            if (e.key === 'Escape' || e.key === 'Tab') { e.preventDefault(); e.stopPropagation(); close(true); }
        });
        button.addEventListener('click', () => {
            if (!menu.hidden) { close(); return; }
            openDropdown?.();
            menu.hidden = false;
            button.setAttribute('aria-expanded', 'true');
            openDropdown = () => close();
            menu.querySelector('[role=menuitem]')?.focus();
        });
        return h('div', { class: 'be-dropdown' }, button, menu);
    }
    document.addEventListener('mousedown', (e) => { if (openDropdown && !e.target.closest('.be-dropdown')) openDropdown(); });

    // Proste okno z jednym polem tekstowym (np. nazwa bloku wspólnego). Zwraca tekst albo null (Anuluj / Esc).
    function promptText({ title, label, help, value = '', submit = 'Zapisz' }) {
        return new Promise((resolve) => {
            const n = ++dialogSeq;
            const trigger = document.activeElement;
            const input = h('input', { type: 'text', class: 'be-input', id: `be-prompt-${n}`, maxlength: '180', 'aria-describedby': help ? `be-prompt-help-${n}` : null });
            input.value = value;
            const dlg = h('dialog', { class: 'be-dialog be-dialog--small', 'aria-labelledby': `be-prompt-title-${n}` });
            const done = (result) => { dlg.close(); dlg.remove(); if (result === null && trigger?.isConnected) trigger.focus(); resolve(result); };
            dlg.append(h('form', { onSubmit: (e) => { e.preventDefault(); done(input.value.trim()); } },
                h('h2', { id: `be-prompt-title-${n}` }, title),
                h('div', { class: 'be-field' }, h('label', { for: `be-prompt-${n}` }, label), input, help ? h('p', { id: `be-prompt-help-${n}`, class: 'be-help' }, help) : null),
                h('div', { class: 'be-dialog-actions' },
                    h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: () => done(null) }, 'Anuluj'),
                    h('button', { type: 'submit', class: 'be-btn be-btn--primary' }, submit))));
            dlg.addEventListener('cancel', (e) => { e.preventDefault(); done(null); });
            document.body.append(dlg);
            dlg.showModal();
            input.focus(); input.select();
        });
    }

    // „Zapisz jako blok wspólny”: blok trafia do bloków wspólnych witryny, a tu zastępuje go wstawka [blok:ID]
    // (ukrycie i harmonogram zostają przy wstawce). Poprawka bloku wspólnego zmieni go na wszystkich stronach.
    async function saveAsShared(b) {
        const label = blockLabel(b);
        const name = await promptText({
            title: 'Zapisz jako blok wspólny', label: 'Nazwa bloku wspólnego', submit: 'Zapisz blok wspólny',
            help: 'Widać ją tylko w panelu, np. „Dane do przelewu” albo „Kontakt — biuro”. Blok wstawisz potem na innych stronach blokiem „Blok wspólny”.',
            value: (BLOCKS[b.type].title + (label ? ': ' + label : '')).slice(0, 180),
        });
        if (name === null) return;
        try {
            const res = await postJson(config.urls.shareBlock, { name, blocks: serialize([{ ...b, hidden: undefined, from: undefined, until: undefined }]) });
            (CI.sharedBlocks ||= []).push({ value: res.id, label: res.name });
            (CI.contentBlocks ||= []).push({ value: res.id, type: 'blocks', label: 'Blok wspólny: ' + res.name });
            BLOCKS.sharedblock.hidden = false;
            const nb = block('shortcode', { code: res.code });
            ['hidden', 'from', 'until'].forEach((k) => { if (b[k]) nb[k] = b[k]; });
            replaceBlock(b.id, [nb]);
            selectBlock(nb.id, { focusWrapper: true });
            announce(`Zapisano blok wspólny „${res.name}”. Zapisz stronę, aby wstawić go w tym miejscu.`);
        } catch (e) {
            announce('Nie udało się zapisać bloku wspólnego: ' + e.message);
        }
    }

    // ── Przeciąganie (alternatywa z klawiatury: strzałki w pasku i Alt+Shift+↑/↓) ──
    let dragId = null;
    function dragHandle(b) {
        const handle = h('span', { class: 'be-tool be-drag', draggable: 'true', title: 'Przeciągnij, aby przenieść', 'aria-hidden': 'true' }, icon('grip-vertical'));
        handle.addEventListener('dragstart', (e) => {
            dragId = b.id;
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', b.id);
            const wrap = wrapperOf(b.id);
            if (wrap) { e.dataTransfer.setDragImage(wrap, 20, 20); requestAnimationFrame(() => wrap.classList.add('is-dragging')); }
        });
        handle.addEventListener('dragend', () => { dragId = null; dropLine.hidden = true; canvas.querySelectorAll('.is-dragging').forEach((el) => el.classList.remove('is-dragging')); });
        return handle;
    }
    let dropTarget = null;
    function onDragOver(e) {
        if (!dragId) return;
        const wrap = e.currentTarget;
        const id = wrap.dataset.id;
        if (id === dragId || isDescendant(dragId, id)) return;
        const src = find(dragId); const dst = find(id);
        if (!src || !dst || !canPlace(src.block, dst.parent)) return;
        e.preventDefault();
        e.stopPropagation();
        const rect = wrap.getBoundingClientRect();
        const horizontal = dst.block.type === 'column';
        const after = horizontal ? e.clientX > rect.left + rect.width / 2 : e.clientY > rect.top + rect.height / 2;
        dropTarget = { id, after };
        dropLine.hidden = false;
        if (horizontal) Object.assign(dropLine.style, { top: rect.top + 'px', left: (after ? rect.right : rect.left) - 2 + 'px', width: '4px', height: rect.height + 'px' });
        else Object.assign(dropLine.style, { top: (after ? rect.bottom : rect.top) - 2 + 'px', left: rect.left + 'px', width: rect.width + 'px', height: '4px' });
    }
    function onDrop(e) {
        if (!dragId || !dropTarget) return;
        e.preventDefault();
        e.stopPropagation();
        dropLine.hidden = true;
        const { id, after } = dropTarget;
        const moving = dragId;
        dragId = null; dropTarget = null;
        moveBlockTo(moving, id, after);
    }

    // Schowek bloków działa, gdy fokus jest na samym bloku (nie w tekście — tam obowiązuje zwykłe kopiowanie).
    canvas.addEventListener('copy', (e) => { const w = e.target; if (w.classList?.contains('be-block') && copyBlock(w.dataset.id, e.clipboardData)) e.preventDefault(); });
    canvas.addEventListener('cut', (e) => { const w = e.target; if (w.classList?.contains('be-block') && e.clipboardData) { e.preventDefault(); cutBlock(w.dataset.id, e.clipboardData); } });
    canvas.addEventListener('paste', (e) => {
        const w = e.target;
        if (!w.classList?.contains('be-block')) return;
        const json = e.clipboardData?.getData(BLOCK_CLIP) || (e.clipboardData?.getData('text/plain') ? '' : blockClip);
        if (json && pasteBlocks(json, w.dataset.id)) e.preventDefault();
    });

    // Klik/fokus w bloku → zaznaczenie najgłębszego bloku.
    canvas.addEventListener('focusin', (e) => {
        if (e.target.closest('.be-toolbar')) return;
        const wrap = e.target.closest('.be-block');
        if (wrap) selectBlock(wrap.dataset.id);
    });
    canvas.addEventListener('mousedown', (e) => {
        if (e.target.closest('.be-toolbar, .be-appender, .be-root-appender')) return;
        const wrap = e.target.closest('.be-block');
        if (wrap && !e.target.closest('[data-be-editable], input, textarea, button, select')) {
            selectBlock(wrap.dataset.id);
            if (!wrap.contains(document.activeElement)) { e.preventDefault(); wrap.focus(); }
        }
    });
    // Tryb nawigacji: fokus na samym bloku (Esc w tekście).
    canvas.addEventListener('keydown', (e) => {
        const wrap = e.target.classList?.contains('be-block') ? e.target : null;
        if (e.key === 'Escape' && !wrap && !S.slash) {
            const w = e.target.closest?.('.be-block');
            if (w) { e.preventDefault(); w.focus(); announce('Tryb nawigacji. Strzałki zmieniają blok, Enter rozpoczyna edycję.'); }
            return;
        }
        if (!wrap) return;
        const id = wrap.dataset.id;
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            const all = [...canvas.querySelectorAll('.be-block')];
            const next = all[all.indexOf(wrap) + (e.key === 'ArrowDown' ? 1 : -1)];
            if (next) { selectBlock(next.dataset.id, { focusWrapper: true }); announce(next.getAttribute('aria-label')); }
        } else if (e.key === 'Enter') {
            e.preventDefault();
            const ed = editablesIn(wrap)[0] || wrap.querySelector('input, textarea, button:not(.be-tool)');
            if (ed) (ed.isContentEditable ? placeCaret(ed, false) : ed.focus());
        } else if (e.key === 'Delete' || e.key === 'Backspace') {
            e.preventDefault();
            removeBlock(id);
        }
    });

    // ── Prawy panel: Strona / Blok ─────────────────────────────────────────
    function field(label, control, help) {
        const id = control.id || ('f' + uid());
        control.id = id;
        if (help) control.setAttribute('aria-describedby', id + '-help');
        return h('div', { class: 'be-field' }, h('label', { for: id }, label), control, help ? h('p', { id: id + '-help', class: 'be-help' }, help) : null);
    }
    function textInput(value, onInput, attrs = {}) {
        const el = h(attrs.multiline ? 'textarea' : 'input', { class: 'be-input', type: attrs.multiline ? null : (attrs.type || 'text'), rows: attrs.multiline ? String(attrs.rows || 3) : null, placeholder: attrs.placeholder, maxlength: attrs.maxlength });
        el.value = value ?? '';
        el.addEventListener('input', () => onInput(el.value));
        return el;
    }
    function checkbox(label, checked, onChange, help) {
        const id = 'c' + uid();
        const input = h('input', { type: 'checkbox', id, checked, 'aria-describedby': help ? id + '-help' : null });
        input.addEventListener('change', () => onChange(input.checked));
        return h('div', { class: 'be-check' }, input, h('label', { for: id }, label), help ? h('p', { id: id + '-help', class: 'be-help' }, help) : null);
    }
    function select(value, options, onChange) {
        const el = h('select', { class: 'be-input' }, ...options.map(([v, l]) => h('option', { value: v, selected: String(v) === String(value) ? true : null }, l)));
        el.addEventListener('change', () => onChange(el.value));
        return el;
    }
    // Nagłówek sekcji przyjmuje fokus programowo (tabindex -1) — bezpieczny cel po usunięciu elementu z sekcji (zob. renderSidebar).
    function panelSection(title, ...content) {
        return h('section', { class: 'be-side-section' }, title ? h('h3', { tabindex: '-1', 'data-focus-key': 'section:' + title }, title) : null, ...content);
    }

    function renderSidebar({ focusKey = null } = {}) {
        sidebar.id = 'be-sidebar';
        sidebar.hidden = !S.sidebarOpen;
        mount.classList.toggle('has-sidebar', S.sidebarOpen);
        if (!S.sidebarOpen) return;
        // Przerysowanie panelu usuwa kontrolkę z fokusem (np. pole wyboru zmieniane strzałką z klawiatury) — wracamy na tę samą
        // pozycję, a w polu tekstowym z kursorem i zaznaczeniem. Po usunięciu albo przesunięciu elementu (zdjęcia, przycisku)
        // pozycja nie wskazywałaby już tego samego elementu, więc wołający podaje `focusKey` (data-focus-key) docelowej kontrolki.
        const controls = () => [...sidebar.querySelectorAll('button, input, select, textarea, a[href], summary')];
        const active = sidebar.contains(document.activeElement) ? document.activeElement : null;
        const focusedAt = active ? controls().indexOf(active) : -1;
        const caret = active && typeof active.selectionStart === 'number'
            ? { start: active.selectionStart, end: active.selectionEnd, direction: active.selectionDirection, top: active.scrollTop } : null;
        const b = S.selectedId ? find(S.selectedId)?.block : null;
        const tab = (key, label) => h('button', { type: 'button', role: 'tab', class: 'be-tab', 'aria-selected': String(S.sidebarTab === key), onClick: () => { S.sidebarTab = key; renderSidebar(); sidebar.querySelector('[role=tab][aria-selected=true]')?.focus(); } }, label);
        sidebar.replaceChildren(
            h('div', { class: 'be-panel-head' },
                h('div', { class: 'be-tabs', role: 'tablist', 'aria-label': 'Ustawienia' }, tab('page', L.kind), tab('block', 'Blok')),
                h('button', { type: 'button', class: 'be-btn be-btn--icon', 'aria-label': 'Zamknij ustawienia', onClick: () => { S.sidebarOpen = false; renderSidebar(); updateTopbar(); topbar.querySelector('[data-key="Ustawienia"]')?.focus(); } }, icon('xmark'))),
            h('div', { class: 'be-panel-body', role: 'tabpanel' }, S.sidebarTab === 'page' ? pageSettings() : (b ? blockSettings(b) : h('p', { class: 'be-muted' }, 'Zaznacz blok, aby zobaczyć jego ustawienia.'))));
        if (focusKey) {
            sidebar.querySelector(`[data-focus-key="${focusKey}"]`)?.focus();
            if (sidebar.contains(document.activeElement)) return;
        }
        if (focusedAt < 0) return;
        // Najbliższa kontrolka, która przyjmie fokus (wyłączona — np. „− Wiersz” przy jednym wierszu — go nie przyjmie).
        const all = controls();
        const nearest = all.map((_, i) => i).sort((x, y) => Math.abs(x - focusedAt) - Math.abs(y - focusedAt) || x - y);
        for (const i of nearest) {
            all[i].focus();
            if (document.activeElement !== all[i]) continue;
            if (i === focusedAt && caret) {
                try { all[i].setSelectionRange(caret.start, caret.end, caret.direction || 'none'); all[i].scrollTop = caret.top; } catch (e) { /* pole bez zaznaczenia */ }
            }
            break;
        }
    }

    function pageSettings() {
        const title = textInput(S.title, (v) => { typingHistory(); S.title = v; titleEl.textContent = v; titleEl.classList.toggle('is-empty', !v.trim()); markDirty(); });
        title.id = 'be-page-title';
        const counter = h('span', { class: 'be-counter', 'aria-live': 'polite' });
        const metaCount = () => { counter.textContent = `${S.meta.length} / 160 znaków`; counter.classList.toggle('is-over', S.meta.length > 160); };
        const meta = textInput(S.meta, (v) => { typingHistory(); S.meta = v; metaCount(); markDirty(); }, { multiline: true, rows: 4, maxlength: '500' });
        metaCount();
        return h('div', {},
            ...publicationSettings(),
            panelSection(null,
                field(L.title, title),
                LOCKED.has('seo') ? lockedNote('Opis dla wyszukiwarek ustawia administrator') : field('Opis dla wyszukiwarek', meta, 'Jedno, dwa zdania o tym, czego dotyczy treść. Najlepiej do 160 znaków.'),
                LOCKED.has('seo') ? null : counter),
            typeForm ? panelSection('Pola typu strony',
                h('p', { class: 'be-help' }, 'Dane typu „' + config.typeFields.name + '” — pokazują się na stronie poza treścią.'),
                h('button', { type: 'button', class: 'be-btn be-btn--secondary be-w-full', 'data-type-fields-open': true, 'aria-haspopup': 'dialog', onClick: openTypeFields }, icon('list-check'), ' Edytuj pola typu')) : null,
            panelSection('Informacje',
                h('dl', { class: 'be-dl' },
                    h('dt', {}, L.typeLabel), h('dd', {}, config.page.type),
                    h('dt', {}, 'Status'), h('dd', {}, config.page.is_published ? L.publishedLong : L.draftLong),
                    h('dt', {}, 'Bloków'), h('dd', {}, String(countBlocks())))),
            config.urls.newsForm ? panelSection('Ustawienia aktualności',
                h('p', { class: 'be-help' }, L.more),
                h('button', { type: 'button', class: 'be-btn be-btn--secondary be-w-full', 'data-news-settings-open': true, 'aria-haspopup': 'dialog', onClick: openNewsSettings }, icon('sliders'), ' Ustawienia aktualności'))
            : panelSection('Więcej ustawień',
                h('p', { class: 'be-help' }, L.more),
                h('a', { href: config.urls.admin, class: 'be-btn be-btn--secondary be-w-full' }, icon('sliders'), ' ' + L.form)));
    }
    // Publikacja, wersja robocza, kosz i miejsce w serwisie — to, co formularz pokazuje bez przewijania.
    function publicationSettings() {
        const C = config.settings;
        const v = S.settings;
        if (!C || !v) return [];
        const change = (patch, rerender = false) => {
            Object.assign(v, patch); S.settingsDirty = true; markDirty();
            // Po przerysowaniu panelu fokus wraca na zmienione pole.
            if (rerender) { renderSidebar(); sidebar.querySelector(`[data-setting="${Object.keys(patch)[0]}"]`)?.focus(); }
        };
        const tag = (el, key) => { (el.matches('input, select') ? el : el.querySelector('input, select')).dataset.setting = key; return el; };
        const isPage = TARGET.type === 'page';
        const isNews = TARGET.type === 'news';
        const dateKey = isPage ? 'publish_at' : (isNews ? 'published_at' : null);
        const pubBox = checkbox(L.publishedLong, v.is_published, (on) => change({ is_published: on }, true),
            v.pending_approval ? 'Czeka na zatwierdzenie przez osobę zatwierdzającą.' : (C.canApprove ? 'Treść jest dostępna publicznie.' : 'Po zapisie trafi do zatwierdzenia.'));
        const date = dateKey && v.is_published && !(isPage && LOCKED.has('schedule')) ? field(isPage ? 'Opublikuj dopiero od (opcjonalnie)' : 'Data publikacji', (() => {
            const el = h('input', { type: 'datetime-local', class: 'be-input', value: v[dateKey] || '' });
            el.addEventListener('change', () => change({ [dateKey]: el.value || null }));
            return el;
        })(), isPage ? 'Puste = widoczna od razu po zapisie.' : 'Od tej chwili aktualność jest widoczna na liście.') : null;
        const parts = [panelSection('Publikacja',
            tag(pubBox, 'is_published'),
            date,
            LOCKED.has('schedule') ? lockedNote('Terminy publikacji ustawia administrator') : null,
            'unpublish_at' in v && !LOCKED.has('schedule') ? field('Zdejmij z publikacji (opcjonalnie)', (() => {
                const el = h('input', { type: 'datetime-local', class: 'be-input', value: v.unpublish_at || '' });
                el.addEventListener('change', () => change({ unpublish_at: el.value || null }));
                return el;
            })(), 'Np. koniec naboru — po tym terminie treść przestanie być publiczna (zostanie jako szkic).') : null,
            'is_archived' in v ? checkbox('Treść archiwalna', v.is_archived, (on) => change({ is_archived: on }), 'Baner, że treść może być nieaktualna (zostaje w wyszukiwarce).') : null,
            h('div', { class: 'be-grid-2' },
                h('button', { type: 'button', class: 'be-btn be-btn--primary', onClick: () => save() }, icon('floppy-disk'), ' Zapisz'),
                h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => { v.is_published = false; save({ draft: true }); } }, icon('pen-ruler'), ' Wersja robocza')),
            h('p', { class: 'be-help' }, 'Wersja robocza nie jest widoczna publicznie — opublikujesz ją później.'),
            h('div', { class: 'be-row be-row--between' },
                C.index ? h('a', { href: C.index, class: 'be-btn be-btn--ghost' }, icon('arrow-left'), ' Anuluj') : null,
                C.destroy ? h('button', { type: 'button', class: 'be-btn be-btn--ghost be-danger', onClick: () => {
                    if (!window.confirm(`Przenieść „${S.title || 'bez tytułu'}” do kosza?`)) return;
                    S.dirty = false;
                    clearDraft();
                    const f = h('form', { method: 'POST', action: C.destroy, hidden: true },
                        h('input', { type: 'hidden', name: '_token', value: CSRF }), h('input', { type: 'hidden', name: '_method', value: 'DELETE' }));
                    document.body.append(f);
                    f.submit();
                } }, icon('trash-can'), ' Do kosza') : null))];
        if (isPage) {
            const opts = (list, empty) => [['', empty], ...list.map((o) => [o.id, o.title])];
            const order = h('input', { type: 'number', class: 'be-input', min: '0', value: String(v.order ?? 0) });
            order.addEventListener('change', () => change({ order: Math.max(0, Number(order.value) || 0) }));
            parts.push(panelSection('Miejsce w serwisie',
                field('Nadrzędna strona', select(v.parent_id || '', opts(C.parents, '— brak (strona główna) —'), (x) => change({ parent_id: Number(x) || null })), 'Strony z tym samym rodzicem tworzą wspólne podmenu.'),
                field('Powiąż z działaniem', tag(select(v.project_id || '', opts(C.projects, '— brak —'), (x) => change({ project_id: Number(x) || null }, true)), 'project_id'), 'Strona zachowa adres i pojawi się też na stronie działania.'),
                v.project_id ? field('Jak pokazać na stronie działania', select(v.project_display, Object.entries(C.projectDisplays), (x) => change({ project_display: x }))) : null,
                field('Kolejność', order, 'Mniejsza liczba = wyżej w menu i na listach podstron.')),
            panelSection('Menu i nawigacja',
                // Tytuł w nawigacji (nav_title w TYPO3): krótka nazwa w menu i okruszkach; nagłówek strony to dalej tytuł.
                'nav_title' in v ? field('Tytuł w nawigacji (opcjonalnie)',
                    textInput(v.nav_title, (x) => { v.nav_title = x; S.settingsDirty = true; markDirty(); }, { maxlength: '120', placeholder: S.title || 'jak tytuł strony' }),
                    'Krótka nazwa w menu, okruszkach, menu bocznym i listach podstron. Puste = tytuł strony.') : null,
                checkbox('Dodaj do menu', v.show_in_menu, (on) => change({ show_in_menu: on }), 'Tylko strony główne (bez rodzica i działania) trafiają do nawigacji.'),
                'hide_in_menu' in v ? checkbox('Ukryj w menu', v.hide_in_menu, (on) => change({ hide_in_menu: on }), 'Strona jest opublikowana i działa pod adresem, ale nie ma jej w menu, menu bocznym, drzewie działu ani w listach podstron.') : null,
                checkbox('Ukryj na mapie strony', v.hide_in_sitemap, (on) => change({ hide_in_sitemap: on }), 'Strona działa pod adresem, ale nie ma jej na mapie strony ani w sitemap.xml.'),
                checkbox('Pokaż menu podstron działu', v.show_side_nav, (on) => change({ show_side_nav: on }, true)),
                v.show_side_nav ? field('Wygląd menu podstron', select(v.side_nav_style, Object.entries(C.sideNavStyles || {}), (x) => change({ side_nav_style: x })), 'O wyglądzie decyduje strona nadrzędna działu.') : null));
        }
        if (isNews) parts.push(...newsFieldsSection(C, v, change));
        if ('slug' in v) parts.push(addressSection(C, v, change));
        return parts;
    }

    // Pliki do pobrania przy aktualności: wgranie, zmiana nazwy i usunięcie zapisują się od razu, bez zapisu wpisu.
    function newsFilesField(C, label, help) {
        const files = C.newsFiles;
        const uidBase = 'nf' + uid();
        if (!files) {
            return h('div', { class: 'be-field' }, h('span', { class: 'be-label' }, label), h('p', { class: 'be-help' }, 'Pliki dodasz po pierwszym zapisaniu wpisu.'));
        }
        const request = async (url, init) => {
            const res = await apiFetch(url, { ...init, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest', ...(init.headers || {}) } });
            const json = await res.json().catch(() => ({}));
            if (res.redirected) throw new Error('Serwer nie przyjął żądania. Odśwież stronę i spróbuj ponownie.');
            if (!res.ok) throw new Error(Object.values(json.errors || {})[0]?.[0] || (res.status === 413 ? 'Plik jest za duży (limit 10 MB).' : json.message) || 'Błąd serwera (' + res.status + ').');
            return json;
        };
        const error = h('p', { class: 'be-error', role: 'alert' });
        const list = h('ul', { role: 'list', class: 'be-files', 'aria-labelledby': uidBase });
        const input = h('input', { type: 'file', multiple: true, class: 'be-sr-only', tabindex: '-1', 'aria-hidden': 'true' });
        const button = h('button', { type: 'button', class: 'be-btn be-btn--secondary', 'aria-describedby': uidBase + '-help', onClick: () => { if (button.getAttribute('aria-disabled') !== 'true') input.click(); } });
        const busy = (on) => {
            button.setAttribute('aria-disabled', String(on));
            button.replaceChildren(icon('paperclip'), on ? ' Przesyłanie…' : ' Dodaj pliki');
        };
        const row = (file) => {
            const name = h('input', { type: 'text', class: 'be-input', maxlength: '255', value: file.label, 'aria-label': 'Nazwa pliku ' + file.label });
            name.addEventListener('change', async () => {
                const next = name.value.trim();
                if (!next || next === file.label) { name.value = file.label; return; }
                error.textContent = '';
                try {
                    const json = await request(files.renameUrl.replace('__ID__', file.id), { method: 'PATCH', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ label: next }) });
                    Object.assign(file, json.file);
                    name.setAttribute('aria-label', 'Nazwa pliku ' + file.label);
                    remove.setAttribute('aria-label', 'Usuń plik ' + file.label);
                    announce('Zapisano nazwę pliku: ' + file.label);
                } catch (e) { error.textContent = 'Nie udało się zmienić nazwy. ' + e.message; }
            });
            const remove = h('button', { type: 'button', class: 'be-btn be-btn--ghost be-danger', 'aria-label': 'Usuń plik ' + file.label, onClick: async () => {
                if (!window.confirm(`Usunąć plik „${file.label}”? Tego nie da się cofnąć.`)) return;
                error.textContent = '';
                try {
                    await request(files.deleteUrl.replace('__ID__', file.id), { method: 'DELETE' });
                    files.items = files.items.filter((f) => f.id !== file.id);
                    draw();
                    button.focus();
                    announce('Usunięto plik ' + file.label);
                } catch (e) { error.textContent = 'Nie udało się usunąć pliku. ' + e.message; }
            } }, icon('trash'), ' Usuń');
            return h('li', {}, name, h('div', { class: 'be-row be-row--between' },
                h('a', { href: file.url, target: '_blank', rel: 'noopener' }, 'Otwórz' + (file.meta ? ` (${file.meta})` : ''), h('span', { class: 'be-sr-only' }, `: ${file.label}, w nowej karcie`)), remove));
        };
        const draw = () => { list.replaceChildren(...files.items.map(row)); list.hidden = !files.items.length; };
        input.addEventListener('change', async () => {
            const picked = [...input.files];
            input.value = '';
            if (!picked.length) return;
            error.textContent = '';
            busy(true);
            const failed = [];
            let added = 0;
            for (const file of picked) {
                announce('Przesyłanie: ' + file.name);
                const fd = new FormData();
                fd.append('file', file);
                fd.append('label', (file.name.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ').trim() || file.name).slice(0, 255));
                try {
                    files.items.push((await request(files.storeUrl, { method: 'POST', body: fd })).file);
                    added++;
                    draw();
                } catch (e) { failed.push(`${file.name}: ${e.message}`); }
            }
            busy(false);
            if (failed.length) error.textContent = 'Nie dodano: ' + failed.join(' ');
            if (added) announce(`Dodano ${added} ${plural(added, 'plik', 'pliki', 'plików')}. Sprawdź nazwy na liście.`);
        });
        busy(false);
        draw();
        return h('div', { class: 'be-field' }, h('span', { id: uidBase, class: 'be-label' }, label), list, button, input,
            h('p', { id: uidBase + '-help', class: 'be-help' }, help + ' Do 10 MB każdy. Pliki i ich nazwy zapisują się od razu.'), error);
    }

    // Typ wpisu „Publikacja”: dane do karty „O publikacji” nad treścią (type_data.pub_*).
    function publicationFields(C, v, change) {
        const txt = (key, attrs = {}) => textInput(v[key], (x) => { v[key] = x; S.settingsDirty = true; markDirty(); }, attrs);
        const num = (key, min, max) => {
            const el = h('input', { type: 'number', class: 'be-input', min, max, inputmode: 'numeric', value: v[key] ?? '' });
            el.addEventListener('input', () => { v[key] = el.value === '' ? null : Number(el.value); S.settingsDirty = true; markDirty(); });
            return el;
        };
        const cover = v.pub_cover || '';
        const toMaterials = () => {
            if (S.dirty || S.settingsDirty) { announce('Najpierw zapisz zmiany, potem przenieś publikację do materiałów.'); return; }
            const form = h('form', { method: 'post', action: C.toMaterialsUrl, hidden: true }, h('input', { type: 'hidden', name: '_token', value: CSRF }));
            document.body.append(form);
            form.submit();
        };
        const materialsAction = C.materialEditUrl
            ? h('a', { class: 'be-btn be-btn--secondary', href: C.materialEditUrl }, icon('graduation-cap'), ' Otwórz w materiałach edukacyjnych')
            : (C.toMaterialsUrl && v.post_type === 'publication' ? h('div', { class: 'be-field' },
                h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: toMaterials }, icon('graduation-cap'), ' Przenieś do materiałów edukacyjnych'),
                h('p', { class: 'be-help' }, 'Tworzy szkic materiału z tytułem, leadem i plikiem PDF. Wpis zostaje bez zmian.')) : null);
        return [
            h('p', { class: 'be-help' }, 'Nad treścią pojawi się karta z okładką, danymi i przyciskiem pobierania. Okładka jest w karcie, więc zdjęcie główne możesz usunąć albo dać grafikę poziomą.'),
            field('Autorstwo (wymagane)', txt('pub_authors', { maxlength: '200', placeholder: 'np. Alicja Bazan' }), 'Kilka osób oddziel przecinkami.'),
            field('Plik do pobrania: adres (wymagane)', txt('pub_file_url', { placeholder: 'https://… albo /storage/…' })),
            pickLinkButton('news-pub-file', ' dla pliku publikacji', () => v.pub_file_url, (url) => { v.pub_file_url = url; S.settingsDirty = true; markDirty(); }),
            field('Napis na przycisku', txt('pub_file_label', { maxlength: '80', placeholder: 'Pobierz publikację' })),
            field('Format i rozmiar pliku', txt('pub_format', { maxlength: '80', placeholder: 'np. PDF, 2,7 MB' })),
            h('div', { class: 'be-field' }, h('span', { class: 'be-label' }, 'Okładka'),
                cover ? h('img', { src: cover, alt: '', class: 'be-thumb' }) : h('p', { class: 'be-muted' }, 'Brak okładki.'),
                h('div', { class: 'be-row' },
                    h('button', { type: 'button', class: 'be-btn be-btn--secondary', 'data-setting': 'pub_cover', onClick: async () => {
                        const picked = (await openMediaLibrary())[0];
                        if (!picked) return;
                        change({ pub_cover: picked.url, pub_cover_alt: v.pub_cover_alt || picked.alt || '' }, true);
                    } }, icon('images'), cover ? ' Zmień okładkę' : ' Wybierz z biblioteki'),
                    cover ? h('button', { type: 'button', class: 'be-btn be-btn--ghost be-danger', onClick: () => change({ pub_cover: '' }, true) }, icon('trash'), ' Usuń okładkę') : null)),
            cover ? field('Opis okładki (tekst alternatywny)', txt('pub_cover_alt', { multiline: true, rows: 2, maxlength: '255' })) : null,
            field('Wydawca', txt('pub_publisher', { maxlength: '200' })),
            field('Rok wydania', num('pub_year', '1900', '2100')),
            field('Liczba stron', num('pub_pages', '1', '10000')),
            field('ISBN', txt('pub_isbn', { maxlength: '20', placeholder: '978-83-…' })),
            field('Wersja łatwa do czytania (ETR): adres', txt('pub_etr_url', { placeholder: 'https://… albo /storage/…' })),
            field('Lubimyczytać: adres książki', txt('pub_lubimyczytac_url', { maxlength: '500', placeholder: 'https://lubimyczytac.pl/ksiazka/…' }), 'Na karcie pojawi się przycisk do strony książki.'),
            newsFilesField(C, 'Karty pracy i powiązane materiały', 'Pokażą się na karcie publikacji.'),
            checkbox('Publikacja bezpłatna', !!v.pub_free, (on) => change({ pub_free: on })),
            materialsAction,
        ];
    }

    // Pola aktualności z formularza: lead, zdjęcie z biblioteki, kategoria, działanie, odbiorcy i kolor akcentu.
    function newsFieldsSection(C, v, change) {
        const lead = textInput(v.excerpt, (x) => { typingHistory(); v.excerpt = x; S.settingsDirty = true; markDirty(); leadCount(); }, { multiline: true, rows: 3, maxlength: '255' });
        const counter = h('span', { class: 'be-counter', 'aria-live': 'polite' });
        const leadCount = () => { counter.textContent = `${(v.excerpt || '').length} / 255 znaków`; };
        leadCount();
        const thumb = v.delete_image ? null : (v.image_preview || v.image_url);
        const alt = textInput(v.image_alt, (x) => { v.image_alt = x; S.settingsDirty = true; markDirty(); }, { multiline: true, rows: 2, maxlength: '255' });
        const color = h('input', { type: 'color', class: 'be-input be-color', value: v.accent_color || '#1752bf', 'aria-label': 'Kolor akcentu' });
        color.addEventListener('change', () => change({ accent_color: color.value }));
        const pt = v.post_type || 'standard';
        const ctaLabel = textInput(v.cta_label, (x) => { v.cta_label = x; S.settingsDirty = true; markDirty(); }, { maxlength: '80', placeholder: 'np. Zapisz się' });
        const ctaUrl = textInput(v.cta_url, (x) => { v.cta_url = x.trim(); S.settingsDirty = true; markDirty(); }, { placeholder: 'https://… lub /kontakt' });
        const expires = h('input', { type: 'datetime-local', class: 'be-input', value: v.expires_at || '' });
        expires.addEventListener('change', () => change({ expires_at: expires.value || null }));
        const typeSection = panelSection('Typ wpisu',
            tagSelect(select(pt, Object.entries(C.postTypes || {}), (x) => change({ post_type: x }, true)), 'post_type'),
            pt === 'announcement' ? [
                LOCKED.has('schedule') ? lockedNote('Termin ważności komunikatu ustawia administrator') : field('Ważny do (wymagane)', expires, 'Po tej dacie komunikat zniknie z listy aktualności i trafi do archiwum.'),
                checkbox('Ważny komunikat (wyróżniony na stronie wpisu)', v.important, (on) => change({ important: on })),
                field('Przycisk CTA — napis (opcjonalnie)', ctaLabel, 'Powiedz, co się stanie: „Zapisz się na szkolenie”, nie „Kliknij tutaj”.'),
                field('Przycisk CTA — adres', ctaUrl),
                pickLinkButton('news-cta', ' dla przycisku komunikatu', () => v.cta_url, (url) => { v.cta_url = url; S.settingsDirty = true; markDirty(); }),
            ] : null,
            pt === 'review' ? h('p', { class: 'be-help' }, 'Ocenę, plusy i minusy testu narzędzia uzupełnisz w formularzu aktualności.') : null,
            pt === 'publication' ? publicationFields(C, v, change) : null);
        const filesSection = pt === 'publication' ? null : panelSection('Pliki do pobrania', newsFilesField(C, 'Dodane pliki', 'Pokażą się pod treścią wpisu.'));
        return [typeSection, filesSection, panelSection('Aktualność',
            field('Lead (krótki opis)', lead, 'Wyświetla się na liście aktualności i pod tytułem.'), counter,
            h('div', { class: 'be-field' }, h('span', { class: 'be-label' }, 'Zdjęcie główne'),
                thumb ? h('img', { src: thumb, alt: '', class: 'be-thumb' }) : h('p', { class: 'be-muted' }, 'Brak zdjęcia — lista pokaże zdjęcie domyślne.'),
                h('div', { class: 'be-row' },
                    h('button', { type: 'button', class: 'be-btn be-btn--secondary', 'data-setting': 'library_media_id', onClick: async () => {
                        const picked = (await openMediaLibrary())[0];
                        if (!picked) return;
                        if (!picked.id) { announce('Wybierz zdjęcie z biblioteki.'); return; }
                        change({ library_media_id: picked.id, image_preview: picked.url, delete_image: false, image_alt: v.image_alt || picked.alt || '' }, true);
                    } }, icon('images'), thumb ? ' Zmień zdjęcie' : ' Wybierz z biblioteki'),
                    thumb ? h('button', { type: 'button', class: 'be-btn be-btn--ghost be-danger', onClick: () => change({ delete_image: true, library_media_id: null, image_preview: null }, true) }, icon('trash'), ' Usuń zdjęcie') : null)),
            thumb ? field('Opis zdjęcia (tekst alternatywny)', alt, 'Opisz, co widać i dlaczego to ważne. Nie zaczynaj od „Zdjęcie…”.') : null,
            field('Kategoria', select(v.news_category_id || '', [['', '— bez kategorii —'], ...(C.categories || []).map((c) => [c.id, c.name])], (x) => change({ news_category_id: Number(x) || null }))),
            field('Powiąż z działaniem', select(v.project_id || '', [['', '— brak —'], ...(C.projects || []).map((p) => [p.id, p.title])], (x) => change({ project_id: Number(x) || null }))),
            field('Odbiorcy (kolor)', select(v.audience || 'brand', Object.entries(C.audiences || {}), (x) => change({ audience: x }))),
            h('div', { class: 'be-field' }, h('label', { for: color.id = 'be-accent-' + TARGET.id }, 'Kolor akcentu'),
                h('div', { class: 'be-row' }, color, v.accent_color ? h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: () => change({ accent_color: '' }, true) }, 'Bez koloru') : h('span', { class: 'be-muted' }, 'domyślny')),
                h('p', { class: 'be-help' }, 'Za jasny kolor zostanie przyciemniony, żeby tekst miał kontrast co najmniej 4,5:1.')))];
    }
    const tagSelect = (el, key) => { el.dataset.setting = key; el.setAttribute('aria-label', 'Typ wpisu'); return el; };

    // Adres (slug) z informacją o przekierowaniu starego adresu i tytuł SEO.
    function addressSection(C, v, change) {
        const slug = textInput(v.slug, (x) => { v.slug = x.toLowerCase().replace(/\s+/g, '-'); S.settingsDirty = true; markDirty(); }, { placeholder: 'zostanie wygenerowany z tytułu' });
        const slugLocked = LOCKED.has('slug');
        if (!v.slug_editable || slugLocked) slug.disabled = true;
        const metaTitle = textInput(v.meta_title, (x) => { v.meta_title = x; S.settingsDirty = true; markDirty(); }, { maxlength: '255', placeholder: 'domyślnie tytuł strony' });
        return panelSection('Adres i SEO',
            field('Adres (slug)', slug, slugLocked ? 'Adres ustawia administrator — tego Twoja grupa nie zmienia.' : (v.slug_editable ? 'Pełny adres: ' + C.publicBase + (v.slug || '…') : 'Adres nadawany automatycznie — nie można go zmienić tutaj.')),
            C.wasPublished && v.slug_editable && !slugLocked ? checkbox('Nie twórz przekierowania ze starego adresu', !!S.skipSlugRedirect, (on) => { S.skipSlugRedirect = on; },
                'Po zmianie adresu stary (/' + (C.values.slug || '') + ') przekieruje na nowy (301). Zaznacz, jeśli stary adres ma pokazywać inną treść.') : null,
            LOCKED.has('seo') ? lockedNote('Tytuł SEO ustawia administrator') : field('Tytuł SEO (opcjonalnie)', metaTitle, 'Tytuł w wynikach wyszukiwania i na karcie przeglądarki; najlepiej do 60 znaków.'));
    }
    const countBlocks = () => { let n = 0; walk(S.blocks, () => n++); return n; };

    // Przycisk „Wybierz stronę” przy polu adresu w inspektorze — otwiera okno
    // wyboru odnośnika wewnętrznego; po zamknięciu fokus wraca na ten przycisk.
    function pickLinkButton(key, srSuffix, getCurrent, onPick) {
        return h('button', {
            type: 'button', class: 'be-btn be-btn--secondary be-pick-link', 'data-pick': key,
            onClick: async () => {
                const v = await openLinkPickerDialog(getCurrent() || '');
                if (v !== null) { onPick(v); announce('Ustawiono adres: ' + v); }
                renderSidebar();
                sidebar.querySelector(`[data-pick="${key}"]`)?.focus();
            },
        }, icon('link'), ' Wybierz stronę', h('span', { class: 'be-sr-only' }, srSuffix));
    }

    const HEADING_LEVELS = [[2, 'H2 — sekcja'], [3, 'H3 — podsekcja'], [4, 'H4 — szczegół']];
    // Przesuwanie i usuwanie elementów bloku (zakładki, pytania, osoby, karty) — fokus zostaje przy przesuwanym elemencie,
    // po usunięciu idzie na nagłówek sekcji (nie na „Usuń” sąsiada).
    function itemButtons(b, arr, i, noun, { min = 1, afterRemove = 'section:' + noun, onRemove = null, onMove = null } = {}) {
        const key = (dir, n) => `${b.id}-${dir}-${n}`;
        const move = (to) => {
            pushHistory();
            const [x] = arr.splice(i, 1);
            arr.splice(to, 0, x);
            onMove?.(i, to);
            markDirty(); rerenderBlock(b.id);
            const canUp = to > 0; const canDown = to < arr.length - 1;
            renderSidebar({ focusKey: to < i ? key(canUp ? 'up' : 'down', to) : key(canDown ? 'down' : 'up', to) });
            announce(`${noun} ${i + 1} przesunięto na pozycję ${to + 1}`);
        };
        const n = noun.toLowerCase();
        return h('div', { class: 'be-row' },
            h('button', { type: 'button', class: 'be-btn be-btn--icon', 'data-focus-key': key('up', i), 'aria-label': `Przesuń: ${n} ${i + 1} wcześniej`, disabled: i === 0 ? true : null, onClick: () => move(i - 1) }, icon('arrow-up')),
            h('button', { type: 'button', class: 'be-btn be-btn--icon', 'data-focus-key': key('down', i), 'aria-label': `Przesuń: ${n} ${i + 1} dalej`, disabled: i === arr.length - 1 ? true : null, onClick: () => move(i + 1) }, icon('arrow-down')),
            arr.length > min ? h('button', { type: 'button', class: 'be-btn be-btn--ghost be-danger', onClick: () => {
                pushHistory();
                const [removed] = arr.splice(i, 1);
                onRemove?.(removed, i);
                markDirty(); rerenderBlock(b.id);
                renderSidebar({ focusKey: typeof afterRemove === 'function' ? afterRemove(i, arr.length) : afterRemove });
                announce(`Usunięto: ${n} ${i + 1}`);
            } }, icon('trash'), ' Usuń', h('span', { class: 'be-sr-only' }, ` ${n} ${i + 1}`)) : null);
    }
    function mediaButtons(current, label, onPick, onRemove) {
        return h('div', { class: 'be-row' },
            current ? h('img', { src: current, alt: '', class: 'be-thumb' }) : null,
            h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: async () => { const picked = await openMediaLibrary(); if (picked[0]) onPick(picked[0]); renderSidebar(); } }, icon('photo-film'), current ? ' Zmień ' + label : ' Wybierz ' + label),
            current ? h('button', { type: 'button', class: 'be-btn be-btn--ghost be-danger', onClick: () => { onRemove(); renderSidebar(); } }, icon('trash'), ' Usuń ' + label) : null);
    }
    // „Widoczność (harmonogram)”: blok przygotowany z wyprzedzeniem pokaże się i zniknie sam (czas polski).
    function scheduleSection(b) {
        const title = 'Widoczność (harmonogram)';
        const input = (key, label, help) => {
            const el = h('input', { type: 'datetime-local', class: 'be-input', value: b[key] || '' });
            el.addEventListener('change', () => {
                pushHistory();
                if (el.value) b[key] = el.value.slice(0, 16); else delete b[key];
                markDirty(); rerenderBlock(b.id); renderSidebar();
                const st = scheduleState(b);
                announce(st === 'scheduled' ? 'Blok pokaże się ' + fmtWhen(b.from) : st === 'expired' ? 'Blok jest po terminie — odwiedzający go nie widzą' : st === 'active' ? 'Blok jest widoczny' + (b.until ? ' do ' + fmtWhen(b.until) : '') : 'Blok jest widoczny zawsze');
            });
            return field(label, el, help);
        };
        const st = scheduleState(b);
        const status = {
            scheduled: `Teraz ukryty — pokaże się ${fmtWhen(b.from)}.`,
            expired: `Teraz ukryty — zniknął ${fmtWhen(b.until)}.`,
            active: b.until ? `Teraz widoczny — zniknie ${fmtWhen(b.until)}.` : 'Teraz widoczny.',
        }[st];
        return panelSection(title,
            input('from', 'Pokaż od', 'Puste — od razu po zapisie.'),
            input('until', 'Ukryj od', 'Puste — bez końca. Np. koniec naboru, zbiórki albo zapisów.'),
            h('p', { class: 'be-help' }, status ? [icon('clock'), ' ' + status] : 'Przygotuj blok z wyprzedzeniem — strona sama pokaże go i schowa w podanych terminach (czas polski), bez pamiętania o sprzątaniu.'),
            b.from || b.until ? h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: () => {
                pushHistory(); delete b.from; delete b.until; markDirty(); rerenderBlock(b.id);
                renderSidebar({ focusKey: 'section:' + title }); announce('Usunięto terminy — blok jest widoczny zawsze');
            } }, icon('xmark'), ' Usuń terminy') : null);
    }

    function blockSettings(b) {
        const def = BLOCKS[b.type];
        const a = b.attrs;
        const parts = [
            h('div', { class: 'be-block-card' }, icon(def.icon), h('div', {}, h('strong', {}, def.title), h('p', {}, def.desc))),
        ];
        const warnings = S.warnings.get(b.id);
        if (warnings) {
            parts.push(h('div', { class: 'be-warnings', tabindex: '-1', role: 'region', 'aria-label': 'Uwagi dostępności' },
                h('h3', {}, icon('triangle-exclamation'), ' Dostępność'),
                h('ul', {}, ...warnings.map((w) => h('li', {}, w)))));
        }
        const set = (patch, opts) => updateAttrs(b, patch, opts);
        const typing = (patch) => updateAttrs(b, patch, { typing: true });
        if (!typeAllowed(b.type)) {
            parts.push(panelSection(null, MODULE_OFF[b.type] ? h('p', { class: 'be-help' }, icon('lock'), ' ' + moduleOffText(b.type)) : lockedNote(`Blok „${def.title}” jest poza uprawnieniami Twojej grupy`),
                h('button', { type: 'button', class: 'be-btn be-btn--ghost be-danger', onClick: () => removeBlock(b.id) }, icon('trash'), ' Usuń')));
            return h('div', {}, ...parts);
        }
        switch (b.type) {
            case 'paragraph': {
                // „Zakończ leada”: lead to ciągły ciąg akapitów kończący się na tym bloku (wstecz do pierwszego bloku innego typu).
                // Pozostałe akapity tracą oznaczenie. Lead pokazuje się większy w artykule i trafia na slider strony głównej.
                const hasLead = S.blocks.some((x) => x.type === 'paragraph' && x.attrs.lead);
                const endLeadHere = () => {
                    const idx = S.blocks.findIndex((x) => x.id === b.id);
                    if (idx < 0) return;
                    pushHistory();
                    let start = idx;
                    while (start > 0 && S.blocks[start - 1].type === 'paragraph') start--;
                    S.blocks.forEach((x, i) => { if (x.type === 'paragraph') x.attrs.lead = i >= start && i <= idx && !!textOf(x.attrs.text || ''); });
                    markDirty(); renderCanvas(); renderSidebar();
                    announce('Lead kończy się na tym akapicie');
                };
                const clearLead = () => {
                    pushHistory();
                    S.blocks.forEach((x) => { if (x.type === 'paragraph') x.attrs.lead = false; });
                    markDirty(); renderCanvas(); renderSidebar();
                    announce('Usunięto oznaczenie leada');
                };
                parts.push(panelSection('Lead',
                    h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: endLeadHere }, icon('flag-checkered'), ' Zakończ leada'),
                    h('p', { class: 'be-help' }, 'Akapity od początku wstępu do tego miejsca staną się leadem: większy tekst w artykule i opis slajdu na stronie głównej.'),
                    hasLead ? h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: clearLead }, icon('eraser'), ' Usuń oznaczenie leada') : null));
                parts.push(panelSection('Wygląd', checkbox('Tekst wprowadzający (większy)', a.lead, (v) => set({ lead: v }), 'Dla pierwszego akapitu streszczającego stronę.')));
                break;
            }
            case 'heading':
                parts.push(panelSection('Ustawienia',
                    field('Poziom', select(a.level, [[2, 'H2 — sekcja'], [3, 'H3 — podsekcja'], [4, 'H4 — szczegół']], (v) => set({ level: Number(v) })), 'Tytuł strony to H1. Nie pomijaj poziomów.'),
                    field('Kotwica (adres #)', textInput(a.anchor, (v) => typing({ anchor: v.toLowerCase().replace(/[^a-z0-9_-]+/g, '-') }), { placeholder: 'np. kontakt' }), 'Pozwala linkować do tego miejsca: adres-strony#kotwica.')));
                break;
            case 'image':
                if (a.url) {
                    parts.push(panelSection('Tekst alternatywny',
                        checkbox('Obraz dekoracyjny', a.decorative, (v) => set({ decorative: v }), 'Zaznacz, jeśli obraz nic nie wnosi do treści — czytnik ekranu go pominie.'),
                        a.decorative ? null : field('Opis obrazu', textInput(a.alt, (v) => updateAttrs(b, { alt: v }, { typing: true, rerender: false }), { multiline: true, rows: 3 }), 'Opisz, co widać i dlaczego to ważne. Nie zaczynaj od „Zdjęcie…”. Tekst na grafice przepisz w całości.')),
                    panelSection('Wygląd i odnośnik',
                        field('Szerokość', select(a.width, [['full', 'Pełna szerokość treści'], ['wide', 'Szeroki'], ['medium', 'Średni (2/3)'], ['small', 'Mały (1/3)']], (v) => set({ width: v }))),
                        field('Odnośnik po kliknięciu', textInput(a.href, (v) => updateAttrs(b, { href: v.trim() }, { typing: true, rerender: false }), { type: 'url', placeholder: 'https://… lub /strona' })),
                        pickLinkButton(`img-${b.id}`, ' jako odnośnik obrazu', () => find(b.id)?.block.attrs.href, (v) => updateAttrs(b, { href: v }, { rerender: false })),
                        h('button', { type: 'button', class: 'be-btn be-btn--ghost be-danger', onClick: () => set({ url: '', alt: '', caption: '' }) }, icon('trash'), ' Usuń obraz')));
                }
                break;
            case 'gallery':
                parts.push(panelSection('Układ', field('Liczba kolumn', select(a.columns, [[2, '2'], [3, '3'], [4, '4']], (v) => set({ columns: Number(v) })))));
                parts.push(panelSection('Zdjęcia', ...a.images.map((img, i) => h('fieldset', { class: 'be-fieldset' },
                    h('legend', {}, 'Zdjęcie ' + (i + 1)),
                    h('img', { src: img.url, alt: '', class: 'be-thumb' }),
                    field('Tekst alternatywny', textInput(img.alt, (v) => { typingHistory(); img.alt = v; markDirty(); })),
                    field('Podpis', textInput(img.caption, (v) => { typingHistory(); img.caption = v; markDirty(); rerenderBlock(b.id); })),
                    h('div', { class: 'be-row' },
                        // Po przesunięciu fokus idzie za zdjęciem (jego przycisk w tym samym kierunku albo przeciwny, gdy dotarło na skraj);
                        // po usunięciu — na nagłówek sekcji, nie na „Usuń” sąsiedniego zdjęcia.
                        h('button', { type: 'button', class: 'be-btn be-btn--icon', 'data-focus-key': `gal-up-${i}`, 'aria-label': `Przesuń zdjęcie ${i + 1} wcześniej`, disabled: i === 0 ? true : null, onClick: () => { const imgs = [...a.images]; [imgs[i - 1], imgs[i]] = [imgs[i], imgs[i - 1]]; set({ images: imgs }); renderSidebar({ focusKey: i - 1 > 0 ? `gal-up-${i - 1}` : `gal-down-${i - 1}` }); announce(`Zdjęcie przesunięte na pozycję ${i}`); } }, icon('arrow-up')),
                        h('button', { type: 'button', class: 'be-btn be-btn--icon', 'data-focus-key': `gal-down-${i}`, 'aria-label': `Przesuń zdjęcie ${i + 1} dalej`, disabled: i === a.images.length - 1 ? true : null, onClick: () => { const imgs = [...a.images]; [imgs[i + 1], imgs[i]] = [imgs[i], imgs[i + 1]]; set({ images: imgs }); renderSidebar({ focusKey: i + 1 < imgs.length - 1 ? `gal-down-${i + 1}` : `gal-up-${i + 1}` }); announce(`Zdjęcie przesunięte na pozycję ${i + 2}`); } }, icon('arrow-down')),
                        h('button', { type: 'button', class: 'be-btn be-btn--ghost be-danger', onClick: () => { set({ images: a.images.filter((_, j) => j !== i) }); renderSidebar({ focusKey: 'section:Zdjęcia' }); announce(`Usunięto zdjęcie ${i + 1}`); } }, icon('trash'), ' Usuń'))))));
                break;
            case 'buttons':
                parts.push(...a.items.map((btn, i) => panelSection('Przycisk ' + (i + 1),
                    field('Tekst', textInput(btn.label, (v) => { typingHistory(); btn.label = v; markDirty(); rerenderBlock(b.id); }), 'Powiedz, co się stanie: „Zapisz się na szkolenie”, nie „Kliknij tutaj”.'),
                    field('Adres', textInput(btn.url, (v) => { typingHistory(); btn.url = v.trim(); markDirty(); scheduleWarnings(); }, { type: 'url', placeholder: 'https://… lub /strona' })),
                    pickLinkButton(`btn-${b.id}-${i}`, ' dla przycisku ' + (i + 1), () => btn.url, (v) => { pushHistory(); btn.url = v; markDirty(); scheduleWarnings(); }),
                    field('Kolor', select(btn.variant, [['brand', 'Niebieski (główny)'], ['red', 'Czerwony'], ['green', 'Zielony']], (v) => { pushHistory(); btn.variant = v; markDirty(); rerenderBlock(b.id); })),
                    checkbox('Otwieraj w nowej karcie', btn.newTab, (v) => { pushHistory(); btn.newTab = v; markDirty(); }, 'Używaj oszczędnie. Czytnik ekranu usłyszy informację o nowej karcie.'),
                    a.items.length > 1 ? h('button', { type: 'button', class: 'be-btn be-btn--ghost be-danger', onClick: () => {
                        set({ items: a.items.filter((_, j) => j !== i) });
                        // Fokus na nagłówek przycisku, który zajął to miejsce (nie na „Usuń przycisk” następnego); komunikat dla czytnika.
                        renderSidebar({ focusKey: `section:Przycisk ${Math.min(i, a.items.length - 1) + 1}` });
                        announce(`Usunięto przycisk ${i + 1}`);
                    } }, icon('trash'), ' Usuń przycisk') : null)));
                break;
            case 'callout':
                parts.push(panelSection('Rodzaj ramki', field('Styl', select(a.variant, [['box', 'Ramka (szare tło)'], ['note', 'Notatka / ostrzeżenie (pomarańczowe tło)'], ['important', 'Ważna informacja (niebieskie tło)']], (v) => set({ variant: v })))));
                break;
            case 'columns': {
                const setCount = (n) => {
                    pushHistory();
                    while (b.inner.length < n) b.inner.push(block('column'));
                    while (b.inner.length > n) {
                        const removed = b.inner.pop();
                        b.inner[b.inner.length - 1].inner.push(...removed.inner.filter((x) => x.type !== 'paragraph' || textOf(x.attrs.text)));
                    }
                    markDirty(); rerenderBlock(b.id); renderSidebar();
                };
                parts.push(panelSection('Układ',
                    field('Liczba kolumn', select(b.inner.length, [[2, '2'], [3, '3'], [4, '4']], (v) => setCount(Number(v))), 'Przy zmniejszaniu treść usuniętej kolumny trafia do poprzedniej.'),
                    b.inner.length === 2 ? field('Proporcje', select(a.ratio, [['equal', 'Równe'], ['33-67', 'Wąska + szeroka (1/3 + 2/3)'], ['67-33', 'Szeroka + wąska (2/3 + 1/3)']], (v) => set({ ratio: v }))) : null,
                    h('p', { class: 'be-help' }, 'Na telefonie kolumny ustawiają się jedna pod drugą, w tej samej kolejności.')));
                break;
            }
            case 'column':
                parts.push(panelSection(null, h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => { const r = find(b.id); selectBlock(r.parent.id, { focusWrapper: true }); } }, icon('arrow-up'), ' Zaznacz cały układ kolumn')));
                break;
            case 'details':
                parts.push(panelSection('Ustawienia', checkbox('Domyślnie rozwinięta', a.open, (v) => set({ open: v }, { rerender: false }))));
                break;
            case 'tabs':
                parts.push(panelSection('Ustawienia',
                    field('Poziom nagłówków zakładek', select(a.level, HEADING_LEVELS, (v) => set({ level: Number(v) })), 'Bez JavaScriptu i dla czytników ekranu nazwy zakładek są nagłówkami — nie pomijaj poziomów.'),
                    h('p', { class: 'be-help' }, 'Nazwy zakładek wpisujesz w treści. Na stronie zakładki działają też z klawiatury: strzałki w lewo i w prawo, Home, End.')),
                panelSection('Zakładki',
                    ...b.inner.map((t, i) => h('div', { class: 'be-item' },
                        h('p', { class: 'be-item-label' }, `${i + 1}. ${t.attrs.label || '(bez nazwy)'}`),
                        itemButtons(b, b.inner, i, 'Zakładka', { afterRemove: 'section:Zakładki', onRemove: (removed, at) => {
                            // Treść usuniętej zakładki trafia do sąsiedniej (jak przy zmniejszaniu liczby kolumn).
                            const keep = removed.inner.filter((x) => x.type !== 'paragraph' || textOf(x.attrs.text));
                            b.inner[Math.max(0, at - 1)]?.inner.push(...keep);
                        } }))),
                    b.inner.length < 8 ? h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => {
                        pushHistory(); b.inner.push(block('tab', { label: 'Zakładka ' + (b.inner.length + 1) })); markDirty(); rerenderBlock(b.id);
                        renderSidebar({ focusKey: 'section:Zakładki' }); announce('Dodano zakładkę ' + b.inner.length);
                    } }, icon('plus'), ' Dodaj zakładkę') : null,
                    h('p', { class: 'be-help' }, 'Przy usuwaniu treść zakładki trafia do poprzedniej.')));
                break;
            case 'tab':
                parts.push(panelSection(null, h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => { const r = find(b.id); selectBlock(r.parent.id, { focusWrapper: true }); } }, icon('arrow-up'), ' Zaznacz cały blok zakładek')));
                break;
            case 'faq':
                parts.push(panelSection('Ustawienia',
                    field('Poziom nagłówka sekcji', select(a.level, HEADING_LEVELS, (v) => set({ level: Number(v) })), 'Dotyczy nagłówka nad pytaniami (jeśli go wpiszesz). Pytania są przyciskami rozwijania, nie nagłówkami.'),
                    h('p', { class: 'be-help' }, 'Pytania i odpowiedzi wpisujesz w treści. W odpowiedzi Enter łamie wiersz, pusta linia zaczyna akapit, Ctrl+K dodaje odnośnik.')),
                panelSection('Pytania',
                    ...a.items.map((it, i) => h('div', { class: 'be-item' },
                        h('p', { class: 'be-item-label' }, `${i + 1}. ${it.q || '(bez pytania — na stronie pominięte)'}`),
                        itemButtons(b, a.items, i, 'Pytanie', { afterRemove: 'section:Pytania' })))));
                break;
            case 'cta':
                parts.push(panelSection('Przycisk',
                    field('Tekst przycisku', textInput(a.label, (v) => updateAttrs(b, { label: v }, { typing: true })), 'Powiedz, co się stanie: „Zapisz się na szkolenie”, nie „Kliknij tutaj”.'),
                    field('Adres', textInput(a.url, (v) => { updateAttrs(b, { url: v.trim() }, { typing: true }); scheduleWarnings(); }, { type: 'url', placeholder: 'https://… lub /strona' })),
                    pickLinkButton(`cta-${b.id}`, ' dla przycisku', () => find(b.id)?.block.attrs.url, (v) => updateAttrs(b, { url: v })),
                    checkbox('Otwieraj w nowej karcie', a.newTab, (v) => set({ newTab: v }, { rerender: false }), 'Używaj oszczędnie. Czytnik ekranu usłyszy informację o nowej karcie.'),
                    h('p', { class: 'be-help' }, 'Bez adresu przycisk nie pojawi się na stronie.')),
                panelSection('Wygląd',
                    field('Poziom nagłówka', select(a.level, HEADING_LEVELS, (v) => set({ level: Number(v) })), 'Nie pomijaj poziomów.'),
                    field('Tło', select(a.tone, [['light', 'Jasnoniebieskie'], ['gray', 'Jasnoszare']], (v) => set({ tone: v })))));
                break;
            case 'people': {
                const person = (p, i) => panelSection('Osoba ' + (i + 1),
                    field('Imię i nazwisko', textInput(p.name, (v) => { typingHistory(); p.name = v; markDirty(); rerenderBlock(b.id); })),
                    field('Funkcja', textInput(p.role, (v) => { typingHistory(); p.role = v; markDirty(); rerenderBlock(b.id); }), 'Np. „Koordynatorka projektu”.'),
                    mediaButtons(p.photo, 'zdjęcie', (m) => { pushHistory(); p.photo = m.url; markDirty(); rerenderBlock(b.id); }, () => { pushHistory(); p.photo = ''; markDirty(); rerenderBlock(b.id); }),
                    p.photo ? h('p', { class: 'be-help' }, 'Zdjęcie jest dekoracyjne (bez opisu) — osobę nazywa imię i nazwisko obok.') : null,
                    field('E-mail', textInput(p.email, (v) => { typingHistory(); p.email = v.trim(); markDirty(); rerenderBlock(b.id); scheduleWarnings(); }, { type: 'email' })),
                    field('Telefon', textInput(p.phone, (v) => { typingHistory(); p.phone = v.replace(/[^0-9 +()\-.]/g, ''); markDirty(); rerenderBlock(b.id); }, { type: 'tel' })),
                    field('Krótki opis (opcjonalnie)', textInput(p.bio, (v) => { typingHistory(); p.bio = v; markDirty(); rerenderBlock(b.id); }, { multiline: true, rows: 3, maxlength: 600 })),
                    itemButtons(b, a.items, i, 'Osoba', { afterRemove: (at, len) => 'section:Osoba ' + (Math.min(at, len - 1) + 1) }));
                parts.push(panelSection('Układ',
                    field('Liczba kolumn', select(a.columns, [[2, '2'], [3, '3'], [4, '4']], (v) => set({ columns: Number(v) })), 'Na telefonie karty ustawiają się jedna pod drugą.'),
                    field('Poziom nagłówków (imię i nazwisko)', select(a.level, HEADING_LEVELS, (v) => set({ level: Number(v) })), 'Zwykle H3, gdy nad blokiem jest nagłówek sekcji H2.')),
                ...a.items.map(person),
                a.items.length < 30 ? panelSection(null, h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => {
                    pushHistory(); a.items.push({ name: '', role: '', photo: '', email: '', phone: '', bio: '' }); markDirty(); rerenderBlock(b.id);
                    renderSidebar({ focusKey: 'section:Osoba ' + a.items.length }); announce('Dodano osobę ' + a.items.length);
                } }, icon('plus'), ' Dodaj osobę')) : null);
                break;
            }
            case 'cards': {
                const card = (c, i) => panelSection('Karta ' + (i + 1),
                    field('Tytuł', textInput(c.title, (v) => { typingHistory(); c.title = v; markDirty(); rerenderBlock(b.id); scheduleWarnings(); })),
                    field('Krótki opis', textInput(c.text, (v) => { typingHistory(); c.text = v; markDirty(); rerenderBlock(b.id); }, { multiline: true, rows: 3, maxlength: 600 })),
                    field('Adres (opcjonalnie)', textInput(c.url, (v) => { typingHistory(); c.url = v.trim(); markDirty(); rerenderBlock(b.id); }, { type: 'url', placeholder: 'https://… lub /strona' }), 'Z adresem cała karta jest linkiem — jego nazwą jest tytuł.'),
                    pickLinkButton(`card-${b.id}-${i}`, ' dla karty ' + (i + 1), () => c.url, (v) => { pushHistory(); c.url = v; markDirty(); rerenderBlock(b.id); }),
                    mediaButtons(c.image, 'grafikę', (m) => { pushHistory(); c.image = m.url; if (!c.alt && m.alt) c.alt = m.alt; markDirty(); rerenderBlock(b.id); }, () => { pushHistory(); c.image = ''; c.alt = ''; markDirty(); rerenderBlock(b.id); }),
                    c.image ? field('Opis grafiki', textInput(c.alt, (v) => { typingHistory(); c.alt = v; markDirty(); scheduleWarnings(); }), 'Zostaw puste, jeśli grafika tylko ilustruje kartę. Opisz, jeśli przekazuje coś, czego nie ma w tytule i opisie.') : null,
                    itemButtons(b, a.items, i, 'Karta', { afterRemove: (at, len) => 'section:Karta ' + (Math.min(at, len - 1) + 1) }));
                parts.push(panelSection('Układ',
                    field('Liczba kolumn', select(a.columns, [[2, '2'], [3, '3'], [4, '4']], (v) => set({ columns: Number(v) })), 'Na telefonie karty ustawiają się jedna pod drugą.'),
                    field('Poziom nagłówków (tytuły kart)', select(a.level, HEADING_LEVELS, (v) => set({ level: Number(v) })), 'Zwykle H3, gdy nad blokiem jest nagłówek sekcji H2.')),
                ...a.items.map(card),
                a.items.length < 24 ? panelSection(null, h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => {
                    pushHistory(); a.items.push({ title: '', text: '', image: '', alt: '', url: '' }); markDirty(); rerenderBlock(b.id);
                    renderSidebar({ focusKey: 'section:Karta ' + a.items.length }); announce('Dodano kartę ' + a.items.length);
                } }, icon('plus'), ' Dodaj kartę')) : null);
                break;
            }
            case 'logos': {
                const logo = (l, i) => panelSection('Logo ' + (i + 1),
                    field('Nazwa organizacji', textInput(l.name, (v) => { typingHistory(); l.name = v; markDirty(); rerenderBlock(b.id); scheduleWarnings(); }), 'Wymagana. To tekst alternatywny logo, np. „Miasto Kraków”, a bez grafiki — napis w kaflu.'),
                    mediaButtons(l.image, 'logo', (m) => { pushHistory(); l.image = m.url; if (!l.name && m.alt) l.name = m.alt; markDirty(); rerenderBlock(b.id); }, () => { pushHistory(); l.image = ''; markDirty(); rerenderBlock(b.id); }),
                    field('Adres strony (opcjonalnie)', textInput(l.url, (v) => { typingHistory(); l.url = v.trim(); markDirty(); rerenderBlock(b.id); }, { type: 'url', placeholder: 'https://…' }), 'Z adresem cały kafel jest linkiem — jego nazwą jest nazwa organizacji.'),
                    itemButtons(b, a.items, i, 'Logo', { afterRemove: (at, len) => 'section:Logo ' + (Math.min(at, len - 1) + 1) }));
                parts.push(panelSection('Układ',
                    field('Nagłówek nad logotypami (opcjonalnie)', textInput(a.title, (v) => updateAttrs(b, { title: v }, { typing: true })), 'Np. „Partnerzy” albo „Projekt finansują”.'),
                    a.title.trim() ? field('Poziom nagłówka', select(a.level, HEADING_LEVELS, (v) => set({ level: Number(v) })), 'Nie pomijaj poziomów.') : null,
                    field('Logo w rzędzie', select(a.columns, [[3, '3'], [4, '4'], [5, '5'], [6, '6']], (v) => set({ columns: Number(v) })), 'Na telefonie 2 w rzędzie, na tablecie 3.'),
                    h('p', { class: 'be-help' }, 'Najlepiej logo w PNG lub SVG z przezroczystym tłem. Wymagane przez grantodawcę oznaczenia (np. „Zadanie finansowane ze środków…”) dopisz w akapicie pod blokiem.')),
                ...a.items.map(logo),
                a.items.length < 40 ? panelSection(null, h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => {
                    pushHistory(); a.items.push({ name: '', image: '', url: '' }); markDirty(); rerenderBlock(b.id);
                    renderSidebar({ focusKey: 'section:Logo ' + a.items.length }); announce('Dodano logo ' + a.items.length);
                } }, icon('plus'), ' Dodaj logo')) : null);
                break;
            }
            case 'stats': {
                const stat = (x, i) => panelSection('Liczba ' + (i + 1),
                    field('Wartość', textInput(x.value, (v) => { typingHistory(); x.value = v; markDirty(); rerenderBlock(b.id); scheduleWarnings(); }, { maxlength: 24 }), 'Krótko: „1200”, „85%”, „15 lat”.'),
                    field('Podpis', textInput(x.label, (v) => { typingHistory(); x.label = v; markDirty(); rerenderBlock(b.id); scheduleWarnings(); }, { maxlength: 160 }), 'Czego dotyczy liczba, np. „osób na szkoleniach w 2026 roku”.'),
                    itemButtons(b, a.items, i, 'Liczba', { afterRemove: (at, len) => 'section:Liczba ' + (Math.min(at, len - 1) + 1) }));
                parts.push(panelSection('Układ',
                    field('Nagłówek nad liczbami (opcjonalnie)', textInput(a.title, (v) => updateAttrs(b, { title: v }, { typing: true })), 'Np. „W liczbach” albo „Efekty projektu”.'),
                    a.title.trim() ? field('Poziom nagłówka', select(a.level, HEADING_LEVELS, (v) => set({ level: Number(v) })), 'Nie pomijaj poziomów.') : null,
                    field('Liczb w rzędzie', select(a.columns, [[2, '2'], [3, '3'], [4, '4']], (v) => set({ columns: Number(v) })), 'Na telefonie 2 w rzędzie.')),
                ...a.items.map(stat),
                a.items.length < 12 ? panelSection(null, h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => {
                    pushHistory(); a.items.push({ value: '', label: '' }); markDirty(); rerenderBlock(b.id);
                    renderSidebar({ focusKey: 'section:Liczba ' + a.items.length }); announce('Dodano liczbę ' + a.items.length);
                } }, icon('plus'), ' Dodaj liczbę')) : null);
                break;
            }
            case 'steps': {
                const stepItem = (x, i) => panelSection('Krok ' + (i + 1),
                    field('Tytuł', textInput(x.title, (v) => { typingHistory(); x.title = v; markDirty(); rerenderBlock(b.id); scheduleWarnings(); })),
                    field('Opis (opcjonalnie)', textInput(x.text, (v) => { typingHistory(); x.text = v; markDirty(); rerenderBlock(b.id); }, { multiline: true, rows: 3, maxlength: 600 })),
                    itemButtons(b, a.items, i, 'Krok', { afterRemove: (at, len) => 'section:Krok ' + (Math.min(at, len - 1) + 1) }));
                parts.push(panelSection('Układ',
                    field('Poziom nagłówków (tytuły kroków)', select(a.level, HEADING_LEVELS, (v) => set({ level: Number(v) })), 'Zwykle H3, gdy nad krokami jest nagłówek sekcji H2.'),
                    h('p', { class: 'be-help' }, 'Numery dodają się same, w kolejności kroków — zmienisz ją strzałkami.')),
                ...a.items.map(stepItem),
                a.items.length < 12 ? panelSection(null, h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => {
                    pushHistory(); a.items.push({ title: '', text: '' }); markDirty(); rerenderBlock(b.id);
                    renderSidebar({ focusKey: 'section:Krok ' + a.items.length }); announce('Dodano krok ' + a.items.length);
                } }, icon('plus'), ' Dodaj krok')) : null);
                break;
            }
            case 'checklist': {
                parts.push(panelSection('Ustawienia',
                    field('Nagłówek nad listą (opcjonalnie)', textInput(a.title, (v) => updateAttrs(b, { title: v }, { typing: true })), 'Np. „Czego się nauczysz” albo „Kto może się zgłosić”.'),
                    a.title.trim() ? field('Poziom nagłówka', select(a.level, HEADING_LEVELS, (v) => set({ level: Number(v) })), 'Nie pomijaj poziomów.') : null),
                panelSection('Punkty',
                    ...a.items.map((x, i) => h('div', { class: 'be-item' },
                        field('Punkt ' + (i + 1), textInput(x, (v) => { typingHistory(); a.items[i] = v; markDirty(); rerenderBlock(b.id); scheduleWarnings(); }, { maxlength: 300 })),
                        itemButtons(b, a.items, i, 'Punkt', { afterRemove: 'section:Punkty' }))),
                    a.items.length < 30 ? h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => {
                        pushHistory(); a.items.push(''); markDirty(); rerenderBlock(b.id);
                        renderSidebar({ focusKey: 'section:Punkty' }); announce('Dodano punkt ' + a.items.length);
                    } }, icon('plus'), ' Dodaj punkt') : null));
                break;
            }
            case 'timeline': {
                const step = (t, i) => panelSection('Etap ' + (i + 1),
                    field('Data lub okres', textInput(t.date, (v) => { typingHistory(); t.date = v; markDirty(); rerenderBlock(b.id); }, { maxlength: 80 }), 'Np. „2010”, „marzec 2027”, „I kwartał 2027”.'),
                    field('Tytuł', textInput(t.title, (v) => { typingHistory(); t.title = v; markDirty(); rerenderBlock(b.id); scheduleWarnings(); })),
                    field('Krótki opis (opcjonalnie)', textInput(t.text, (v) => { typingHistory(); t.text = v; markDirty(); rerenderBlock(b.id); }, { multiline: true, rows: 3, maxlength: 1000 })),
                    itemButtons(b, a.items, i, 'Etap', { afterRemove: (at, len) => 'section:Etap ' + (Math.min(at, len - 1) + 1) }));
                parts.push(panelSection('Układ',
                    field('Poziom nagłówków (tytuły etapów)', select(a.level, HEADING_LEVELS, (v) => set({ level: Number(v) })), 'Zwykle H3, gdy nad osią jest nagłówek sekcji H2.'),
                    h('p', { class: 'be-help' }, 'Etapy pokazują się w tej kolejności — zmienisz ją strzałkami przy etapie. Czytnik ekranu odczyta je jako listę numerowaną.')),
                ...a.items.map(step),
                a.items.length < 40 ? panelSection(null, h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => {
                    pushHistory(); a.items.push({ date: '', title: '', text: '' }); markDirty(); rerenderBlock(b.id);
                    renderSidebar({ focusKey: 'section:Etap ' + a.items.length }); announce('Dodano etap ' + a.items.length);
                } }, icon('plus'), ' Dodaj etap')) : null);
                break;
            }
            case 'pictograms': {
                const chosen = (key) => a.items.findIndex((it) => it.key === key);
                const toggle = (p, on) => {
                    pushHistory();
                    const at = chosen(p.key);
                    if (on && at < 0) a.items.push({ key: p.key, label: '' });
                    if (!on && at >= 0) a.items.splice(at, 1);
                    markDirty(); rerenderBlock(b.id); scheduleWarnings();
                    announce((on ? 'Dodano: ' : 'Usunięto: ') + p.name);
                };
                const item = (it, i) => panelSection('Piktogram ' + (i + 1),
                    h('p', { class: 'be-help' }, h('img', { src: (PICTOGRAMS.find((p) => p.key === it.key) || {}).url, alt: '', width: 32, height: 32 }), ' ' + ((PICTOGRAMS.find((p) => p.key === it.key) || {}).name || it.key)),
                    field('Własna nazwa (opcjonalnie)', textInput(it.label, (v) => { typingHistory(); it.label = v; markDirty(); rerenderBlock(b.id); }, { maxlength: 160 }), 'Np. „Tłumaczenie na PJM w sobotę”. Puste = nazwa piktogramu. To także tekst alternatywny.'),
                    itemButtons(b, a.items, i, 'Piktogram', { min: 0, afterRemove: 'section:Piktogramy' }));
                parts.push(panelSection('Piktogramy',
                    h('p', { class: 'be-help' }, 'Zaznacz udogodnienia, które oferujesz. Kolejność zmienisz niżej.'),
                    h('fieldset', { class: 'be-fieldset' }, h('legend', { class: 'be-sr-only' }, 'Piktogramy do pokazania'),
                        ...PICTOGRAMS.map((p) => checkbox(p.name, chosen(p.key) >= 0, (on) => { toggle(p, on); renderSidebar(); })))),
                panelSection('Wygląd',
                    field('Nagłówek nad piktogramami (opcjonalnie)', textInput(a.title, (v) => updateAttrs(b, { title: v }, { typing: true })), 'Np. „Udogodnienia podczas wydarzenia”.'),
                    a.title.trim() ? field('Poziom nagłówka', select(a.level, HEADING_LEVELS, (v) => set({ level: Number(v) })), 'Nie pomijaj poziomów.') : null,
                    field('Rozmiar', select(a.size, [['small', 'Mały (32 px)'], ['medium', 'Średni (48 px)'], ['large', 'Duży (64 px)']], (v) => set({ size: v }))),
                    checkbox('Pokaż nazwy pod piktogramami', a.labels, (v) => set({ labels: v }), 'Zalecane: nazwa widoczna dla wszystkich. Bez nazw czytnik ekranu odczyta je z tekstu alternatywnego.'),
                    h('p', { class: 'be-help' }, 'Podpis autora i licencji (CC BY-SA 4.0) stoi pod stopką każdej strony — wymaga go licencja.')),
                ...a.items.map(item));
                break;
            }
            case 'table': {
                const cellPos = S.tableCell?.id === b.id ? S.tableCell : null;
                const mutate = (fn) => { pushHistory(); fn(a.rows); markDirty(); rerenderBlock(b.id); renderSidebar(); };
                parts.push(panelSection('Ustawienia',
                    field('Podpis tabeli', textInput(a.caption, (v) => { updateAttrs(b, { caption: v }, { typing: true }); }), 'Krótko: co zawiera tabela. Czytniki ekranu odczytują go przed danymi.'),
                    checkbox('Pierwszy wiersz to nagłówki', a.headerRow, (v) => set({ headerRow: v })),
                    checkbox('Pierwsza kolumna to nagłówki', a.headerColumn, (v) => set({ headerColumn: v }))),
                panelSection('Wiersze i kolumny',
                    h('div', { class: 'be-grid-2' },
                        h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => mutate((rows) => rows.splice(cellPos ? cellPos.r + 1 : rows.length, 0, rows[0].map(() => ''))) }, icon('plus'), ' Wiersz'),
                        h('button', { type: 'button', class: 'be-btn be-btn--secondary', disabled: a.rows[0].length >= 12 ? true : null, onClick: () => mutate((rows) => rows.forEach((r) => r.splice(cellPos ? cellPos.c + 1 : r.length, 0, ''))) }, icon('plus'), ' Kolumna'),
                        h('button', { type: 'button', class: 'be-btn be-btn--ghost be-danger', disabled: a.rows.length <= 1 ? true : null, onClick: () => mutate((rows) => rows.splice(cellPos ? cellPos.r : rows.length - 1, 1)) }, icon('minus'), ' Wiersz'),
                        h('button', { type: 'button', class: 'be-btn be-btn--ghost be-danger', disabled: a.rows[0].length <= 1 ? true : null, onClick: () => mutate((rows) => rows.forEach((r) => r.splice(cellPos ? cellPos.c : r.length - 1, 1))) }, icon('minus'), ' Kolumna')),
                    h('p', { class: 'be-help' }, cellPos ? `Dodawanie i usuwanie względem komórki: wiersz ${cellPos.r + 1}, kolumna ${cellPos.c + 1}.` : 'Kliknij komórkę, aby dodawać i usuwać względem niej. Tab przechodzi do następnej komórki.')));
                break;
            }
            case 'embed':
                parts.push(panelSection('Film',
                    field('Adres filmu', textInput(a.url, (v) => updateAttrs(b, { url: v.trim() }, { typing: true }), { type: 'url' })),
                    field('Tytuł filmu', textInput(a.title, (v) => updateAttrs(b, { title: v }, { typing: true, rerender: false })), 'Wymagany dla dostępności — czytnik ekranu ogłosi go przy ramce filmu.'),
                    h('p', { class: 'be-help' }, 'Upewnij się, że film ma napisy, a jeśli przekazuje ważne treści tylko obrazem — dodaj ich opis pod filmem.')));
                break;
            case 'phone':
                parts.push(panelSection('Numer telefonu',
                    field('Podpis nad numerem', textInput(a.label, (v) => updateAttrs(b, { label: v }, { typing: true })), 'Np. „Zadzwoń do biura” albo „Koordynatorka szkoleń”.'),
                    field('Numer', textInput(a.number, (v) => updateAttrs(b, { number: v.replace(/[^0-9 +()\-.]/g, '') }, { typing: true }), { type: 'tel' }), 'Np. 601 350 487. Na telefonie dotknięcie numeru uruchamia połączenie.'),
                    field('Dopisek (opcjonalnie)', textInput(a.note, (v) => updateAttrs(b, { note: v }, { typing: true })), 'Np. „pon.–śr. 10:00–12:00”.')));
                break;
            case 'file':
                parts.push(panelSection('Plik',
                    field('Adres pliku', textInput(a.url, (v) => updateAttrs(b, { url: v.trim() }, { typing: true }), { type: 'url' })),
                    field('Nazwa wyświetlana', textInput(a.label, (v) => updateAttrs(b, { label: v }, { typing: true }))),
                    field('Opis (opcjonalnie)', textInput(a.description, (v) => updateAttrs(b, { description: v }, { typing: true })), 'Np. „Wersja dostępna, 2 strony”.')));
                break;
            case 'banner':
                parts.push(panelSection('Tytuł',
                    field('Tytuł banera', textInput(a.title, (v) => updateAttrs(b, { title: v.replace(/\s+/g, ' ') }, { typing: true })), 'Krótko, jak nazwa sekcji. Wielkie litery dodaje wygląd — wpisuj normalnie, czytnik ekranu przeczyta tekst poprawnie.'),
                    field('Poziom nagłówka', select(a.level, [[2, 'H2 — sekcja'], [3, 'H3 — podsekcja'], [4, 'H4 — szczegół']], (v) => set({ level: Number(v) })), 'Tytuł banera jest nagłówkiem — nie pomijaj poziomów.')),
                panelSection('Grafika',
                    a.url ? h('img', { src: a.url, alt: '', class: 'be-thumb' }) : h('p', { class: 'be-help' }, 'Bez grafiki baner pokazuje sam tytuł.'),
                    h('p', { class: 'be-help' }, SECTION_BANNER_HINT),
                    a.url ? checkbox('Grafika dekoracyjna', a.decorative, (v) => set({ decorative: v }), 'Zwykle tak — nazwę sekcji niesie tytuł. Odznacz, jeśli grafika przekazuje coś ważnego.') : null,
                    a.url && !a.decorative ? field('Opis grafiki', textInput(a.alt, (v) => updateAttrs(b, { alt: v }, { typing: true, rerender: false }), { multiline: true, rows: 3 }), 'Opisz, co widać i dlaczego to ważne. Tekst z grafiki przepisz w całości.') : null,
                    h('div', { class: 'be-row' },
                        h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: async () => { const picked = await openMediaLibrary(); if (picked[0]) set({ url: picked[0].url }); renderSidebar(); } }, icon('photo-film'), a.url ? ' Zmień grafikę' : ' Wybierz grafikę'),
                        a.url ? h('button', { type: 'button', class: 'be-btn be-btn--ghost be-danger', onClick: () => { set({ url: '', alt: '' }); renderSidebar(); } }, icon('trash'), ' Usuń grafikę') : null)),
                panelSection('Wygląd',
                    field('Szerokość grafiki', select(a.size, [['large', 'Duża (połowa banera)'], ['small', 'Mała (ok. 1/4 banera)']], (v) => set({ size: v }))),
                    field('Tło', select(a.tone, [['gray', 'Jasnoszare'], ['brand', 'Jasnoniebieskie']], (v) => set({ tone: v })))),
                panelSection('Odnośnik',
                    field('Adres po kliknięciu (opcjonalnie)', textInput(a.href, (v) => updateAttrs(b, { href: v.trim() }, { typing: true, rerender: false }), { type: 'url', placeholder: 'https://… lub /strona' }), 'Z adresem cały baner jest jednym linkiem — jego nazwą jest tytuł.'),
                    pickLinkButton(`banner-${b.id}`, ' jako odnośnik banera', () => find(b.id)?.block.attrs.href, (v) => updateAttrs(b, { href: v }, { rerender: false }))));
                break;
            case 'imagebanner':
                if (a.url) {
                    parts.push(panelSection('Tekst z grafiki',
                        field('Tekst alternatywny', textInput(a.alt, (v) => { updateAttrs(b, { alt: v.replace(/\s+/g, ' ') }, { typing: true, rerender: false }); scheduleWarnings(); }, { multiline: true, rows: 3 }), 'Przepisz cały tekst widoczny na grafice, np. „Zarezerwuj termin w punkcie paszportowym”. To także nazwa linku dla czytnika ekranu.'),
                        h('img', { src: a.url, alt: '', class: 'be-thumb' }),
                        h('p', { class: 'be-help' }, (a.width ? `Ta grafika: ${a.width} × ${a.height} px. ` : '') + BANNER_SIZE_HINT),
                        h('div', { class: 'be-row' },
                            h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: async () => { const picked = await openMediaLibrary(); if (picked[0]) await setImageBanner(b, picked[0].url, picked[0].alt || ''); renderSidebar(); } }, icon('photo-film'), ' Zmień grafikę'),
                            h('button', { type: 'button', class: 'be-btn be-btn--ghost be-danger', onClick: () => { set({ url: '', alt: '' }); renderSidebar(); } }, icon('trash'), ' Usuń grafikę'))),
                    panelSection('Odnośnik',
                        field('Adres po kliknięciu', textInput(a.href, (v) => { updateAttrs(b, { href: v.trim() }, { typing: true, rerender: false }); scheduleWarnings(); }, { type: 'url', placeholder: 'https://… lub /strona' })),
                        pickLinkButton(`imagebanner-${b.id}`, ' jako odnośnik banera', () => find(b.id)?.block.attrs.href, (v) => updateAttrs(b, { href: v }, { rerender: false })),
                        checkbox('Otwieraj w nowej karcie', a.newTab, (v) => set({ newTab: v }, { rerender: false }), 'Używaj oszczędnie. Czytnik ekranu usłyszy informację o nowej karcie.'),
                        h('p', { class: 'be-help' }, 'Dbaj o czytelność samej grafiki: duży, kontrastowy tekst (co najmniej 4,5:1), bez drobnych napisów i logotypów niosących treść.')));
                }
                break;
            case 'subpages': {
                const pages = config.subpages?.pages || [];
                const indent = (p) => '\u2003'.repeat(Math.min(p.depth, 6)) + p.title;
                const picker = () => {
                    const filter = h('input', { type: 'search', class: 'be-input', placeholder: 'Szukaj strony…', 'aria-label': 'Szukaj strony na liście wyboru' });
                    const list = h('div', { class: 'be-pick-list', role: 'group', 'aria-label': 'Strony do pokazania', style: 'max-height:16rem;overflow:auto' },
                        ...pages.map((p) => {
                            const row = checkbox(indent(p), a.picked.includes(p.id), (v) => {
                                const chosen = new Set(find(b.id).block.attrs.picked);
                                if (v) chosen.add(p.id); else chosen.delete(p.id);
                                // Kolejność jak w drzewie stron.
                                set({ picked: pages.filter((x) => chosen.has(x.id)).map((x) => x.id) });
                            });
                            row.dataset.title = p.title.toLowerCase();
                            return row;
                        }));
                    filter.addEventListener('input', () => { const q = filter.value.trim().toLowerCase(); list.querySelectorAll('[data-title]').forEach((r) => { r.hidden = !!q && !r.dataset.title.includes(q); }); });
                    return [filter, list, h('p', { class: 'be-help' }, `Wybrano: ${a.picked.length}. Kolejność na liście jak w drzewie stron (albo alfabetyczna).`)];
                };
                parts.push(panelSection('Źródło',
                    field('Pokaż podstrony', select(a.source, [['current', config.subpages?.contextPage ? 'Tej strony' : 'Bieżącej strony (tej, na której stoi lista)'], ['page', 'Wskazanej strony']], (v) => { set({ source: v }); renderSidebar(); })),
                    a.source === 'page' ? field('Strona', select(a.page || '', [['', '— wybierz stronę —'], ...pages.map((p) => [p.id, indent(p)])], (v) => set({ page: Number(v) || null }))) : null,
                    checkbox('Wybierz strony ręcznie', a.manual, (v) => { set({ manual: v }); renderSidebar(); }, 'Zamiast wszystkich podstron pokaże tylko zaznaczone strony.'),
                    ...(a.manual ? picker() : [])),
                panelSection('Ustawienia listy',
                    field('Sortowanie', select(a.sort, [['drzewo', 'Kolejność z drzewa stron'], ['alfabet', 'Alfabetycznie']], (v) => set({ sort: v }))),
                    field('Głębokość', select(a.depth, [[1, 'Tylko podstrony (dzieci)'], [2, 'Podstrony i ich podstrony (dzieci i wnuki)']], (v) => set({ depth: Number(v) }))),
                    field('Wygląd', select(a.layout, LIST_LAYOUTS, (v) => set({ layout: v }))),
                    h('p', { class: 'be-help' }, 'Strony nieopublikowane, wyłączone i ukryte na mapie strony są pomijane.')));
                break;
            }
            case 'materials':
                parts.push(panelSection('Ustawienia listy',
                    field('Grupa docelowa', select(a.group || '', [['', 'Wszystkie grupy'], ...Object.entries(config.materialGroups || {})], (v) => set({ group: v || null }))),
                    field('Typ materiału', select(a.type || '', [['', 'Wszystkie typy'], ...Object.entries(config.materialTypes || {})], (v) => set({ type: v || null }))),
                    field('Liczba kart', select(a.limit, [3, 6, 9, 12, 24].map((n) => [n, String(n)]), (v) => set({ limit: Number(v) }))),
                    h('p', { class: 'be-help' }, 'Karty jak na stronie „Materiały edukacyjne” — z linkiem do wszystkich materiałów. Pokazuje tylko opublikowane.')));
                break;
            case 'faqmodule': {
                const cats = config.faqCategories || [];
                const chosen = a.categories || [];
                // Podgląd pobiera sekcję z serwera — przy pisaniu tytułu/opisu odświeżamy go z opóźnieniem, nie po każdym znaku.
                const typed = (patch) => { updateAttrs(b, patch, { typing: true, rerender: false }); faqPreviewLater(b.id); };
                parts.push(panelSection('Pytania',
                    cats.length
                        ? h('fieldset', { class: 'be-fieldset' }, h('legend', null, 'Kategorie (bez zaznaczenia — wszystkie)'),
                            ...cats.map((c) => checkbox(c, chosen.includes(c), (on) => set({ categories: on ? [...chosen, c] : chosen.filter((x) => x !== c) }))))
                        : h('p', { class: 'be-help' }, 'Pytania nie mają kategorii — sekcja pokaże wszystkie opublikowane.'),
                    field('Liczba pytań', select(a.limit || '', [['', 'Wszystkie'], ...[3, 4, 5, 6, 8, 10, 12, 15, 20].map((n) => [n, String(n)])], (v) => set({ limit: Number(v) || null }))),
                    h('p', { class: 'be-help' }, 'Pytania i kategorie dodajesz w Treści → FAQ. Pokazuje tylko opublikowane.')),
                panelSection('Nagłówek sekcji',
                    field('Tytuł', textInput(a.title, (v) => typed({ title: v }), { placeholder: 'Najczęstsze pytania', maxlength: 120 })),
                    field('Opis pod tytułem', textInput(a.intro, (v) => typed({ intro: v }), { multiline: true, rows: 3, maxlength: 400 })),
                    field('Poziom nagłówka', select(a.level || 2, [[2, 'H2 — sekcja strony'], [3, 'H3 — podsekcja'], [4, 'H4']], (v) => set({ level: Number(v) })))));
                break;
            }
            case 'newslist':
                parts.push(panelSection('Ustawienia listy',
                    field('Kategoria', select(a.category || '', [['', 'Wszystkie kategorie'], ...(config.newsCategories || []).map((c) => [c.id, c.name])], (v) => set({ category: Number(v) || null }))),
                    field('Liczba wpisów', select(a.limit, [3, 4, 5, 6, 8, 10, 12, 15, 20, 30].map((n) => [n, String(n)]), (v) => set({ limit: Number(v) }))),
                    field('Sortowanie', select(a.sort, [['najnowsze', 'Od najnowszych'], ['alfabet', 'Alfabetycznie (spośród najnowszych)']], (v) => set({ sort: v }))),
                    field('Wygląd', select(a.layout, LIST_LAYOUTS, (v) => set({ layout: v }))),
                    h('p', { class: 'be-help' }, 'Pokazuje tylko opublikowane aktualności; szkice, zaplanowane i zarchiwizowane są pomijane.')));
                break;
            default:
                if (def.structured) {
                    const errs = S.blockErrors?.get(b.id);
                    if (errs?.length) {
                        parts.push(h('div', { class: 'be-warnings', role: 'alert' }, h('h3', {}, icon('circle-exclamation'), ' Popraw przed zapisem'),
                            h('ul', {}, ...errs.map((m) => h('li', {}, m)))));
                    }
                    parts.push(...structuredForm(b, def.structured));
                }
                break;
        }
        if (!PART_OF[b.type]) parts.push(scheduleSection(b));
        parts.push(panelSection(null, h('div', { class: 'be-grid-2' },
            h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => duplicateBlock(b.id) }, icon('copy'), ' Duplikuj'),
            h('button', { type: 'button', class: 'be-btn be-btn--ghost be-danger', onClick: () => removeBlock(b.id) }, icon('trash'), ' Usuń'))));
        return h('div', {}, ...parts);
    }

    // ── Odnośniki ──────────────────────────────────────────────────────────
    // Wybór odnośnika wewnętrznego — wzorzec ARIA „combobox z listą”: pole adresu
    // podpowiada opublikowane strony, aktualności i działania (szukanie po tytule
    // lub adresie), a wpisany ręcznie adres działa jak dotąd.
    const linkCache = new Map();
    let dialogSeq = 0;
    function fetchLinks(q) {
        const key = q.toLowerCase();
        if (!linkCache.has(key)) {
            const url = config.urls.links + (config.urls.links.includes('?') ? '&' : '?') + 'q=' + encodeURIComponent(q);
            linkCache.set(key, fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then((r) => (r.ok ? r.json() : Promise.reject(new Error('HTTP ' + r.status))))
                .catch((e) => { linkCache.delete(key); throw e; }));
        }
        return linkCache.get(key);
    }

    function linkPicker({ value = '', id, label = 'Adres' }) {
        const listId = id + '-list';
        const helpId = id + '-help';
        const status = h('p', { class: 'be-sr-only', role: 'status', 'aria-live': 'polite' });
        const chosen = h('p', { class: 'be-help be-link-chosen', hidden: true });
        const input = h('input', {
            type: 'text', class: 'be-input', id, value, placeholder: 'https://…, /strona albo tytuł', role: 'combobox',
            'aria-autocomplete': 'list', 'aria-expanded': 'false', 'aria-controls': listId, 'aria-describedby': helpId,
            autocomplete: 'off', spellcheck: 'false',
        });
        const list = h('ul', { class: 'be-combo-list', id: listId, role: 'listbox', 'aria-label': 'Strony, osoby, aktualności, działania, wydarzenia, pliki i kotwice', hidden: true });
        let items = [];
        let active = -1;
        let seq = 0;
        let escapedAt = 0;
        const isOpen = () => !list.hidden;
        const open = () => { list.hidden = false; input.setAttribute('aria-expanded', 'true'); };
        const close = () => { list.hidden = true; input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); active = -1; };
        const setActive = (i) => {
            active = i;
            [...list.children].forEach((li, j) => li.setAttribute('aria-selected', String(j === i)));
            if (i >= 0) {
                input.setAttribute('aria-activedescendant', `${listId}-${i}`);
                list.children[i]?.scrollIntoView({ block: 'nearest' });
            } else input.removeAttribute('aria-activedescendant');
        };
        const choose = (i) => {
            const it = items[i];
            if (!it) return;
            input.value = it.url;
            input.removeAttribute('aria-invalid');
            close();
            chosen.hidden = false;
            chosen.textContent = `Wybrano: ${it.title} (${it.kind.toLowerCase()})`;
            status.textContent = `Wybrano: ${it.title}, ${it.kind}.`;
            input.focus();
        };
        const search = async () => {
            const raw = input.value.trim();
            // Pełny adres (https://, mailto:, tel:) wpisany ręcznie — bez podpowiedzi.
            if (/^(https?:|mailto:|tel:|www\.)/i.test(raw)) { items = []; close(); return; }
            // Kotwice nagłówków tej treści (jak „Link do kotwicy…” w klasycznym edytorze).
            const anchorItems = (q) => {
                const out = [];
                walk(S.blocks, (b) => { if (b.type === 'heading' && b.attrs.anchor) out.push({ title: textOf(b.attrs.text) || b.attrs.anchor, url: '#' + b.attrs.anchor, kind: 'Kotwica' }); });
                const n = q.toLowerCase();
                return out.filter((a) => !n || a.title.toLowerCase().includes(n) || a.url.includes(n));
            };
            if (raw.startsWith('#')) { items = anchorItems(raw.slice(1)); showItems(raw); return; }
            // Ścieżka (/aktualnosci/nazwa) — szukamy po ostatnim członie adresu.
            const q = raw.startsWith('/') ? (raw.split(/[/?#]/).filter(Boolean).pop() || '') : raw;
            const my = ++seq;
            let data;
            try { data = await fetchLinks(q); } catch (e) {
                if (my === seq) { items = []; close(); status.textContent = 'Nie udało się wczytać podpowiedzi. Możesz wpisać adres ręcznie.'; }
                return;
            }
            if (my !== seq || document.activeElement !== input) return;
            items = [...anchorItems(q), ...(Array.isArray(data) ? data : [])];
            showItems(q);
        };
        const showItems = (q) => {
            list.replaceChildren(...items.map((it, i) => h('li', {
                id: `${listId}-${i}`, role: 'option', class: 'be-combo-option', 'aria-selected': 'false',
                onMousedown: (e) => { e.preventDefault(); choose(i); },
            }, h('span', { class: 'be-combo-title' }, it.title), h('span', { class: 'be-combo-meta' }, `${it.kind} · ${it.url}`))));
            if (!items.length) {
                close();
                status.textContent = q ? 'Brak pasujących stron. Możesz wpisać adres ręcznie.' : '';
                return;
            }
            open();
            setActive(-1);
            status.textContent = `${items.length} ${plural(items.length, 'podpowiedź', 'podpowiedzi', 'podpowiedzi')}. Strzałka w dół wybiera, Enter zatwierdza.`;
        };
        const searchSoon = debounce(search, 250);
        input.addEventListener('input', () => { chosen.hidden = true; input.removeAttribute('aria-invalid'); searchSoon(); });
        input.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (!isOpen()) { search().then(() => { if (isOpen()) setActive(0); }); return; }
                setActive((active + 1) % items.length);
            } else if (e.key === 'ArrowUp' && isOpen()) {
                e.preventDefault();
                setActive(active <= 0 ? items.length - 1 : active - 1);
            } else if (e.key === 'Enter' && isOpen() && active >= 0) {
                e.preventDefault();
                choose(active);
            } else if (e.key === 'Escape' && isOpen()) {
                // Esc zamyka najpierw listę, dopiero kolejny — okno dialogowe.
                e.preventDefault();
                e.stopPropagation();
                escapedAt = Date.now();
                close();
            } else if (e.key === 'Tab') close();
        });
        input.addEventListener('blur', close);
        const root = h('div', { class: 'be-field be-combo' },
            h('label', { for: id }, label),
            input,
            list,
            h('p', { id: helpId, class: 'be-help' }, 'Wpisz adres (https://…, /strona, mailto:…) albo zacznij pisać tytuł, aby wybrać z listy stronę, osobę, aktualność, działanie, wydarzenie albo plik do pobrania (strzałka w dół). „#” pokazuje kotwice nagłówków tej treści.'),
            chosen,
            status);
        return { root, input, escapedRecently: () => Date.now() - escapedAt < 400 };
    }
    const normalizeHref = (v) => (/^www\./i.test(v) ? 'https://' + v : v);
    const validHref = (v) => safeUrl(v) || /^www\./i.test(v);

    function openLinkDialog(el) {
        const sel = window.getSelection();
        if (!sel.rangeCount || !el.contains(sel.anchorNode)) { el.focus(); return; }
        const range = sel.getRangeAt(0).cloneRange();
        const existing = (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement).closest('a');
        if (range.collapsed && !existing) { announce('Zaznacz tekst, który ma być odnośnikiem'); return; }
        const picker = linkPicker({ value: existing?.getAttribute('href') || '', id: 'be-link-url' });
        const url = picker.input;
        const newTab = h('input', { type: 'checkbox', id: 'be-link-tab', checked: existing?.target === '_blank' });
        const error = h('p', { class: 'be-error', role: 'alert' });
        const dlg = h('dialog', { class: 'be-dialog be-dialog--small', 'aria-labelledby': 'be-link-title' });
        const restoreSel = () => { el.focus(); sel.removeAllRanges(); sel.addRange(range); };
        const finish = () => { dlg.close(); dlg.remove(); };
        dlg.append(h('form', { method: 'dialog', onSubmit: (e) => {
            e.preventDefault();
            const v = url.value.trim();
            if (!validHref(v)) { error.textContent = 'Podaj adres zaczynający się od https://, / , mailto: lub tel: albo wybierz stronę z listy.'; url.setAttribute('aria-invalid', 'true'); url.focus(); return; }
            const href = normalizeHref(v);
            finish();
            restoreSel();
            if (existing) { pushHistory(); existing.setAttribute('href', href); } else document.execCommand('createLink', false, href);
            const a = existing || (window.getSelection().anchorNode?.parentElement?.closest('a'));
            if (a) { if (newTab.checked) { a.target = '_blank'; a.rel = 'noopener'; } else { a.removeAttribute('target'); a.removeAttribute('rel'); } }
            el.dispatchEvent(new Event('input', { bubbles: true }));
        } },
        h('h2', { id: 'be-link-title' }, existing ? 'Edytuj odnośnik' : 'Wstaw odnośnik'),
        picker.root,
        h('div', { class: 'be-check' }, newTab, h('label', { for: 'be-link-tab' }, 'Otwórz w nowej karcie')),
        error,
        h('div', { class: 'be-dialog-actions' },
            existing ? h('button', { type: 'button', class: 'be-btn be-btn--ghost be-danger', onClick: () => { finish(); restoreSel(); const r = document.createRange(); r.selectNodeContents(existing); sel.removeAllRanges(); sel.addRange(r); document.execCommand('unlink'); el.dispatchEvent(new Event('input', { bubbles: true })); } }, icon('link-slash'), ' Usuń odnośnik') : null,
            h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: () => { finish(); restoreSel(); } }, 'Anuluj'),
            h('button', { type: 'submit', class: 'be-btn be-btn--primary' }, 'Zastosuj'))));
        dlg.addEventListener('cancel', (e) => { e.preventDefault(); if (picker.escapedRecently()) return; finish(); restoreSel(); });
        document.body.append(dlg);
        dlg.showModal();
        url.focus();
        url.select();
    }

    // Znaki specjalne i emoji (jak „charmap” / „emoticons” w klasycznym edytorze). Siatka przycisków
    // z nazwami dla czytnika ekranu; wybrany znak wstawia się w miejscu kursora.
    const CHARS = [['„', 'cudzysłów otwierający'], ['”', 'cudzysłów zamykający'], ['«', 'cudzysłów ostrokątny lewy'], ['»', 'cudzysłów ostrokątny prawy'], ['–', 'półpauza'], ['—', 'pauza'], ['…', 'wielokropek'], ['\u00a0', 'twarda spacja'],
        ['·', 'kropka środkowa'], ['•', 'punktor'], ['§', 'paragraf'], ['©', 'copyright'], ['®', 'znak zastrzeżony'], ['™', 'znak towarowy'], ['°', 'stopień'], ['±', 'plus minus'],
        ['×', 'razy'], ['÷', 'dzielone'], ['≈', 'około'], ['≠', 'różne'], ['≤', 'mniejsze lub równe'], ['≥', 'większe lub równe'], ['€', 'euro'], ['£', 'funt'],
        ['¼', 'jedna czwarta'], ['½', 'jedna druga'], ['¾', 'trzy czwarte'], ['²', 'do kwadratu'], ['³', 'do sześcianu'], ['‰', 'promil'], ['№', 'numer'], ['′', 'prim'],
        ['→', 'strzałka w prawo'], ['←', 'strzałka w lewo'], ['↑', 'strzałka w górę'], ['↓', 'strzałka w dół'], ['✓', 'ptaszek'], ['✗', 'krzyżyk'], ['★', 'gwiazdka'], ['♥', 'serce']];
    const EMOJI = [['😀', 'uśmiech'], ['😊', 'zadowolenie'], ['😉', 'mrugnięcie'], ['😍', 'zachwyt'], ['🤔', 'zamyślenie'], ['😢', 'smutek'], ['😮', 'zdziwienie'], ['🙏', 'dziękuję'],
        ['👍', 'kciuk w górę'], ['👏', 'brawa'], ['🙌', 'hura'], ['💪', 'siła'], ['🤝', 'uścisk dłoni'], ['👋', 'cześć'], ['❤️', 'czerwone serce'], ['💙', 'niebieskie serce'],
        ['🎉', 'gratulacje'], ['✨', 'iskry'], ['⭐', 'gwiazda'], ['🔥', 'ogień'], ['✅', 'zrobione'], ['❌', 'błąd'], ['⚠️', 'uwaga'], ['ℹ️', 'informacja'],
        ['📢', 'ogłoszenie'], ['📅', 'kalendarz'], ['⏰', 'budzik'], ['📍', 'miejsce'], ['📞', 'telefon'], ['✉️', 'koperta'], ['📄', 'dokument'], ['🔗', 'link'],
        ['💡', 'pomysł'], ['🎓', 'edukacja'], ['📚', 'książki'], ['💻', 'komputer'], ['♿', 'dostępność'], ['🦻', 'aparat słuchowy'], ['🦯', 'biała laska'], ['🌍', 'świat']];
    function openCharDialog(el, kind) {
        const sel = window.getSelection();
        const range = sel.rangeCount ? sel.getRangeAt(0).cloneRange() : null;
        const n = ++dialogSeq;
        const set = kind === 'emoji' ? EMOJI : CHARS;
        const title = kind === 'emoji' ? 'Wstaw emoji' : 'Wstaw znak specjalny';
        const dlg = h('dialog', { class: 'be-dialog be-dialog--small', 'aria-labelledby': `be-char-title-${n}` });
        const restore = () => { el.focus(); if (range) { sel.removeAllRanges(); sel.addRange(range); } };
        const done = (ch) => {
            dlg.close(); dlg.remove(); restore();
            if (ch) { document.execCommand('insertText', false, ch); el.dispatchEvent(new Event('input', { bubbles: true })); announce('Wstawiono: ' + set.find(([c]) => c === ch)[1]); }
        };
        const grid = h('div', { class: 'be-char-grid', role: 'group', 'aria-label': title },
            ...set.map(([ch, name]) => h('button', { type: 'button', class: 'be-char', 'aria-label': name, title: name, onClick: () => done(ch) }, ch === '\u00a0' ? '⍽' : ch)));
        // Strzałki przesuwają fokus po siatce.
        grid.addEventListener('keydown', (e) => {
            const btns = [...grid.querySelectorAll('button')];
            const i = btns.indexOf(document.activeElement);
            const step = { ArrowRight: 1, ArrowLeft: -1, ArrowDown: 8, ArrowUp: -8 }[e.key];
            if (i < 0 || !step) return;
            e.preventDefault();
            btns[Math.max(0, Math.min(btns.length - 1, i + step))].focus();
        });
        dlg.append(h('h2', { id: `be-char-title-${n}` }, title), grid,
            h('div', { class: 'be-dialog-actions' }, h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: () => done(null) }, 'Anuluj')));
        dlg.addEventListener('cancel', (e) => { e.preventDefault(); done(null); });
        document.body.append(dlg);
        dlg.showModal();
        grid.querySelector('button').focus();
    }

    // Okno wyboru adresu dla pól inspektora (przyciski, odnośnik obrazu).
    // Zwraca wybrany adres albo null (anulowano). Fokus wraca do wywołującego.
    function openLinkPickerDialog(current, title = 'Wybierz stronę') {
        return new Promise((resolve) => {
            const n = ++dialogSeq;
            const picker = linkPicker({ value: current || '', id: `be-pick-url-${n}` });
            const error = h('p', { class: 'be-error', role: 'alert' });
            const dlg = h('dialog', { class: 'be-dialog be-dialog--small', 'aria-labelledby': `be-pick-title-${n}` });
            const done = (v) => { dlg.close(); dlg.remove(); resolve(v); };
            dlg.append(h('form', { onSubmit: (e) => {
                e.preventDefault();
                const v = picker.input.value.trim();
                if (!validHref(v)) { error.textContent = 'Wybierz stronę z listy albo podaj adres zaczynający się od https://, / , mailto: lub tel:'; picker.input.setAttribute('aria-invalid', 'true'); picker.input.focus(); return; }
                done(normalizeHref(v));
            } },
            h('h2', { id: `be-pick-title-${n}` }, title),
            picker.root,
            error,
            h('div', { class: 'be-dialog-actions' },
                h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: () => done(null) }, 'Anuluj'),
                h('button', { type: 'submit', class: 'be-btn be-btn--primary' }, 'Zastosuj'))));
            dlg.addEventListener('cancel', (e) => { e.preventDefault(); if (picker.escapedRecently()) return; done(null); });
            document.body.append(dlg);
            dlg.showModal();
            picker.input.focus();
            picker.input.select();
        });
    }

    // ── Tekst alternatywny po wstawieniu obrazu ────────────────────────────
    // Okno pojawia się od razu po przesłaniu / wybraniu obrazu. „Pomiń” zostawia
    // obraz bez opisu (uwaga dostępności pozostaje na liście). Zwraca
    // { alt, decorative }, null (pominięto) albo 'skip-all' (galeria).
    function promptAltText({ url, alt = '', decorative = false, allowDecorative = true, position = null }) {
        return new Promise((resolve) => {
            const n = ++dialogSeq;
            const ids = { title: `be-alt-title-${n}`, intro: `be-alt-intro-${n}`, ta: `be-alt-${n}`, help: `be-alt-${n}-help`, deco: `be-alt-deco-${n}` };
            const ta = h('textarea', { class: 'be-input', id: ids.ta, rows: '3', 'aria-describedby': ids.help });
            ta.value = alt || '';
            const deco = allowDecorative ? h('input', { type: 'checkbox', id: ids.deco, checked: decorative, 'aria-describedby': ids.deco + '-help' }) : null;
            const error = h('p', { class: 'be-error', role: 'alert' });
            const dlg = h('dialog', { class: 'be-dialog be-dialog--small', 'aria-labelledby': ids.title, 'aria-describedby': ids.intro });
            const done = (v) => { dlg.close(); dlg.remove(); resolve(v); };
            const sync = () => { if (deco) ta.disabled = deco.checked; };
            deco?.addEventListener('change', () => { sync(); error.textContent = ''; });
            dlg.append(h('form', { onSubmit: (e) => {
                e.preventDefault();
                const isDeco = !!deco?.checked;
                const v = ta.value.trim();
                if (!isDeco && !v) {
                    error.textContent = allowDecorative ? 'Wpisz opis, zaznacz „Obraz dekoracyjny” albo wybierz „Pomiń”.' : 'Wpisz opis albo wybierz „Pomiń”.';
                    ta.setAttribute('aria-invalid', 'true');
                    ta.focus();
                    return;
                }
                done({ alt: isDeco ? '' : v, decorative: isDeco });
            } },
            h('h2', { id: ids.title }, position ? `Opisz zdjęcie ${position[0]} z ${position[1]}` : 'Opisz obraz'),
            h('p', { id: ids.intro, class: 'be-help' }, 'Tekst alternatywny odczyta czytnik ekranu osobom, które nie widzą obrazu. Pojawi się też, gdy obraz się nie wczyta.'),
            h('img', { src: url, alt: '', class: 'be-alt-thumb' }),
            h('div', { class: 'be-field' },
                h('label', { for: ids.ta }, 'Tekst alternatywny'),
                ta,
                h('p', { id: ids.help, class: 'be-help' }, 'Opisz, co widać i dlaczego to ważne w tym miejscu — zwykle wystarczy jedno zdanie. Nie zaczynaj od „Zdjęcie…”. Tekst widoczny na grafice przepisz w całości.')),
            deco ? h('div', { class: 'be-check' }, deco, h('label', { for: ids.deco }, 'Obraz dekoracyjny'),
                h('p', { id: ids.deco + '-help', class: 'be-help' }, 'Zaznacz, jeśli obraz nic nie wnosi do treści (ozdobnik, tło) — czytnik ekranu go pominie.')) : null,
            error,
            h('div', { class: 'be-dialog-actions' },
                position && position[1] > 1 ? h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: () => done('skip-all') }, 'Pomiń wszystkie') : null,
                h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: () => done(null) }, 'Pomiń'),
                h('button', { type: 'submit', class: 'be-btn be-btn--primary' }, 'Zapisz opis'))));
            dlg.addEventListener('cancel', (e) => { e.preventDefault(); done(null); });
            document.body.append(dlg);
            dlg.showModal();
            sync();
            (ta.disabled ? deco : ta).focus();
        });
    }

    // Obraz w bloku „Obraz”: ustaw adres, zapytaj o opis, wróć fokusem do bloku.
    async function setImageWithAlt(b, url, { alt = '', decorative = false } = {}) {
        let cur = find(b.id)?.block;
        if (!cur) return;
        updateAttrs(cur, { url, alt: alt || '', decorative });
        const r = await promptAltText({ url, alt, decorative });
        cur = find(b.id)?.block;
        if (!cur) return;
        if (r && typeof r === 'object') { updateAttrs(cur, { alt: r.alt, decorative: r.decorative }); announce('Zapisano opis obrazu'); } else if (!alt && !decorative) announce('Pominięto opis obrazu — uwaga dostępności pozostaje na liście.');
        selectBlock(cur.id, { focusWrapper: true });
    }

    // Zdjęcia do galerii: opis każdego po kolei (z możliwością pominięcia wszystkich).
    async function addGalleryImages(b, images) {
        if (!images.length) return;
        const out = [];
        let skipAll = false;
        for (let i = 0; i < images.length; i++) {
            const img = { url: images[i].url, alt: images[i].alt || '', caption: '' };
            if (!skipAll) {
                const r = await promptAltText({ url: img.url, alt: img.alt, allowDecorative: false, position: [i + 1, images.length] });
                if (r === 'skip-all') skipAll = true;
                else if (r) img.alt = r.alt;
            }
            out.push(img);
        }
        const cur = find(b.id)?.block;
        if (!cur) return;
        updateAttrs(cur, { images: [...cur.attrs.images, ...out] });
        announce(`Dodano ${out.length} ${plural(out.length, 'zdjęcie', 'zdjęcia', 'zdjęć')} do galerii`);
        selectBlock(cur.id, { focusWrapper: true });
    }

    // ── Multimedia ─────────────────────────────────────────────────────────
    async function uploadFiles(files) {
        const out = [];
        for (const file of files) {
            const fd = new FormData();
            fd.append('file', file);
            announce('Przesyłanie: ' + file.name);
            try {
                const res = await apiFetch(config.urls.upload, { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': CSRF, Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(json.errors?.file?.[0] || json.message || 'Nie udało się przesłać pliku.');
                out.push({ url: json.url, name: file.name, alt: '', id: json.id });
                mediaCache = null;
            } catch (e) {
                S.error = e.message;
                updateTopbar();
            }
        }
        if (out.length) announce(`Przesłano ${out.length} ${plural(out.length, 'plik', 'pliki', 'plików')}`);
        return out;
    }

    let mediaCache = null;
    function openMediaLibrary({ multiple = false } = {}) {
        return new Promise((resolve) => {
            const chosen = new Map();
            const grid = h('div', { class: 'be-media-grid', role: 'list' }, h('p', { class: 'be-muted' }, 'Wczytywanie…'));
            const search = h('input', { type: 'search', class: 'be-input', placeholder: 'Szukaj po nazwie lub opisie', 'aria-label': 'Szukaj w bibliotece' });
            const fileInput = h('input', { type: 'file', accept: 'image/*', multiple, class: 'be-sr-only', tabindex: '-1', 'aria-hidden': 'true' });
            const count = h('span', { class: 'be-muted', 'aria-live': 'polite' });
            const dlg = h('dialog', { class: 'be-dialog', 'aria-labelledby': 'be-media-title' });
            const done = (result) => { dlg.close(); dlg.remove(); resolve(result); };
            let items = [];
            const draw = () => {
                const q = search.value.trim().toLowerCase();
                const list = items.filter((m) => !q || (m.file_name + ' ' + (m.alt || '')).toLowerCase().includes(q));
                grid.replaceChildren(...(list.length ? list.map((m) => h('div', { role: 'listitem' }, h('button', {
                    type: 'button', class: 'be-media-item', 'aria-pressed': String(chosen.has(m.url)),
                    onClick: () => {
                        if (!multiple) { done([{ url: m.url, alt: m.alt || '', id: m.id }]); return; }
                        chosen.has(m.url) ? chosen.delete(m.url) : chosen.set(m.url, { url: m.url, alt: m.alt || '', id: m.id });
                        draw();
                    },
                }, h('img', { src: m.url, alt: '', loading: 'lazy' }), h('span', {}, m.alt || m.file_name)))) : [h('p', { class: 'be-muted' }, 'Brak obrazów.')]));
                count.textContent = multiple ? `Wybrano: ${chosen.size}` : '';
            };
            fileInput.addEventListener('change', async () => {
                const up = await uploadFiles([...fileInput.files]);
                if (!multiple && up[0]) { done(up); return; }
                up.forEach((u) => chosen.set(u.url, u));
                items = [...up.map((u) => ({ url: u.url, file_name: u.name, alt: '' })), ...items];
                draw();
            });
            search.addEventListener('input', draw);
            dlg.append(
                h('div', { class: 'be-dialog-head' },
                    h('h2', { id: 'be-media-title' }, 'Biblioteka mediów'),
                    h('button', { type: 'button', class: 'be-btn be-btn--icon', 'aria-label': 'Zamknij', onClick: () => done([]) }, icon('xmark'))),
                h('div', { class: 'be-row' }, search, h('button', { type: 'button', class: 'be-btn be-btn--secondary', onClick: () => fileInput.click() }, icon('upload'), ' Prześlij'), fileInput),
                grid,
                multiple ? h('div', { class: 'be-dialog-actions' }, count,
                    h('button', { type: 'button', class: 'be-btn be-btn--ghost', onClick: () => done([]) }, 'Anuluj'),
                    h('button', { type: 'button', class: 'be-btn be-btn--primary', onClick: () => done([...chosen.values()]) }, 'Wstaw wybrane')) : null);
            dlg.addEventListener('cancel', (e) => { e.preventDefault(); done([]); });
            document.body.append(dlg);
            dlg.showModal();
            search.focus();
            (mediaCache ||= fetch(config.urls.images, { headers: { Accept: 'application/json' } }).then((r) => (r.ok ? r.json() : [])).catch(() => []))
                .then((data) => { items = data; draw(); });
        });
    }

    // ── Skróty klawiszowe ──────────────────────────────────────────────────
    function openShortcuts() {
        const rows = [
            [mod + '+S', 'Zapisz'], [mod + '+Z', 'Cofnij'], [mod + '+Shift+Z', 'Ponów'],
            ['/', 'W pustym akapicie: wybór bloku'], ['## , - , 1. , >', 'W pustym akapicie: nagłówek, lista, lista numerowana, cytat'],
            [mod + '+B / I / K', 'Pogrubienie, kursywa, odnośnik'], ['Shift+Enter', 'Nowa linia w tym samym bloku'],
            ['Esc', 'W tekście bloku: tryb nawigacji (strzałki — wybór bloku, Enter — edycja, Delete — usuń)'],
            ['Esc', 'W lewym panelu (Dodaj blok, Widok listy, Dostępność): zamknij panel i wróć tam, skąd go otwarto'],
            ['Alt+F10', 'Przejdź do paska narzędzi bloku'], ['Alt+Shift+↑ / ↓', 'Przenieś blok w górę / w dół'],
            [mod + '+Shift+D', 'Duplikuj blok'], ['Shift+Alt+Z', 'Usuń blok'], ['Alt+L', 'Zamień zaznaczone linie „- …” lub „1. …” na listę'],
            [mod + '+C / X / V', 'W trybie nawigacji (Esc): kopiuj, wytnij, wklej cały blok'],
        ];
        const dlg = h('dialog', { class: 'be-dialog be-dialog--small', 'aria-labelledby': 'be-keys-title' },
            h('div', { class: 'be-dialog-head' }, h('h2', { id: 'be-keys-title' }, 'Skróty klawiszowe'), h('button', { type: 'button', class: 'be-btn be-btn--icon', 'aria-label': 'Zamknij', onClick: () => { dlg.close(); dlg.remove(); } }, icon('xmark'))),
            h('dl', { class: 'be-keys' }, ...rows.flatMap(([k, d]) => [h('dt', {}, h('kbd', {}, k)), h('dd', {}, d)])));
        dlg.addEventListener('close', () => dlg.remove());
        document.body.append(dlg);
        dlg.showModal();
    }

    document.addEventListener('keydown', (e) => {
        if (document.querySelector('dialog[open]')) return;
        const modKey = e.ctrlKey || e.metaKey;
        const k = e.key.toLowerCase();
        const inField = e.target.matches?.('input, textarea, select');
        if (modKey && k === 's') { e.preventDefault(); save(); return; }
        if (modKey && k === 'z' && !inField) { e.preventDefault(); e.shiftKey ? redo() : undo(); return; }
        if (modKey && k === 'y' && !inField) { e.preventDefault(); redo(); return; }
        if (!S.selectedId) return;
        if (e.altKey && e.shiftKey && (e.key === 'ArrowUp' || e.key === 'ArrowDown')) { e.preventDefault(); moveBlock(S.selectedId, e.key === 'ArrowUp' ? -1 : 1); return; }
        if (modKey && e.shiftKey && k === 'd') { e.preventDefault(); duplicateBlock(S.selectedId); return; }
        if (e.altKey && e.shiftKey && (k === 'z' || e.code === 'KeyZ')) { e.preventDefault(); removeBlock(S.selectedId); return; }
        if (e.altKey && e.key === 'F10') { e.preventDefault(); toolbar.querySelector('button')?.focus(); }
    });
    // Strzałki w pasku narzędzi (roving).
    toolbar.addEventListener('keydown', (e) => {
        if (!['ArrowLeft', 'ArrowRight'].includes(e.key) || e.target.closest('.be-menu')) return;
        const all = [...toolbar.querySelectorAll('.be-tool:not(.be-tool--static):not(.be-drag)')].filter((b) => !b.closest('.be-menu'));
        const i = all.indexOf(e.target);
        if (i < 0) return;
        e.preventDefault();
        all[(i + (e.key === 'ArrowRight' ? 1 : -1) + all.length) % all.length].focus();
    });
    toolbar.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !e.target.closest('.be-menu')) { e.preventDefault(); e.stopPropagation(); const w = wrapperOf(S.selectedId); const ed = w && editablesIn(w)[0]; ed ? placeCaret(ed, false) : w?.focus(); }
    });

    // ── Zapis ──────────────────────────────────────────────────────────────
    async function save({ draft = false } = {}) {
        if (S.saving) return;
        if (!S.title.trim()) { S.error = L.titleRequired; updateTopbar(); titleEl.focus(); return; }
        S.saving = true;
        S.error = null;
        updateTopbar();
        const rev = S.rev;
        // Ustawienia panelu bocznego w chwili wysłania — po odpowiedzi odróżniamy to, co zmieniono w trakcie zapisu.
        const sentSettings = S.settings ? JSON.parse(JSON.stringify(S.settings)) : null;
        const sentSkipRedirect = !!S.skipSlugRedirect;
        try {
            const res = await apiFetch(config.urls.save, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({
                    title: S.title.trim(), meta_description: S.meta, blocks: serialize(S.blocks),
                    ...(typeForm ? { fields: typeFieldsData() } : {}),
                    ...(S.settings && (S.settingsDirty || draft) ? { settings: { ...S.settings, draft }, skip_slug_redirect: !!S.skipSlugRedirect } : {}),
                }),
            });
            const json = await res.json().catch(() => ({}));
            if (res.status === 419) throw new Error('Sesja wygasła. Skopiuj zmiany i odśwież stronę.');
            S.blockErrors = new Map();
            if (res.status === 422 && json.blockErrors?.length) showBlockErrors(json.blockErrors);
            if (!res.ok) throw new Error(Object.values(json.errors || {})[0]?.[0] || json.message || 'Nie udało się zapisać zmian.');
            await saveNewsSettings();
            // Zmiany wprowadzone w trakcie zapisu nie były w wysłanych danych — zostają „niezapisane” i w kopii roboczej.
            const untouched = S.rev === rev;
            if (untouched) S.dirty = false;
            if (json.settings) {
                const wasRequested = S.settings?.is_published && !draft;
                // Pola ustawień zmienione w trakcie zapisu zostają lokalne i „niezapisane”; resztę (adres po normalizacji,
                // zatwierdzanie, zdjęcie) bierzemy z odpowiedzi.
                const merged = mergeSavedSettings(json.settings, sentSettings, S.settings);
                S.settings = merged.settings;
                config.settings.values = JSON.parse(JSON.stringify(json.settings));
                config.settings.wasPublished = json.settings.is_published;
                if (!merged.edited) {
                    S.settingsDirty = false;
                    if (!!S.skipSlugRedirect === sentSkipRedirect) S.skipSlugRedirect = false;
                }
                config.page.is_published = json.settings.is_published;
                if (wasRequested && json.settings.pending_approval) announce('Zapisano. Publikacja czeka na zatwierdzenie.');
                if (S.sidebarTab === 'page') renderSidebar();
            }
            S.savedAt = json.saved_at || new Date().toLocaleTimeString('pl-PL', { hour: '2-digit', minute: '2-digit' });
            if (untouched) clearDraft();
            announce(untouched ? 'Zapisano zmiany' : 'Zapisano. Zmiany wprowadzone w trakcie zapisu nie są jeszcze zapisane — zapisz ponownie.');
        } catch (e) {
            S.error = e.message || 'Nie udało się zapisać zmian.';
        } finally {
            S.saving = false;
            updateTopbar();
        }
    }
    // Błędy bloków strukturalnych z serwera (ścieżka „blocks.2.inner.0”): komunikaty przy bloku, pierwszy zaznaczony.
    function showBlockErrors(list) {
        for (const err of list) {
            const parts = String(err.path).split('.').slice(1);
            let blocks = S.blocks; let target = null;
            for (let i = 0; i < parts.length; i++) {
                if (parts[i] === 'inner') { blocks = target?.inner || []; continue; }
                target = blocks[Number(parts[i])];
                if (!target) break;
            }
            if (!target) continue;
            S.blockErrors.set(target.id, [...(S.blockErrors.get(target.id) || []), err.message]);
        }
        const first = S.blockErrors.keys().next().value;
        if (first) {
            S.sidebarOpen = true;
            S.sidebarTab = 'block';
            S.selectedId = null;
            selectBlock(first, { focusWrapper: true });
        }
    }
    window.addEventListener('beforeunload', (e) => { if (S.dirty) { e.preventDefault(); e.returnValue = ''; } });

    // ── Start ──────────────────────────────────────────────────────────────
    if (!S.blocks.length) S.blocks.push(block('paragraph'));
    let draftOffer = readDraft();
    renderAll();
    if (!S.title.trim()) titleEl.focus();
}
