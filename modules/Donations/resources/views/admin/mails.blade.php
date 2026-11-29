@extends('admin.layout')
@section('title', 'E-maile do darczyńców')
@section('content')
    @include('donations::admin.partials.nav')
    @php [$msgTitle, $msgWhen] = $messages[$key]; @endphp
    <p class="mb-4 text-sm text-muted">Maile, które moduł wysyła darczyńcom. Treść piszesz jak w edytorze tekstu: pogrubienia, nagłówki, listy, linki i przyciski. Słowa z dwukropkiem, np. <code>:name</code>, to zmienne: w mailu pojawi się w ich miejscu imię, kwota albo nazwa zbiórki. Podgląd obok pokazuje mail z przykładowymi danymi.</p>

    <div class="grid gap-6 lg:grid-cols-4">
        <nav aria-label="Wiadomości" class="lg:col-span-1">
            <ul class="space-y-1 text-sm">
                @foreach ($messages as $k => [$title, $when])
                    <li><a href="{{ route('admin.donations_module.mails.edit', ['wiadomosc' => $k, 'jezyk' => $locale]) }}" @if ($k === $key) aria-current="page" @endif
                        class="block rounded-md px-3 py-2 font-bold {{ $k === $key ? 'bg-brand-dark text-white' : 'bg-white text-ink hover:bg-brand-light' }}">
                        {{ $title }}@if ($changed[$k])<span class="block text-xs font-normal">zmieniony</span>@endif</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="space-y-6 lg:col-span-3">
            <section class="rounded-md bg-white p-5" aria-labelledby="dn-mail-h">
                <h2 id="dn-mail-h" class="text-lg font-bold">{{ $msgTitle }}</h2>
                <p class="mb-4 text-sm text-muted">{{ $msgWhen }} @if ($isDefault) Teraz: tekst domyślny. @endif</p>

                @if (count($locales) > 1)
                    <nav aria-label="Język wiadomości" class="mb-4">
                        <ul class="flex flex-wrap gap-1 text-sm">
                            @foreach ($locales as $code => $name)
                                <li><a href="{{ route('admin.donations_module.mails.edit', ['wiadomosc' => $key, 'jezyk' => $code]) }}" @if ($code === $locale) aria-current="page" @endif
                                    class="inline-block rounded-md px-3 py-1.5 font-bold {{ $code === $locale ? 'bg-ink text-white' : 'bg-gray-100 text-ink hover:bg-brand-light' }}">{{ $name }}</a></li>
                            @endforeach
                        </ul>
                    </nav>
                @endif

                <div style="display:grid;gap:1.5rem;grid-template-columns:repeat(auto-fit,minmax(min(100%,24rem),1fr))">
                    <form method="POST" action="{{ route('admin.donations_module.mails.update') }}" id="dn-mail-form" class="space-y-4">
                        @csrf @method('PUT')
                        <input type="hidden" name="key" value="{{ $key }}">
                        <input type="hidden" name="locale" value="{{ $locale }}">
                        <div>
                            <label for="dn-mail-subject" class="mb-1 block text-sm font-bold">Temat</label>
                            <input id="dn-mail-subject" name="subject" type="text" maxlength="255" value="{{ old('subject', $subject) }}" class="w-full rounded-md border-2 border-gray-400 px-3 py-2">
                        </div>

                        <div>
                            <p id="dn-mail-body-label" class="mb-1 text-sm font-bold">Treść</p>
                            <div role="toolbar" aria-label="Formatowanie treści maila" aria-controls="dn-mail-editor" class="dn-mail-toolbar">
                                <button type="button" data-cmd="bold" title="Pogrubienie (Ctrl+B)"><i class="fa-solid fa-bold" aria-hidden="true"></i><span class="sr-only">Pogrubienie</span></button>
                                <button type="button" data-cmd="italic" title="Kursywa (Ctrl+I)"><i class="fa-solid fa-italic" aria-hidden="true"></i><span class="sr-only">Kursywa</span></button>
                                <button type="button" data-block="h2" title="Nagłówek"><i class="fa-solid fa-heading" aria-hidden="true"></i><span class="sr-only">Nagłówek</span></button>
                                <button type="button" data-block="p" title="Zwykły akapit"><i class="fa-solid fa-paragraph" aria-hidden="true"></i><span class="sr-only">Zwykły akapit</span></button>
                                <button type="button" data-cmd="insertUnorderedList" title="Lista punktowana"><i class="fa-solid fa-list-ul" aria-hidden="true"></i><span class="sr-only">Lista punktowana</span></button>
                                <button type="button" data-cmd="insertOrderedList" title="Lista numerowana"><i class="fa-solid fa-list-ol" aria-hidden="true"></i><span class="sr-only">Lista numerowana</span></button>
                                <button type="button" data-action="link" title="Link"><i class="fa-solid fa-link" aria-hidden="true"></i><span class="sr-only">Wstaw link</span></button>
                                <button type="button" data-action="button" title="Przycisk"><i class="fa-solid fa-square-arrow-up-right" aria-hidden="true"></i> Przycisk</button>
                                <button type="button" data-cmd="unlink" title="Usuń link"><i class="fa-solid fa-link-slash" aria-hidden="true"></i><span class="sr-only">Usuń link</span></button>
                                <label class="sr-only" for="dn-mail-var">Wstaw zmienną</label>
                                <select id="dn-mail-var">
                                    <option value="">Wstaw zmienną…</option>
                                    @foreach ($variables as $v => $label)<option value="{{ $v }}">:{{ $v }} ({{ $label }})</option>@endforeach
                                </select>
                            </div>
                            <div id="dn-mail-editor" class="dn-mail-editor" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="dn-mail-body-label" aria-describedby="dn-mail-help">{!! $bodyHtml !!}</div>
                            <textarea name="body" id="dn-mail-body" hidden>{{ old('body', $bodyHtml) }}</textarea>
                            <p id="dn-mail-help" class="mt-1 text-xs text-muted">Enter zaczyna nowy akapit, Shift+Enter nową linię. Przycisk to wyróżniony link, np. do strony zarządzania wpłatami (adres <code>:manage_url</code>).</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="submit" class="rounded-md bg-brand-dark px-4 py-2 font-bold text-white hover:bg-ink">Zapisz</button>
                            <button type="button" id="dn-mail-test" class="rounded-md bg-white px-4 py-2 font-bold text-ink ring-2 ring-inset ring-gray-400 hover:bg-brand-light">Wyślij test do mnie</button>
                            @unless ($isDefault)
                                <button type="submit" name="reset" value="1" class="rounded-md px-3 py-2 text-sm font-bold text-ink underline" onclick="return confirm('Przywrócić domyślny temat i treść tej wiadomości w tym języku?')">Przywróć tekst domyślny</button>
                            @endunless
                        </div>
                        <p id="dn-mail-status" role="status" aria-live="polite" class="text-sm font-bold"></p>
                    </form>

                    <div>
                        <p class="mb-1 text-sm font-bold">Podgląd <span class="font-normal text-muted">(przykładowe dane)</span></p>
                        <p class="mb-2 text-sm">Temat: <strong id="dn-mail-preview-subject">{{ $subject }}</strong></p>
                        <iframe id="dn-mail-preview" title="Podgląd maila z przykładowymi danymi" class="w-full rounded-md bg-gray-100" style="height:560px;border:0"></iframe>
                    </div>
                </div>
            </section>

            @if ($canLayout)
                <section class="rounded-md bg-white p-5" aria-labelledby="dn-mail-layout-h">
                    <h2 id="dn-mail-layout-h" class="text-lg font-bold">Wygląd maili</h2>
                    <p class="mb-4 text-sm text-muted">Wspólny dla wszystkich wiadomości: logo na górze, kolor paska i przycisków, stopka (np. adres i numer KRS). Zmiany widać od razu w podglądzie.</p>
                    <form method="POST" action="{{ route('admin.donations_module.mails.layout') }}" class="grid gap-4 md:grid-cols-2" id="dn-mail-layout">
                        @csrf @method('PUT')
                        <div class="md:col-span-2">
                            <label for="dn-mail-logo" class="mb-1 block text-sm font-bold">Adres logo</label>
                            <input id="dn-mail-logo" name="mail_logo" type="text" value="{{ old('mail_logo', $settings['mail_logo']) }}" placeholder="https://… albo /storage/…" class="w-full rounded-md border-2 border-gray-400 px-3 py-2">
                            <p class="mt-1 text-xs text-muted">Plik PNG lub JPG z biblioteki mediów (skopiuj jego adres). Tekst alternatywny logo to nazwa organizacji z ustawień modułu. Puste pole = bez logo.</p>
                        </div>
                        <div>
                            <label for="dn-mail-accent" class="mb-1 block text-sm font-bold">Kolor paska i przycisków</label>
                            <input id="dn-mail-accent" name="mail_accent" type="color" value="{{ old('mail_accent', $layout['accent']) }}" class="h-10 w-20 rounded-md border-2 border-gray-400">
                            <p class="mt-1 text-xs text-muted">Kolor tekstu na przycisku (biały albo czarny) moduł dobiera sam, żeby był czytelny.</p>
                        </div>
                        <div>
                            <label for="dn-mail-footer" class="mb-1 block text-sm font-bold">Stopka</label>
                            <textarea id="dn-mail-footer" name="mail_footer" rows="3" maxlength="1000" class="w-full rounded-md border-2 border-gray-400 px-3 py-2">{{ old('mail_footer', $settings['mail_footer']) }}</textarea>
                        </div>
                        <div class="md:col-span-2"><button type="submit" class="rounded-md bg-brand-dark px-4 py-2 font-bold text-white hover:bg-ink">Zapisz wygląd</button></div>
                    </form>
                </section>
            @endif
        </div>
    </div>

    <style>
        .dn-mail-toolbar { display: flex; flex-wrap: wrap; gap: .25rem; padding: .375rem; border: 2px solid #9CA3AF; border-bottom: 0; border-radius: .375rem .375rem 0 0; background: #F9FAFB; }
        .dn-mail-toolbar button, .dn-mail-toolbar select { min-height: 2.25rem; padding: .25rem .6rem; border-radius: .25rem; background: #fff; color: #1D1D1A; font-weight: 700; font-size: .875rem; border: 1px solid #D1D5DB; }
        .dn-mail-toolbar button:hover { background: #EEF4FF; }
        .dn-mail-toolbar button:focus-visible, .dn-mail-toolbar select:focus-visible, .dn-mail-editor:focus-visible { outline: 3px solid #1752BF; outline-offset: 2px; }
        .dn-mail-editor { min-height: 18rem; padding: 1rem; border: 2px solid #9CA3AF; border-radius: 0 0 .375rem .375rem; background: #fff; color: #1D1D1A; line-height: 1.6; }
        .dn-mail-editor p { margin: 0 0 .75rem; }
        .dn-mail-editor h2 { font-size: 1.25rem; font-weight: 700; margin: 1rem 0 .5rem; }
        .dn-mail-editor ul, .dn-mail-editor ol { margin: 0 0 .75rem; padding-left: 1.5rem; }
        .dn-mail-editor ul { list-style: disc; } .dn-mail-editor ol { list-style: decimal; }
        .dn-mail-editor a { color: #1752BF; font-weight: 700; text-decoration: underline; }
        .dn-mail-editor a[data-button="1"] { display: inline-block; padding: .5rem 1rem; border-radius: .375rem; background: #1D1D1A; color: #fff; text-decoration: none; }
        @media (forced-colors: active) { .dn-mail-editor, .dn-mail-toolbar { border-color: CanvasText; } }
    </style>
    <script>
    (() => {
        const editor = document.getElementById('dn-mail-editor');
        const body = document.getElementById('dn-mail-body');
        const form = document.getElementById('dn-mail-form');
        const status = document.getElementById('dn-mail-status');
        const frame = document.getElementById('dn-mail-preview');
        const subjectOut = document.getElementById('dn-mail-preview-subject');
        const layoutForm = document.getElementById('dn-mail-layout');
        const token = form.querySelector('input[name=_token]').value;
        document.execCommand('defaultParagraphSeparator', false, 'p');

        const sync = () => { body.value = editor.innerHTML; };
        const keepFocus = (fn) => (e) => { e.preventDefault(); editor.focus(); fn(e); sync(); schedule(); };
        form.querySelectorAll('[data-cmd]').forEach((b) => b.addEventListener('click', keepFocus(() => document.execCommand(b.dataset.cmd, false, null))));
        form.querySelectorAll('[data-block]').forEach((b) => b.addEventListener('click', keepFocus(() => document.execCommand('formatBlock', false, b.dataset.block))));
        const askUrl = (label) => {
            const url = (window.prompt(label + '\nMożesz wpisać zmienną, np. :manage_url', 'https://') || '').trim();
            return /^(https?:\/\/|mailto:|tel:|:[a-z_]+$)/i.test(url) ? url : null;
        };
        const escapeHtml = (t) => t.replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        form.querySelector('[data-action=link]').addEventListener('click', keepFocus(() => {
            const url = askUrl('Adres linku');
            if (!url) return;
            const sel = window.getSelection();
            if (sel && !sel.isCollapsed) document.execCommand('createLink', false, url);
            else document.execCommand('insertHTML', false, '<a href="' + escapeHtml(url) + '">' + escapeHtml(url) + '</a>');
        }));
        form.querySelector('[data-action=button]').addEventListener('click', keepFocus(() => {
            const text = (window.prompt('Napis na przycisku', 'Zarządzaj wpłatami') || '').trim();
            if (!text) return;
            const url = askUrl('Dokąd prowadzi przycisk');
            if (!url) return;
            document.execCommand('insertHTML', false, '<p><a href="' + escapeHtml(url) + '" data-button="1">' + escapeHtml(text) + '</a></p><p><br></p>');
        }));
        const varSelect = document.getElementById('dn-mail-var');
        varSelect.addEventListener('change', () => {
            if (!varSelect.value) return;
            editor.focus();
            document.execCommand('insertText', false, ':' + varSelect.value);
            varSelect.value = '';
            sync(); schedule();
        });
        editor.addEventListener('input', () => { sync(); schedule(); });
        form.addEventListener('submit', sync);

        const payload = () => {
            const fd = new FormData(form);
            fd.delete('_method');
            fd.set('body', editor.innerHTML);
            if (layoutForm) ['mail_logo', 'mail_accent', 'mail_footer'].forEach((n) => fd.set(n, layoutForm.elements[n].value));
            return fd;
        };
        let timer = null;
        const schedule = () => { clearTimeout(timer); timer = setTimeout(refresh, 450); };
        async function refresh() {
            try {
                const res = await fetch(@js(route('admin.donations_module.mails.preview')), { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, body: payload() });
                if (!res.ok) return;
                const j = await res.json();
                frame.srcdoc = j.html;
                subjectOut.textContent = j.subject;
            } catch (e) {}
        }
        form.elements.subject.addEventListener('input', schedule);
        if (layoutForm) layoutForm.addEventListener('input', schedule);
        document.getElementById('dn-mail-test').addEventListener('click', async () => {
            status.textContent = 'Wysyłam…';
            try {
                const res = await fetch(@js(route('admin.donations_module.mails.test')), { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, body: payload() });
                const j = await res.json();
                status.textContent = j.message || (res.ok ? 'Wysłano.' : 'Nie udało się wysłać.');
            } catch (e) { status.textContent = 'Nie udało się wysłać maila testowego.'; }
        });
        sync();
        refresh();
    })();
    </script>
@endsection
