@extends('admin.layout')
@section('title', $campaign->exists ? 'Kampania: ' . $campaign->tr('title', 'pl') : 'Nowa kampania')
@section('content')
    @include('donations::admin.partials.nav')
    @include('donations::admin.partials.license-banner')
    @php
        $inp = 'w-full rounded border-gray-300 focus:border-brand-dark focus:ring-brand-dark';
        $lbl = 'mb-1 block text-sm font-bold text-ink';
        $chk = 'rounded border-gray-500 text-brand-dark focus:ring-brand-dark';
        $dec = fn ($minor) => $minor !== null ? rtrim(rtrim(number_format($minor / 100, 2, ',', ''), '0'), ',') : '';
        $pro = fn ($f) => in_array($f, $features, true);
        $proBadge = '<span class="ml-1 rounded bg-brand-light px-1.5 py-0.5 text-xs font-bold text-brand-dark">PRO</span>';
        $tiers = old('tiers', $campaign->exists ? $campaign->impactTiers->map(fn ($t) => [
            'amount' => $dec($t->amount), 'frequency' => $t->frequency, 'description' => $t->description ?? [], 'icon' => $t->icon, 'image_url' => $t->image_url, 'is_default' => $t->is_default,
        ])->values()->all() : [
            ['amount' => '30', 'frequency' => 'any', 'description' => [], 'icon' => '', 'image_url' => '', 'is_default' => false],
            ['amount' => '50', 'frequency' => 'any', 'description' => [], 'icon' => '', 'image_url' => '', 'is_default' => true],
            ['amount' => '100', 'frequency' => 'any', 'description' => [], 'icon' => '', 'image_url' => '', 'is_default' => false],
            ['amount' => '200', 'frequency' => 'any', 'description' => [], 'icon' => '', 'image_url' => '', 'is_default' => false],
        ]);
        $defaultTier = old('default_tier', collect($tiers)->search(fn ($t) => ! empty($t['is_default'])));
    @endphp

    <form method="POST" action="{{ $campaign->exists ? route('admin.donations_module.campaigns.update', $campaign) : route('admin.donations_module.campaigns.store') }}"
          class="space-y-6" x-data="{ type: @js(old('type', $campaign->type)), mode: @js(old('payment_mode', $campaign->payment_mode)), recurring: @js((bool) old('allow_recurring', $campaign->allow_recurring)) }">
        @csrf @if ($campaign->exists) @method('PUT') @endif
        <fieldset @disabled(! $canManage) class="space-y-6">

        <section class="space-y-4 rounded-md bg-white p-6" aria-labelledby="sec-basic">
            <h2 id="sec-basic" class="text-lg font-bold">Podstawowe</h2>
            @include('donations::admin.partials.tr-field', ['name' => 'title', 'label' => 'Tytuł zbiórki', 'value' => $campaign->title, 'required' => true, 'max' => 200])
            <div class="grid gap-4 sm:grid-cols-3">
                <div><label for="slug" class="{{ $lbl }}">Adres strony</label>
                    <div class="flex items-center gap-1"><span class="text-sm text-muted">/wesprzyj/</span><input id="slug" name="slug" value="{{ old('slug', $campaign->slug) }}" class="{{ $inp }}" aria-describedby="slug-help" pattern="[A-Za-z0-9_-]+"></div>
                    <p id="slug-help" class="mt-1 text-xs text-muted">Litery, cyfry, myślniki. Puste = z tytułu.</p></div>
                <div><label for="status" class="{{ $lbl }}">Status</label>
                    <select id="status" name="status" class="{{ $inp }}">@foreach (\Modules\Donations\Models\Campaign::STATUSES as $k => $v)<option value="{{ $k }}" @selected(old('status', $campaign->status) === $k)>{{ $v }}</option>@endforeach</select></div>
                <div><label for="currency" class="{{ $lbl }}">Waluta</label>
                    <select id="currency" name="currency" class="{{ $inp }}">@foreach (config('donations.currencies') as $cur)<option @selected(old('currency', $campaign->currency) === $cur)>{{ $cur }}</option>@endforeach</select></div>
            </div>
            <fieldset><legend class="{{ $lbl }}">Rodzaj kampanii</legend>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach (\Modules\Donations\Models\Campaign::TYPES as $k => $v)
                        <label class="flex items-start gap-2 rounded-md bg-gray-50 p-3 text-sm"><input type="radio" name="type" value="{{ $k }}" x-model="type" class="mt-1 border-gray-500 text-brand-dark focus:ring-brand-dark" @checked(old('type', $campaign->type) === $k)>
                            <span><span class="font-bold">{{ $v }}</span><span class="block text-xs text-muted">{{ $k === 'goal' ? 'Cel kwotowy, pasek postępu, licznik darczyńców, data końca, opcjonalnie cegiełka rzeczowa.' : 'Bez paska celu, nastawiona na regularne wsparcie.' }}</span></span></label>
                    @endforeach
                </div></fieldset>
            <div class="grid gap-4 sm:grid-cols-3" x-show="type === 'goal'" x-cloak>
                <div><label for="goal_amount" class="{{ $lbl }}">Cel kwotowy</label><input id="goal_amount" name="goal_amount" inputmode="decimal" value="{{ old('goal_amount', $dec($campaign->goal_amount)) }}" class="{{ $inp }}" placeholder="np. 50000"></div>
                <div><label for="starts_at" class="{{ $lbl }}">Początek (opcjonalnie)</label><input type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at', $campaign->starts_at?->format('Y-m-d\TH:i')) }}" class="{{ $inp }}"></div>
                <div><label for="ends_at" class="{{ $lbl }}">Koniec zbiórki</label><input type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at', $campaign->ends_at?->format('Y-m-d\TH:i')) }}" class="{{ $inp }}"></div>
            </div>
            <div><label for="theme" class="{{ $lbl }}">Motyw wyglądu strony</label>
                <select id="theme" name="theme" class="{{ $inp }} sm:max-w-md" aria-describedby="theme-help">
                    <option value="">Jak w ustawieniach modułu</option>
                    @foreach (\Modules\Donations\Services\Themes::choices() as $tk => $tl)@continue($tk === 'auto')<option value="{{ $tk }}" @selected(old('theme', $campaign->theme) === $tk)>{{ $tl }}</option>@endforeach
                </select>
                <p id="theme-help" class="mt-1 text-xs text-muted">Motywy i własny kolor ustawisz w Ustawienia i licencja → Wygląd stron modułu.</p></div>
            @include('donations::admin.partials.layout-builder', ['name' => 'layout_config', 'value' => $campaign->layout_config, 'allowNull' => true, 'enabled' => \Modules\Donations\Services\Layouts::builderEnabled() && $canManage])
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label for="payment_mode" class="{{ $lbl }}">Sposób przyjmowania wpłat</label>
                    <select id="payment_mode" name="payment_mode" x-model="mode" class="{{ $inp }}">@foreach (\Modules\Donations\Models\Campaign::PAYMENT_MODES as $k => $v)<option value="{{ $k }}" @selected(old('payment_mode', $campaign->payment_mode) === $k)>{{ $v }}</option>@endforeach</select></div>
                <div><label for="layout" class="{{ $lbl }}">Układ formularza {!! $pro('multistep') ? '' : $proBadge !!}</label>
                    <select id="layout" name="layout" class="{{ $inp }}" aria-describedby="layout-help">@foreach (\Modules\Donations\Models\Campaign::LAYOUTS as $k => $v)<option value="{{ $k }}" @selected(old('layout', $campaign->layout) === $k) @disabled($k === 'wizard' && ! $pro('multistep'))>{{ $v }}</option>@endforeach</select>
                    <p id="layout-help" class="mt-1 text-xs text-muted">Kreator: 1. Cel i kwota → 2. Dane darczyńcy → 3. Metoda płatności.</p></div>
            </div>
        </section>

        <section class="space-y-4 rounded-md bg-white p-6" aria-labelledby="sec-content">
            <h2 id="sec-content" class="text-lg font-bold">Treść strony zbiórki</h2>
            @if ($campaign->exists && $canManage)
                @include('donations::admin.partials.block-content', ['owner' => 'campaign:' . $campaign->id, 'title' => 'Treść strony w edytorze blokowym',
                    'help' => 'Bloki (tekst, zdjęcia, liczby, kroki, oś czasu…) zastępują pole „Opis zbiórki” w danym języku. Brak bloków w EN/UA = bloki polskie. Formularz wpłat, pasek postępu i przelewy zostają na miejscu.'])
            @else
                <p class="text-sm text-muted">Po zapisaniu kampanii treść strony możesz też ułożyć w edytorze blokowym.</p>
            @endif
            @include('donations::admin.partials.tr-field', ['name' => 'lead', 'label' => 'Wstęp (1–2 zdania)', 'value' => $campaign->lead, 'type' => 'textarea', 'rows' => 2])
            @include('donations::admin.partials.tr-field', ['name' => 'body', 'label' => 'Opis zbiórki', 'value' => $campaign->body, 'type' => 'textarea', 'rows' => 8, 'help' => 'Akapity oddzielaj pustą linią.'])
            @include('donations::admin.partials.tr-field', ['name' => 'thank_you', 'label' => 'Podziękowanie po wpłacie (opcjonalnie)', 'value' => $campaign->thank_you, 'type' => 'textarea', 'rows' => 3, 'help' => 'Pokazuje się na stronie po opłaceniu, pod komunikatem z Tekstów.'])
            <div x-data="dnImagePicker(@js(old('image_url', $campaign->image_url)))" class="space-y-2">
                <label for="image_url" class="{{ $lbl }}">Zdjęcie zbiórki</label>
                <div class="flex flex-wrap items-start gap-3">
                    <span class="flex h-20 w-32 items-center justify-center overflow-hidden rounded-md bg-gray-100">
                        <template x-if="url"><img :src="url" alt="" class="h-full w-full object-cover"></template>
                        <i x-show="!url" class="fa-solid fa-image text-2xl text-gray-500" aria-hidden="true"></i></span>
                    <div class="min-w-0 flex-1 space-y-2">
                        <input id="image_url" name="image_url" x-model="url" class="{{ $inp }}" placeholder="https://… albo wybierz z biblioteki">
                        <button type="button" @click="show()" x-ref="opener" class="rounded bg-gray-100 px-3 py-1.5 text-sm font-bold hover:bg-brand-light"><i class="fa-solid fa-photo-film" aria-hidden="true"></i> Wybierz z biblioteki plików</button>
                    </div>
                </div>
                @include('donations::admin.partials.image-dialog')
            </div>
            @include('donations::admin.partials.tr-field', ['name' => 'image_alt', 'label' => 'Tekst alternatywny zdjęcia', 'value' => $campaign->image_alt, 'help' => 'Opisz, co widać na zdjęciu. Puste = zdjęcie dekoracyjne.'])
        </section>

        <section class="space-y-4 rounded-md bg-white p-6" aria-labelledby="sec-amounts" x-show="mode === 'online'">
            <h2 id="sec-amounts" class="text-lg font-bold">Kwoty i częstotliwość</h2>
            <div class="flex flex-wrap gap-6 text-sm">
                <label class="inline-flex items-center gap-2"><input type="hidden" name="allow_one_time" value="0"><input type="checkbox" name="allow_one_time" value="1" class="{{ $chk }}" @checked(old('allow_one_time', $campaign->allow_one_time))> Wpłaty jednorazowe</label>
                <label class="inline-flex items-center gap-2"><input type="hidden" name="allow_recurring" value="0"><input type="checkbox" name="allow_recurring" value="1" x-model="recurring" class="{{ $chk }}" @checked(old('allow_recurring', $campaign->allow_recurring)) @disabled(! $pro('recurring'))> Wpłaty co miesiąc (karta) {!! $pro('recurring') ? '' : $proBadge !!}</label>
                <label class="inline-flex items-center gap-2"><input type="hidden" name="allow_custom_amount" value="0"><input type="checkbox" name="allow_custom_amount" value="1" class="{{ $chk }}" @checked(old('allow_custom_amount', $campaign->allow_custom_amount))> Pole „Inna kwota”</label>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div><label for="min_amount" class="{{ $lbl }}">Kwota minimalna</label><input id="min_amount" name="min_amount" inputmode="decimal" required value="{{ old('min_amount', $dec($campaign->min_amount)) }}" class="{{ $inp }}"></div>
                <div><label for="max_amount" class="{{ $lbl }}">Kwota maksymalna</label><input id="max_amount" name="max_amount" inputmode="decimal" required value="{{ old('max_amount', $dec($campaign->max_amount)) }}" class="{{ $inp }}"></div>
                <div x-show="recurring" x-cloak><label for="default_frequency" class="{{ $lbl }}">Domyślnie zaznaczone</label>
                    <select id="default_frequency" name="default_frequency" class="{{ $inp }}"><option value="one_time" @selected(old('default_frequency', $campaign->default_frequency) === 'one_time')>Jednorazowo</option><option value="monthly" @selected(old('default_frequency', $campaign->default_frequency) === 'monthly')>Co miesiąc</option></select></div>
            </div>

            <fieldset x-data="{ tiers: @js(array_values($tiers)), def: @js($defaultTier === false ? -1 : (int) $defaultTier) }">
                <legend class="{{ $lbl }}">Kafelki kwot z opisami wpływu {!! $pro('impact') ? '' : $proBadge !!}</legend>
                <p class="mb-3 text-xs text-muted">Po kliknięciu kafelka formularz pokazuje opis, np. „50 zł = godzina wsparcia specjalistycznego”. @unless ($pro('impact')) W planie basic kafelki działają bez opisów i grafik. @endunless</p>
                <template x-for="(tier, i) in tiers" :key="i">
                    <div class="dn-tier-row mb-3 rounded-md bg-gray-50 p-3">
                        <div><label :for="'tier-amount-' + i" class="{{ $lbl }}">Kwota</label><input :id="'tier-amount-' + i" :name="'tiers[' + i + '][amount]'" x-model="tier.amount" inputmode="decimal" class="{{ $inp }}"></div>
                        <div><label :for="'tier-freq-' + i" class="{{ $lbl }}">Dla</label>
                            <select :id="'tier-freq-' + i" :name="'tiers[' + i + '][frequency]'" x-model="tier.frequency" class="{{ $inp }}"><option value="any">obu</option><option value="one_time">jednorazowych</option><option value="monthly">miesięcznych</option></select></div>
                        <div class="space-y-1">
                            @foreach (\Modules\Donations\Services\Locale::enabled() as $code => $langLabel)
                                <label class="block text-xs font-bold" :for="'tier-desc-{{ $code }}-' + i">Opis wpływu — {{ $langLabel }}</label>
                                <input :id="'tier-desc-{{ $code }}-' + i" :name="'tiers[' + i + '][description][{{ $code }}]'" x-model="tier.description['{{ $code }}']" class="{{ $inp }} text-sm" lang="{{ $code }}" @disabled(! $pro('impact'))>
                            @endforeach
                        </div>
                        <div class="space-y-2">
                            <div><label :for="'tier-icon-' + i" class="{{ $lbl }}">Ikona (Font Awesome)</label><input :id="'tier-icon-' + i" :name="'tiers[' + i + '][icon]'" x-model="tier.icon" placeholder="fa-heart" class="{{ $inp }}" @disabled(! $pro('impact'))></div>
                            <div><label :for="'tier-img-' + i" class="{{ $lbl }}">Grafika (adres)</label><input :id="'tier-img-' + i" :name="'tiers[' + i + '][image_url]'" x-model="tier.image_url" class="{{ $inp }}" @disabled(! $pro('impact'))></div>
                            <label class="inline-flex items-center gap-2 text-sm"><input type="radio" name="default_tier" :value="i" x-model.number="def" class="border-gray-500 text-brand-dark focus:ring-brand-dark"> Domyślnie wybrany</label>
                            <button type="button" @click="tiers.splice(i, 1)" class="block text-sm font-bold text-red-800 underline">Usuń kafelek <span class="sr-only" x-text="tier.amount"></span></button>
                        </div>
                    </div>
                </template>
                <button type="button" x-show="tiers.length < 8" @click="tiers.push({ amount: '', frequency: 'any', description: {}, icon: '', image_url: '' })" class="rounded bg-gray-100 px-3 py-1.5 text-sm font-bold hover:bg-brand-light"><i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj kafelek</button>
            </fieldset>

            <fieldset>
                <legend class="{{ $lbl }}">Bramki dla tej kampanii</legend>
                <p class="mb-2 text-xs text-muted">Nic nie zaznaczone = wszystkie włączone w „Bramki płatności”.</p>
                <div class="flex flex-wrap gap-4 text-sm">
                    @foreach ($gatewayCodes as $code)
                        <label class="inline-flex items-center gap-2"><input type="checkbox" name="gateways[]" value="{{ $code }}" class="{{ $chk }}" @checked(in_array($code, old('gateways', $campaign->gateways ?? []), true))> {{ config('donations.gateways.' . $code . '.label') }}</label>
                    @endforeach
                </div>
            </fieldset>
        </section>

        <section class="space-y-4 rounded-md bg-white p-6" aria-labelledby="sec-ext" x-show="mode === 'embed' || mode === 'external'" x-cloak>
            <h2 id="sec-ext" class="text-lg font-bold">wplacam.ngo.pl i zbiórki zewnętrzne</h2>
            <div x-show="mode === 'embed'"><label for="embed_code" class="{{ $lbl }}">Kod osadzenia widżetu wplacam.ngo.pl {!! $pro('embed') ? '' : $proBadge !!}</label>
                <textarea id="embed_code" name="embed_code" rows="4" class="{{ $inp }} font-mono text-xs" aria-describedby="embed-help">{{ old('embed_code', $campaign->embed_code) }}</textarea>
                <p id="embed-help" class="mt-1 text-xs text-muted">Wklej adres zbiórki (https://wplacam.ngo.pl/…) albo kod &lt;iframe&gt; z panelu wplacam.ngo.pl. Osadzamy tylko ramki z wplacam.ngo.pl.</p></div>
            <div><label for="external_url" class="{{ $lbl }}">Adres zbiórki zewnętrznej (wplacam.ngo.pl, Pomagam.pl)</label>
                <input id="external_url" name="external_url" type="url" value="{{ old('external_url', $campaign->external_url) }}" class="{{ $inp }}" placeholder="https://"></div>
            <p class="text-xs text-muted">Środki zebrane poza CMS doliczysz ręcznie albo z CSV niżej, w sekcji „Środki zebrane poza CMS”.</p>
        </section>

        <section class="space-y-4 rounded-md bg-white p-6" aria-labelledby="sec-offline">
            <h2 id="sec-offline" class="text-lg font-bold">Wpłaty bez prowizji</h2>
            <label class="inline-flex items-center gap-2 text-sm"><input type="hidden" name="offline_enabled" value="0"><input type="checkbox" name="offline_enabled" value="1" class="{{ $chk }}" @checked(old('offline_enabled', $campaign->offline_enabled))> Pokaż rachunki bankowe z kodem QR i przyciskiem kopiowania</label>
            <fieldset><legend class="{{ $lbl }}">Rachunki (nic nie zaznaczone = wszystkie aktywne)</legend>
                <div class="flex flex-wrap gap-4 text-sm">
                    @forelse ($bankAccounts as $acc)
                        <label class="inline-flex items-center gap-2"><input type="checkbox" name="bank_account_ids[]" value="{{ $acc->id }}" class="{{ $chk }}" @checked(in_array($acc->id, array_map('intval', old('bank_account_ids', $campaign->bank_account_ids ?? [])), true))> {{ $acc->tr('label', 'pl') }} ({{ $acc->currency }})</label>
                    @empty
                        <p class="text-muted">Brak rachunków — <a class="font-bold text-brand-dark underline" href="{{ route('admin.donations_module.rachunki.create') }}">dodaj rachunek</a>.</p>
                    @endforelse
                </div></fieldset>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label for="blik_phone" class="{{ $lbl }}">Przelew na telefon BLIK — numer</label><input id="blik_phone" name="blik_phone" inputmode="tel" value="{{ old('blik_phone', $campaign->blik_phone) }}" class="{{ $inp }}" placeholder="np. 500 600 700"></div>
                <div><label for="blik_phone_name" class="{{ $lbl }}">Odbiorca widoczny w aplikacji</label><input id="blik_phone_name" name="blik_phone_name" value="{{ old('blik_phone_name', $campaign->blik_phone_name) }}" class="{{ $inp }}"></div>
            </div>
        </section>

        <section class="space-y-4 rounded-md bg-white p-6" aria-labelledby="sec-social">
            <h2 id="sec-social" class="text-lg font-bold">Ostatnie wpłaty i licznik</h2>
            <div class="flex flex-wrap items-end gap-6 text-sm">
                <label class="inline-flex items-center gap-2"><input type="hidden" name="ticker_enabled" value="0"><input type="checkbox" name="ticker_enabled" value="1" class="{{ $chk }}" @checked(old('ticker_enabled', $campaign->ticker_enabled))> Lista ostatnich wpłat (tylko za zgodą darczyńcy)</label>
                <div><label for="ticker_limit" class="{{ $lbl }}">Ile pozycji</label><input id="ticker_limit" type="number" min="1" max="20" name="ticker_limit" value="{{ old('ticker_limit', $campaign->ticker_limit) }}" class="{{ $inp }} w-24"></div>
                <label class="inline-flex items-center gap-2"><input type="hidden" name="show_donors_count" value="0"><input type="checkbox" name="show_donors_count" value="1" class="{{ $chk }}" @checked(old('show_donors_count', $campaign->show_donors_count))> Pokaż liczbę darczyńców</label>
            </div>
        </section>

        <section class="space-y-4 rounded-md bg-white p-6" aria-labelledby="sec-reward" x-show="type === 'goal'" x-cloak>
            <h2 id="sec-reward" class="text-lg font-bold">Cegiełka rzeczowa</h2>
            <label class="inline-flex items-center gap-2 text-sm"><input type="hidden" name="rewards_enabled" value="0"><input type="checkbox" name="rewards_enabled" value="1" class="{{ $chk }}" @checked(old('rewards_enabled', $campaign->rewards_enabled))> Podziękowanie wysyłane pocztą (formularz zapyta o adres wysyłki)</label>
            <div class="max-w-xs"><label for="reward_min_amount" class="{{ $lbl }}">Od kwoty</label><input id="reward_min_amount" name="reward_min_amount" inputmode="decimal" value="{{ old('reward_min_amount', $dec($campaign->reward_min_amount)) }}" class="{{ $inp }}"></div>
            @include('donations::admin.partials.tr-field', ['name' => 'reward_description', 'label' => 'Opis podziękowania (np. kalendarz na 2027 r.)', 'value' => $campaign->reward_description, 'type' => 'textarea', 'rows' => 2])
        </section>
        </fieldset>

        <div class="flex flex-wrap items-center gap-2">
            @if ($canManage)<button type="submit" class="rounded bg-brand-dark px-5 py-2 text-sm font-bold text-white hover:bg-ink">Zapisz kampanię</button>@endif
            <a href="{{ route('admin.donations_module.campaigns.index') }}" class="rounded-md bg-gray-100 px-5 py-2 text-sm font-bold text-gray-700 hover:bg-brand-light">Wróć do listy</a>
            @if ($campaign->exists)<a href="{{ route('donations.show', $campaign) }}?podglad=1" target="_blank" rel="noopener" class="ml-auto text-sm font-bold text-brand-dark underline">Podgląd strony (nowe okno)</a>@endif
        </div>
    </form>

    @if ($campaign->exists && $canContributions)
        <section class="mt-8 space-y-4 rounded-md bg-white p-6" aria-labelledby="sec-external">
            <h2 id="sec-external" class="text-lg font-bold">Środki zebrane poza CMS</h2>
            <p class="text-sm text-muted">Doliczane do licznika i paska postępu: wplacam.ngo.pl, Pomagam.pl, przelewy tradycyjne. Razem: <strong>{{ \Modules\Donations\Services\Money::format((int) $campaign->externalContributions->sum('amount'), $campaign->currency) }}</strong>.</p>
            @if ($campaign->externalContributions->isNotEmpty())
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase text-muted"><tr><th class="py-1">Data</th><th class="py-1">Źródło</th><th class="py-1 text-right">Kwota</th><th class="py-1 text-right">Wpłat</th><th class="py-1">Opis</th><th class="py-1"><span class="sr-only">Akcje</span></th></tr></thead>
                    <tbody>
                    @foreach ($campaign->externalContributions as $ec)
                        <tr class="border-t border-gray-100"><td class="py-1">{{ $ec->contributed_on->format('d.m.Y') }}</td><td class="py-1">{{ \Modules\Donations\Models\ExternalContribution::SOURCES[$ec->source] ?? $ec->source }}</td>
                            <td class="py-1 text-right">{{ \Modules\Donations\Services\Money::format($ec->amount, $campaign->currency) }}</td><td class="py-1 text-right">{{ $ec->donors_count }}</td><td class="py-1">{{ $ec->note }}</td>
                            <td class="py-1 text-right"><form method="POST" action="{{ route('admin.donations_module.external.destroy', [$campaign, $ec]) }}" onsubmit="return confirm('Usunąć tę pozycję?')">@csrf @method('DELETE')<button class="text-red-800 underline" type="submit">Usuń<span class="sr-only"> pozycję z {{ $ec->contributed_on->format('d.m.Y') }}</span></button></form></td></tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
            <div class="grid gap-6 lg:grid-cols-2">
                <form method="POST" action="{{ route('admin.donations_module.external.store', $campaign) }}" class="space-y-3 rounded-md bg-gray-50 p-4">
                    @csrf
                    <h3 class="font-bold">Dolicz ręcznie</h3>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div><label for="ec-source" class="{{ $lbl }}">Źródło</label><select id="ec-source" name="source" class="{{ $inp }}">@foreach (\Modules\Donations\Models\ExternalContribution::SOURCES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                        <div><label for="ec-date" class="{{ $lbl }}">Data</label><input id="ec-date" type="date" name="contributed_on" value="{{ now()->format('Y-m-d') }}" required class="{{ $inp }}"></div>
                        <div><label for="ec-amount" class="{{ $lbl }}">Kwota</label><input id="ec-amount" name="amount" inputmode="decimal" required class="{{ $inp }}"></div>
                        <div><label for="ec-count" class="{{ $lbl }}">Liczba wpłat</label><input id="ec-count" type="number" min="0" name="donors_count" value="1" class="{{ $inp }}"></div>
                    </div>
                    <div><label for="ec-note" class="{{ $lbl }}">Opis</label><input id="ec-note" name="note" maxlength="255" class="{{ $inp }}"></div>
                    <button class="rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink" type="submit">Dolicz</button>
                </form>
                <form method="POST" action="{{ route('admin.donations_module.external.import', $campaign) }}" enctype="multipart/form-data" class="space-y-3 rounded-md bg-gray-50 p-4">
                    @csrf
                    <h3 class="font-bold">Import z CSV</h3>
                    <p class="text-xs text-muted" id="csv-help">Kolumny: <code>data;kwota;liczba wpłat;identyfikator;opis</code> (trzy ostatnie opcjonalne). Ten sam identyfikator nie zostanie doliczony dwa razy.</p>
                    <div><label for="csv-source" class="{{ $lbl }}">Źródło</label><select id="csv-source" name="source" class="{{ $inp }}">@foreach (\Modules\Donations\Models\ExternalContribution::SOURCES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                    <div><label for="csv-file" class="{{ $lbl }}">Plik CSV</label><input id="csv-file" type="file" name="file" accept=".csv,text/csv" required aria-describedby="csv-help" class="text-sm"></div>
                    <button class="rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink" type="submit">Importuj</button>
                </form>
            </div>
        </section>
    @endif
    @if ($campaign->exists)
        @if ($canManage)
            <form method="POST" action="{{ route('admin.donations_module.campaigns.destroy', $campaign) }}" class="mt-6" onsubmit="return confirm('Usunąć kampanię? Kampania z wpłatami zostanie tylko zakończona.')">
                @csrf @method('DELETE')
                <button type="submit" class="text-sm font-bold text-red-800 underline">Usuń kampanię</button>
            </form>
        @endif
    @endif
    @include('donations::admin.partials.image-picker-script')
    <style>
        /* Bez zależności od zbudowanego CSS: wiersz kafelka w 4 kolumnach od 48 rem. */
        .dn-tier-row { display: grid; gap: .75rem; }
        @media (min-width: 48rem) { .dn-tier-row { grid-template-columns: 7rem 10rem minmax(0, 1fr) 14rem; align-items: start; } }
    </style>
@endsection
