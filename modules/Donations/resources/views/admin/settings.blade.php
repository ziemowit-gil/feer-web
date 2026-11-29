@extends('admin.layout')
@section('title', 'Ustawienia modułu darowizn')
@section('content')
    @include('donations::admin.partials.nav')
    @php $inp = 'w-full rounded border-gray-300 focus:border-brand-dark focus:ring-brand-dark'; $lbl = 'mb-1 block text-sm font-bold text-ink'; $chk = 'rounded border-gray-500 text-brand-dark focus:ring-brand-dark';
        $pro = fn ($f) => in_array($f, $features, true);
        $statusLabel = ['valid' => 'aktywna', 'grace' => 'okres karencji', 'invalid' => 'nieważna', 'missing' => 'brak klucza', 'grace_over' => 'karencja minęła'][$licenseState['status']] ?? $licenseState['status']; @endphp

    <section class="mb-6 rounded-md bg-white p-6" aria-labelledby="lic">
        <h2 id="lic" class="mb-2 text-lg font-bold">Licencja modułu</h2>
        <dl class="grid gap-3 text-sm sm:grid-cols-4">
            <div><dt class="text-xs font-bold uppercase text-muted">Stan</dt><dd class="font-bold">{{ $statusLabel }}</dd></div>
            <div><dt class="text-xs font-bold uppercase text-muted">Plan</dt><dd class="font-bold">{{ $licenseState['plan'] ? strtoupper($licenseState['plan']) : '—' }}</dd></div>
            <div><dt class="text-xs font-bold uppercase text-muted">Domena</dt><dd>{{ $host }}</dd></div>
            <div><dt class="text-xs font-bold uppercase text-muted">Ostatnia weryfikacja</dt><dd>{{ $licenseState['verified_at'] ? \Carbon\Carbon::parse($licenseState['verified_at'])->format('d.m.Y H:i') : '—' }}</dd></div>
        </dl>
        <p class="mt-2 text-sm text-muted">{{ $licenseState['message'] }}</p>
        <p class="mt-2 text-xs text-muted">Brak połączenia z serwerem licencji nie wyłącza modułu: przez {{ config('donations.license.grace_days') }} dni od ostatniej udanej weryfikacji działa pełny plan, a trwające zbiórki przyjmują wpłaty zawsze.</p>
        @if ($isAdmin && $panelOverride)
            <form method="POST" action="{{ route('admin.donations_module.settings.plan') }}" class="mt-4 space-y-3 rounded-md bg-gray-50 p-4" aria-labelledby="plan-h">
                @csrf @method('PUT')
                <h3 id="plan-h" class="font-bold">Plan licencji ustawiany w panelu</h3>
                <p class="text-xs text-muted" id="plan-help">Ma pierwszeństwo przed kluczem i licencją domeny. Po dacie ważności moduł wraca do klucza (wpłaty w zbiórkach działają dalej). „Według klucza” wyłącza ustawienie ręczne.</p>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div><label for="manual_plan" class="{{ $lbl }}">Plan</label>
                        <select id="manual_plan" name="manual_plan" class="{{ $inp }}" aria-describedby="plan-help">
                            <option value="" @selected(! $settings['manual_plan'])>Według klucza / licencji domeny</option>
                            <option value="basic" @selected($settings['manual_plan'] === 'basic')>Basic</option>
                            <option value="pro" @selected($settings['manual_plan'] === 'pro')>PRO</option>
                        </select></div>
                    <div><label for="manual_expires_at" class="{{ $lbl }}">Ważny do (włącznie)</label>
                        <input id="manual_expires_at" type="date" name="manual_expires_at" value="{{ $settings['manual_expires_at'] }}" class="{{ $inp }}" aria-describedby="exp-help">
                        <p id="exp-help" class="mt-1 text-xs text-muted">Puste = bez daty końca.</p></div>
                    <div><label for="manual_note" class="{{ $lbl }}">Notatka (np. umowa)</label>
                        <input id="manual_note" name="manual_note" maxlength="160" value="{{ $settings['manual_note'] }}" class="{{ $inp }}"></div>
                </div>
                <button class="rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink" type="submit">Zapisz plan</button>
            </form>
        @endif
        <form method="POST" action="{{ route('admin.donations_module.settings.license') }}" class="mt-3">@csrf<button class="rounded bg-gray-100 px-4 py-2 text-sm font-bold hover:bg-brand-light" type="submit"><i class="fa-solid fa-rotate" aria-hidden="true"></i> Sprawdź licencję teraz</button></form>
        <details class="mt-3 text-sm"><summary class="cursor-pointer font-bold text-brand-dark">Co jest w planach basic i PRO</summary>
            <ul class="mt-2 list-disc pl-5 text-muted">
                <li><strong>Basic:</strong> wpłaty jednorazowe, 1 aktywna bramka, widżet wplacam.ngo.pl, przelewy z QR, lista ostatnich wpłat, cegiełki, eksport CSV.</li>
                <li><strong>PRO:</strong> wszystko z basic + 3 bramki, wpłaty cykliczne z samoobsługą, BLIK Level 0, kreator 3 kroków, opisy wpływu, potwierdzenia PDF, webhooki wychodzące, eksport XLSX, kreator układów stron.</li>
            </ul></details>
    </section>

    @if ($isAdmin)
        <section class="mb-6 rounded-md bg-white p-6" aria-labelledby="access" x-data="{ q: '' }">
            <h2 id="access" class="mb-1 text-lg font-bold">Dostęp użytkowników i role</h2>
            <p class="mb-3 text-sm text-muted">Administratorzy mają dostęp do wszystkiego. Pozostałym osobom wybierz rolę w module, niezależnie od ich roli w CMS. Licencję i dostęp zmienia tylko administrator.</p>
            <div class="mb-4 overflow-x-auto rounded-md bg-gray-50">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase text-muted"><tr><th class="px-3 py-2">Rola</th><th class="px-3 py-2">Co może</th></tr></thead>
                    <tbody>
                        @foreach (\Modules\Donations\Services\ModuleAccess::ROLES as $rk => $role)
                            <tr class="border-t border-gray-200"><td class="whitespace-nowrap px-3 py-2 font-bold">{{ $role['label'] }}</td><td class="px-3 py-2">{{ $role['desc'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <form method="POST" action="{{ route('admin.donations_module.settings.access') }}">
                @csrf @method('PUT')
                @if ($users->isEmpty())
                    <p class="text-sm text-muted">W systemie nie ma użytkowników poza administratorami.</p>
                @else
                    @if ($users->count() > 8)
                        <label for="access-q" class="mb-1 block text-sm font-bold">Szukaj osoby</label>
                        <input id="access-q" type="search" x-model="q" class="mb-3 w-full max-w-sm rounded border-gray-300 text-sm" placeholder="imię, nazwisko lub e-mail">
                    @endif
                    <ul class="grid gap-2 sm:grid-cols-2">
                        @foreach ($users as $u)
                            <li class="flex flex-wrap items-center justify-between gap-2 rounded-md bg-gray-50 p-3 text-sm" x-show="!q || @js(mb_strtolower($u->name . ' ' . $u->email)).includes(q.toLowerCase())">
                                <span><span class="font-bold">{{ $u->name }}</span> <span class="text-muted">({{ \App\Models\User::ROLES[$u->role] ?? $u->role }})</span><span class="block text-xs text-muted">{{ $u->email }}</span></span>
                                <label class="sr-only" for="role-{{ $u->id }}">Rola w module: {{ $u->name }}</label>
                                <select id="role-{{ $u->id }}" name="roles[{{ $u->id }}]" class="rounded border-gray-300 text-sm">
                                    <option value="">Brak dostępu</option>
                                    @foreach (\Modules\Donations\Services\ModuleAccess::ROLES as $rk => $role)<option value="{{ $rk }}" @selected(($granted[$u->id] ?? null) === $rk)>{{ $role['label'] }}</option>@endforeach
                                </select>
                            </li>
                        @endforeach
                    </ul>
                    <button class="mt-4 rounded bg-brand-dark px-5 py-2 text-sm font-bold text-white hover:bg-ink" type="submit">Zapisz role</button>
                @endif
            </form>
        </section>
    @endif

    <form method="POST" action="{{ route('admin.donations_module.settings.update') }}" class="space-y-6">
        @csrf @method('PUT')
        <section class="space-y-4 rounded-md bg-white p-6" aria-labelledby="key">
            <h2 id="key" class="text-lg font-bold">Klucz licencji</h2>
            <div><label for="license_key" class="{{ $lbl }}">Klucz</label><textarea id="license_key" name="license_key" rows="2" class="{{ $inp }} font-mono text-xs" autocomplete="off">{{ old('license_key', $settings['license_key']) }}</textarea></div>
        </section>

        <section class="space-y-4 rounded-md bg-white p-6" aria-labelledby="org">
            <h2 id="org" class="text-lg font-bold">Dane organizacji (e-maile i potwierdzenia PDF)</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label for="org_name" class="{{ $lbl }}">Nazwa</label><input id="org_name" name="org_name" value="{{ old('org_name', $settings['org_name']) }}" class="{{ $inp }}"></div>
                <div><label for="org_email" class="{{ $lbl }}">E-mail kontaktowy</label><input id="org_email" type="email" name="org_email" value="{{ old('org_email', $settings['org_email']) }}" class="{{ $inp }}"></div>
                <div><label for="org_krs" class="{{ $lbl }}">KRS</label><input id="org_krs" name="org_krs" value="{{ old('org_krs', $settings['org_krs']) }}" class="{{ $inp }}"></div>
                <div><label for="org_nip" class="{{ $lbl }}">NIP</label><input id="org_nip" name="org_nip" value="{{ old('org_nip', $settings['org_nip']) }}" class="{{ $inp }}"></div>
                <div class="sm:col-span-2"><label for="org_address" class="{{ $lbl }}">Adres</label><textarea id="org_address" name="org_address" rows="2" class="{{ $inp }}">{{ old('org_address', $settings['org_address']) }}</textarea></div>
                <div class="sm:col-span-2"><label for="notify_email" class="{{ $lbl }}">Powiadomienia o nowych wpłatach na adres</label><input id="notify_email" type="email" name="notify_email" value="{{ old('notify_email', $settings['notify_email']) }}" class="{{ $inp }}" aria-describedby="ne-h"><p id="ne-h" class="mt-1 text-xs text-muted">Puste = bez powiadomień.</p></div>
            </div>
        </section>

        <section class="space-y-4 rounded-md bg-white p-6" aria-labelledby="theme-h" x-data="{ theme: @js(old('theme', $settings['theme'] ?: 'auto')) }">
            <h2 id="theme-h" class="text-lg font-bold">Wygląd stron modułu (motyw)</h2>
            <p class="text-sm text-muted">Dotyczy strony zbiórki, formularza, strony po płatności i samoobsługi. Kampania może mieć własny motyw. „Automatycznie” dobiera motyw do szablonu witryny (teraz: <strong>{{ $siteTemplate }}</strong> → {{ \Modules\Donations\Services\Themes::THEMES[\Modules\Donations\Services\Themes::SITE_TEMPLATE_MAP[$siteTemplate] ?? 'neutral']['label'] }}).</p>
            <fieldset>
                <legend class="sr-only">Motyw</legend>
                <div class="dn-theme-grid">
                    @foreach (\Modules\Donations\Services\Themes::choices() as $key => $label)
                        @php $v = in_array($key, ['auto', 'custom'], true) ? null : \Modules\Donations\Services\Themes::vars($key); @endphp
                        <label class="dn-theme-card">
                            <input type="radio" name="theme" value="{{ $key }}" x-model="theme" @checked(old('theme', $settings['theme'] ?: 'auto') === $key)>
                            <span class="dn-theme-swatch" aria-hidden="true">
                                @if ($v)
                                    <span style="background: {{ $v['brand'] }}"></span><span style="background: {{ $v['light'] }}"></span><span style="background: {{ $v['ink'] }}"></span>
                                @elseif ($key === 'auto')
                                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                                @else
                                    <i class="fa-solid fa-palette"></i>
                                @endif
                            </span>
                            <span><span class="font-bold">{{ $label }}</span>
                                <span class="block text-xs text-muted">{{ $v ? \Modules\Donations\Services\Themes::THEMES[$key]['desc'] : ($key === 'auto' ? 'FEER na szablonie FEER, Kreatywni na szablonie Kreatywnych, neutralny na pozostałych.' : 'Twój kolor przycisków i zaznaczeń; sprawdzimy kontrast.') }}</span></span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div class="grid gap-4 sm:grid-cols-2" x-show="theme === 'custom'" x-cloak>
                <div><label for="theme_color" class="{{ $lbl }}">Kolor przycisków (#RRGGBB)</label>
                    <div class="flex items-center gap-2"><input type="color" aria-label="Wybierz kolor z palety" value="{{ old('theme_color', $settings['theme_color'] ?: '#1752BF') }}" oninput="document.getElementById('theme_color').value = this.value.toUpperCase()" class="h-10 w-14 rounded border-gray-300">
                        <input id="theme_color" name="theme_color" value="{{ old('theme_color', $settings['theme_color']) }}" placeholder="#1752BF" class="{{ $inp }} font-mono" aria-describedby="theme-color-help"></div>
                    <p id="theme-color-help" class="mt-1 text-xs text-muted">Biały tekst na tym kolorze musi mieć kontrast co najmniej 4,5:1.</p></div>
                <div><label for="theme_radius" class="{{ $lbl }}">Zaokrąglenie kafelków i przycisków</label>
                    <select id="theme_radius" name="theme_radius" class="{{ $inp }}">
                        @foreach (['0' => 'Bez zaokrągleń', '.375rem' => 'Małe', '.5rem' => 'Średnie', '.75rem' => 'Duże', '1rem' => 'Bardzo duże'] as $rv => $rl)<option value="{{ $rv }}" @selected(old('theme_radius', $settings['theme_radius']) === $rv)>{{ $rl }}</option>@endforeach
                    </select></div>
            </div>
        </section>
        <style>
            .dn-theme-grid { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr)); }
            .dn-theme-card { display: flex; gap: .75rem; align-items: flex-start; padding: .75rem; border: 2px solid #D1D5DB; border-radius: .5rem; background: #fff; cursor: pointer; font-size: .875rem; }
            .dn-theme-card:has(input:checked) { border-color: #1752BF; background: #EAF1FF; }
            .dn-theme-card:has(input:focus-visible) { outline: 3px solid #1D1D1A; outline-offset: 2px; }
            .dn-theme-card input { margin-top: .2rem; accent-color: #1752BF; }
            .dn-theme-swatch { display: inline-flex; flex: none; width: 3.25rem; height: 2rem; border-radius: .375rem; overflow: hidden; align-items: center; justify-content: center; background: #F3F4F6; color: #374151; box-shadow: inset 0 0 0 1px #D1D5DB; }
            .dn-theme-swatch span { flex: 1; height: 100%; }
        </style>

        <section class="space-y-4 rounded-md bg-white p-6" aria-labelledby="layout-h">
            <h2 id="layout-h" class="text-lg font-bold">Domyślny układ stron zbiórek</h2>
            <p class="text-sm text-muted">Układ dla kampanii, które nie mają własnego. Każda kampania może go zmienić w swoim formularzu.</p>
            @include('donations::admin.partials.layout-builder', ['name' => 'layout_default', 'value' => $settings['layout_default'], 'allowNull' => false, 'enabled' => \Modules\Donations\Services\Layouts::builderEnabled()])
        </section>

        <section class="space-y-3 rounded-md bg-white p-6" aria-labelledby="lang-h">
            <h2 id="lang-h" class="text-lg font-bold">Języki</h2>
            <label class="inline-flex items-start gap-2 text-sm"><input type="hidden" name="only_polish" value="0"><input type="checkbox" name="only_polish" value="1" class="{{ $chk }} mt-1" @checked(old('only_polish', $settings['only_polish']))>
                <span><span class="font-bold">Tylko wersja polska</span><span class="block text-xs text-muted">Strony zbiórek bez przełącznika języka, w panelu tylko pola po polsku. Wpisane wcześniej tłumaczenia EN i UA zostają zapisane i wrócą po wyłączeniu.</span></span></label>
        </section>

        <section class="space-y-4 rounded-md bg-white p-6" aria-labelledby="bar-h">
            <h2 id="bar-h" class="text-lg font-bold">Pasek zbiórki na stronie</h2>
            <label class="inline-flex items-center gap-2 text-sm"><input type="hidden" name="bar_enabled" value="0"><input type="checkbox" name="bar_enabled" value="1" class="{{ $chk }}" @checked(old('bar_enabled', $settings['bar_enabled']))> Pokazuj pasek z postępem zbiórki i przyciskiem „Wesprzyj”</label>
            <div class="grid gap-4 sm:grid-cols-3">
                <div><label for="bar_position" class="{{ $lbl }}">Gdzie</label>
                    <select id="bar_position" name="bar_position" class="{{ $inp }}">@foreach (\Modules\Donations\Support\CampaignBar::POSITIONS as $pk => $pl)<option value="{{ $pk }}" @selected(old('bar_position', $settings['bar_position']) === $pk)>{{ $pl }}</option>@endforeach</select></div>
                <div><label for="bar_scope" class="{{ $lbl }}">Na których stronach</label>
                    <select id="bar_scope" name="bar_scope" class="{{ $inp }}">@foreach (\Modules\Donations\Support\CampaignBar::SCOPES as $sk => $sl)<option value="{{ $sk }}" @selected(old('bar_scope', $settings['bar_scope']) === $sk)>{{ $sl }}</option>@endforeach</select></div>
                <div><label for="bar_campaign_id" class="{{ $lbl }}">Która zbiórka</label>
                    <select id="bar_campaign_id" name="bar_campaign_id" class="{{ $inp }}"><option value="">Jak na stronie /wsparcie (albo najnowsza aktywna)</option>@foreach ($campaigns as $c)<option value="{{ $c->id }}" @selected((string) old('bar_campaign_id', $settings['bar_campaign_id']) === (string) $c->id)>{{ $c->tr('title', 'pl') }}</option>@endforeach</select></div>
            </div>
            <p class="text-xs text-muted">Pasek pojawia się tylko, gdy zbiórka przyjmuje wpłaty. Nie ma go w panelu ani na stronach samej zbiórki. Na telefonie układa się w kilka wierszy.</p>
        </section>

        <section class="space-y-4 rounded-md bg-white p-6" aria-labelledby="pages-h">
            <h2 id="pages-h" class="text-lg font-bold">Strony modułu</h2>
            <div><label for="support_campaign_id" class="{{ $lbl }}">Strona „Wesprzyj nas” (/wsparcie) pokazuje kampanię</label>
                <select id="support_campaign_id" name="support_campaign_id" class="{{ $inp }} max-w-xl" aria-describedby="support-help">
                    <option value="" @selected(! old('support_campaign_id', $settings['support_campaign_id']))>Automatycznie: najnowsza aktywna zbiórka</option>
                    @foreach ($campaigns as $c)<option value="{{ $c->id }}" @selected((string) old('support_campaign_id', $settings['support_campaign_id']) === (string) $c->id)>{{ $c->tr('title', 'pl') }} ({{ \Modules\Donations\Models\Campaign::STATUSES[$c->status] }})</option>@endforeach
                    <option value="off" @selected(old('support_campaign_id', $settings['support_campaign_id']) === 'off')>Nie zastępuj strony /wsparcie ani starego formularza darowizn</option>
                </select>
                <p id="support-help" class="mt-1 text-xs text-muted">Aktywny moduł zastępuje stronę „Wesprzyj nas” (/wsparcie) i stary formularz darowizn (/wsparcie/darowizna): pokazują zbiórkę modułu z treścią z edytora blokowego i formularzem wpłat. Bez aktywnej zbiórki zostaje dotychczasowa strona.</p></div>
            <div class="grid gap-4 lg:grid-cols-2">
                @include('donations::admin.partials.block-content', ['owner' => 'thanks', 'title' => 'Strona po płatności', 'help' => 'Bloki pod komunikatem o statusie wpłaty (np. „Co dalej”, zachęta do newslettera, udostępnienie zbiórki).'])
                @include('donations::admin.partials.block-content', ['owner' => 'manage', 'title' => 'Zarządzanie wpłatami cyklicznymi', 'help' => 'Bloki na stronie /wesprzyj/moje-wplaty i na liście wpłat darczyńcy (np. pytania i odpowiedzi, kontakt).'])
            </div>
        </section>

        <section class="space-y-4 rounded-md bg-white p-6" aria-labelledby="pdf">
            <h2 id="pdf" class="text-lg font-bold">Potwierdzenia PDF @unless ($pro('pdf'))<span class="ml-1 rounded bg-brand-light px-1.5 py-0.5 text-xs font-bold text-brand-dark">PRO</span>@endunless</h2>
            <label class="inline-flex items-center gap-2 text-sm"><input type="hidden" name="pdf_enabled" value="0"><input type="checkbox" name="pdf_enabled" value="1" class="{{ $chk }}" @checked(old('pdf_enabled', $settings['pdf_enabled'])) @disabled(! $pro('pdf'))> Dołączaj PDF z potwierdzeniem darowizny do maila z podziękowaniem</label>
            <p class="text-sm text-muted">Szablon HTML (z podstawą prawną odliczenia PIT/CIT) edytujesz w <a class="font-bold text-brand-dark underline" href="{{ route('admin.donations_module.texts.edit', ['grupa' => 'pdf']) }}">Teksty → Potwierdzenie PDF</a>.</p>
        </section>

        <section class="space-y-4 rounded-md bg-white p-6" aria-labelledby="wh">
            <h2 id="wh" class="text-lg font-bold">Webhook wychodzący (Mautic, CRM) @unless ($pro('outgoing_webhooks'))<span class="ml-1 rounded bg-brand-light px-1.5 py-0.5 text-xs font-bold text-brand-dark">PRO</span>@endunless</h2>
            <label class="inline-flex items-center gap-2 text-sm"><input type="hidden" name="webhook_enabled" value="0"><input type="checkbox" name="webhook_enabled" value="1" class="{{ $chk }}" @checked(old('webhook_enabled', $settings['webhook_enabled'])) @disabled(! $pro('outgoing_webhooks'))> Wysyłaj JSON po opłaceniu wpłaty (zdarzenie <code>donation.completed</code>)</label>
            <div><label for="webhook_url" class="{{ $lbl }}">Adres (https)</label><input id="webhook_url" type="url" name="webhook_url" value="{{ old('webhook_url', $settings['webhook_url']) }}" class="{{ $inp }}"></div>
            @if ($settings['webhook_secret'])
                <p class="text-sm">Sekret podpisu HMAC-SHA256 (nagłówek <code>X-Donations-Signature: sha256=…</code>): <code class="break-all">{{ $settings['webhook_secret'] }}</code></p>
                <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" name="regenerate_secret" value="1" class="{{ $chk }}"> Wygeneruj nowy sekret</label>
            @endif
        </section>

        <button class="rounded bg-brand-dark px-5 py-2 text-sm font-bold text-white hover:bg-ink" type="submit">Zapisz ustawienia</button>
    </form>
@endsection
