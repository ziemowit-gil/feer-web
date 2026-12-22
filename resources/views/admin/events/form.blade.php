@extends('admin.layout')

@section('title', $event->exists ? 'Edytuj wydarzenie' : 'Nowe wydarzenie')

@php
    $action = $event->exists ? route('admin.wydarzenia.update', $event) : route('admin.wydarzenia.store');
    // Stan sekcji opcjonalnych: po błędzie walidacji liczą się wartości z formularza.
    $evfFilled = [
        'powtarzanie' => filled(old('recurrence_type', $event->recurrence_type)) || $event->isInstance(),
        'korzysci' => filled(old('benefits', $event->benefits)),
        'prowadzacy' => filled(old('facilitator_name', $event->facilitator_name)),
        'faq' => count(array_filter((array) old('faqs', $event->exists ? $event->faqs->all() : []))) > 0,
    ];
    $evfNav = ['podstawy' => 'Opis', 'termin' => 'Termin', 'powtarzanie' => 'Powtarzanie', 'miejsce' => 'Miejsce', 'zapisy' => 'Zapisy i kontakt', 'korzysci' => 'Korzyści', 'prowadzacy' => 'Osoba prowadząca', 'faq' => 'Pytania'];
@endphp

@section('content')
    @include('admin.partials.readable-form-css')
    @include('admin.events._form-css')

    <div class="evf-top">
        <a href="{{ route('admin.wydarzenia.index') }}" class="evl-btn gap-2"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Lista wydarzeń</a>
        @if ($event->exists && $event->is_published)
            <a href="{{ route('events.show', $event) }}" class="evl-btn">Zobacz na stronie</a>
        @endif
        @if ($event->exists)
            @include('admin.partials.copy-to-site', ['action' => route('admin.wydarzenia.copy-to-site', $event), 'siteId' => $event->site_id, 'label' => $event->title, 'note' => 'Kopia będzie szkicem z tym samym terminem.', 'variant' => 'button', 'buttonClass' => 'evl-btn gap-2'])
        @endif
        @include('admin.partials.template-panel', [
            'templateType'   => 'event',
            'templateFields' => ['type', 'mode', 'location', 'online_url', 'audience', 'registration_cta_label', 'contact_email', 'price_info'],
        ])
    </div>

    <form id="event-form" method="POST" action="{{ $action }}" enctype="multipart/form-data" class="evf" data-readable
        x-data="{ mode: @js(old('mode', $event->mode ?: 'stacjonarnie')) }">
        @csrf
        @if ($event->exists) @method('PUT') @endif

        <nav class="evf-nav" aria-label="Sekcje formularza">
            <ul role="list">
                @foreach ($evfNav as $evfId => $evfLabel)
                    <li><a href="#evf-{{ $evfId }}">{{ $evfLabel }}</a></li>
                @endforeach
            </ul>
        </nav>

        <div class="evf-main">
        @if ($errors->any())
            <div class="evf-errors" role="alert" tabindex="-1">
                <p>Popraw te pola, żeby zapisać wydarzenie:</p>
                <ul>
                    @foreach ($errors->keys() as $evfKey)
                        <li><a href="#{{ $evfKey }}">{{ $errors->first($evfKey) }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section id="evf-podstawy" class="evf-sec" aria-labelledby="evf-podstawy-h">
            <header><h2 id="evf-podstawy-h">Opis</h2><p>Co to za wydarzenie i dla kogo.</p></header>
            <div class="evf-body">
        <div class="space-y-5">
            <div>
                <label for="title" class="mb-1 block text-sm font-bold">Tytuł wydarzenia <span aria-hidden="true" class="text-red-600">*</span></label>
                <input type="text" id="title" name="title" value="{{ old('title', $event->title) }}" required maxlength="160" placeholder="np. Szkolenie z dostępności cyfrowej (WCAG) dla NGO"
                    class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
            </div>
            <div>
                <label for="lead" class="mb-1 block text-sm font-bold">Krótki opis (1–2 zdania) <span aria-hidden="true" class="text-red-600">*</span></label>
                <textarea id="lead" name="lead" rows="2" required maxlength="300" placeholder="Dla kogo jest to wydarzenie i co uczestnik z niego wyniesie."
                    class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">{{ old('lead', $event->lead) }}</textarea>
            </div>
            <div>
                <label for="description" class="mb-1 block text-sm font-bold">Pełny opis <span class="font-normal text-muted">(opcjonalnie)</span></label>
                <textarea id="description" name="description" rows="12" maxlength="10000" placeholder="Program, agenda, dla kogo, co zapewniamy…"
                    class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">{{ old('description', $event->description) }}</textarea>
                <p class="mt-1 text-xs text-muted">Zwykły tekst — akapity i przejścia do nowej linii zostaną zachowane.@if (($siteSettings->site_template ?? 'default') === 'ready4it') Możesz też użyć: <code>## Nagłówek</code>, <code>**pogrubienie**</code>, <code>- lista</code>, <code>[napis](https://adres)</code>.@endif</p>
            </div>
            @if (($siteSettings->site_template ?? 'default') === 'ready4it')
                <div>
                    <label for="cover" class="mb-1 block text-sm font-bold">Grafika wydarzenia <span class="font-normal text-muted">(opcjonalnie)</span></label>
                    @if ($event->exists && $event->coverUrl())
                        <img src="{{ $event->coverUrl() }}" alt="Obecna grafika wydarzenia" class="mb-2 h-32 rounded object-cover">
                        <label class="mb-2 flex items-center gap-2 text-sm"><input type="checkbox" name="remove_cover" value="1" class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark"> Usuń grafikę</label>
                    @endif
                    <input type="file" id="cover" name="cover" accept="image/*" aria-describedby="cover-hint" class="w-full text-sm">
                    <p id="cover-hint" class="mt-1 text-xs text-muted">Proporcje 16:9, do 4 MB. Informacje z grafiki wpisz też w opisie, bo czytnik ekranu ich nie odczyta. Bez grafiki na stronie wydarzenia pojawi się duża data.</p>
                </div>
            @endif
        </div>
            </div>
        </section>

        <section id="evf-termin" class="evf-sec" aria-labelledby="evf-termin-h">
            <header><h2 id="evf-termin-h">Termin</h2><p>Rodzaj, godziny i koszt.</p></header>
            <div class="evf-body">
        <fieldset class="space-y-4">
            <legend class="sr-only">Rodzaj i termin</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="type" class="mb-1 block text-sm font-bold">Rodzaj <span aria-hidden="true" class="text-red-600">*</span></label>
                    <select id="type" name="type" class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                        @foreach ($siteSettings->availableOptions('event_types', \App\Models\Event::TYPES, $event->type) as $value => $label)
                            <option value="{{ $value }}" {{ old('type', $event->type) === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="price_info" class="mb-1 block text-sm font-bold">Koszt <span class="font-normal text-muted">(opcjonalnie)</span></label>
                    <input type="text" id="price_info" name="price_info" value="{{ old('price_info', $event->price_info) }}" maxlength="100" placeholder="np. Bezpłatne / 50 zł"
                        class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="starts_at" class="mb-1 block text-sm font-bold">Rozpoczęcie <span aria-hidden="true" class="text-red-600">*</span></label>
                    <input type="datetime-local" id="starts_at" name="starts_at" required
                        value="{{ old('starts_at', $event->starts_at?->format('Y-m-d\TH:i')) }}"
                        class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                </div>
                <div>
                    <label for="ends_at" class="mb-1 block text-sm font-bold">Zakończenie <span class="font-normal text-muted">(opcjonalnie)</span></label>
                    <input type="datetime-local" id="ends_at" name="ends_at"
                        value="{{ old('ends_at', $event->ends_at?->format('Y-m-d\TH:i')) }}"
                        class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                </div>
            </div>
        </fieldset>
            </div>
        </section>

        <details id="evf-powtarzanie" class="pe-section evf-opt" data-pe-section="powtarzanie">
            <summary><span class="evf-opt-title">Powtarzanie</span><span class="evf-opt-hint">Seria co tydzień, miesiąc lub rok</span><span class="evl-dot {{ $evfFilled['powtarzanie'] ? '' : 'is-draft' }}">{{ $evfFilled['powtarzanie'] ? 'Uzupełnione' : 'Puste' }}</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></summary>
            <div class="evf-opt-body">
        @if (! $event->isInstance())
        <fieldset class="space-y-4"
            x-data="{
                enabled: @js(old('recurrence_type', $event->recurrence_type) !== null),
            }">
            <legend class="sr-only">Powtarzanie <span class="font-normal text-muted">(opcjonalnie)</span></legend>

            @if ($event->isSeries())
                <p class="rounded-md bg-brand-light px-3 py-2 text-xs text-ink">
                    <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                    Seria &middot; {{ $event->instances()->count() }} {{ $event->instances()->count() === 1 ? 'instancja' : ($event->instances()->count() < 5 ? 'instancje' : 'instancji') }}.
                    Zapisanie formularza <strong>wygeneruje instancje od nowa</strong>.
                </p>
            @endif

            <label class="flex items-center gap-2">
                <input type="checkbox" x-model="enabled"
                    class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark"
                    aria-expanded="enabled" aria-controls="recurrence-fields">
                <span class="text-sm font-bold">Ustaw powtarzanie</span>
            </label>

            <div id="recurrence-fields" x-show="enabled" x-cloak class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="recurrence_type" class="mb-1 block text-sm font-bold">Częstotliwość</label>
                    <select id="recurrence_type" :name="enabled ? 'recurrence_type' : null"
                        class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                        @foreach (\App\Models\Event::RECURRENCE_TYPES as $value => $label)
                            <option value="{{ $value }}"
                                {{ old('recurrence_type', $event->recurrence_type) === $value ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="recurrence_ends_at" class="mb-1 block text-sm font-bold">Zakończ serię dnia <span class="font-normal text-muted">(opcjonalnie)</span></label>
                    <input type="date" id="recurrence_ends_at" :name="enabled ? 'recurrence_ends_at' : null"
                        value="{{ old('recurrence_ends_at', $event->recurrence_ends_at?->format('Y-m-d')) }}"
                        class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                    <p class="mt-1 text-xs text-muted">Gdy puste: maks. 12 mies. (co tydzień/2 tyg.) lub 3 lata (co mies./rok). Maks. 52 instancje.</p>
                </div>
            </div>
        </fieldset>
        @else
            {{-- Informacja dla instancji serii --}}
            <div class="rounded-md bg-brand-light px-4 py-3 text-sm text-ink">
                <i class="fa-solid fa-link" aria-hidden="true"></i>
                To jest <strong>instancja serii</strong> — edytujesz tylko to wystąpienie.
                <a href="{{ route('admin.wydarzenia.edit', $event->parent) }}" class="ml-1 font-bold underline hover:text-blue-900">
                    Przejdź do serii ({{ $event->parent->title }})
                </a>
            </div>
        @endif
            </div>
        </details>

        <section id="evf-miejsce" class="evf-sec" aria-labelledby="evf-miejsce-h">
            <header><h2 id="evf-miejsce-h">Miejsce</h2><p>Adres z mapą albo link online.</p></header>
            <div class="evf-body">
        <fieldset class="space-y-4">
            <legend class="sr-only">Miejsce</legend>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="mode" class="mb-1 block text-sm font-bold">Tryb <span aria-hidden="true" class="text-red-600">*</span></label>
                    <select id="mode" name="mode" x-model="mode" class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                        @foreach (\App\Models\Event::MODES as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="mode !== 'zdalnie'" x-cloak class="sm:col-span-2"
                    x-data="{
                        lat: @js(old('latitude', $event->latitude)),
                        lng: @js(old('longitude', $event->longitude)),
                        map: null, marker: null,
                        initMap() {
                            if (this.map) return;
                            this.$nextTick(() => {
                                const startLat = this.lat || 50.0647;
                                const startLng = this.lng || 19.9450;
                                this.map = L.map(this.$refs.mapEl).setView([startLat, startLng], this.lat ? 14 : 6);
                                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                    attribution: '© <a href=\'https://www.openstreetmap.org/copyright\'>OpenStreetMap</a>'
                                }).addTo(this.map);
                                if (this.lat && this.lng) {
                                    this.marker = L.marker([this.lat, this.lng], { draggable: true }).addTo(this.map);
                                    this.marker.on('dragend', e => {
                                        const p = e.target.getLatLng();
                                        this.lat = p.lat.toFixed(7);
                                        this.lng = p.lng.toFixed(7);
                                    });
                                }
                                this.map.on('click', e => {
                                    this.lat = e.latlng.lat.toFixed(7);
                                    this.lng = e.latlng.lng.toFixed(7);
                                    if (this.marker) { this.marker.setLatLng(e.latlng); }
                                    else {
                                        this.marker = L.marker(e.latlng, { draggable: true }).addTo(this.map);
                                        this.marker.on('dragend', ev => {
                                            const p = ev.target.getLatLng();
                                            this.lat = p.lat.toFixed(7);
                                            this.lng = p.lng.toFixed(7);
                                        });
                                    }
                                });
                            });
                        },
                        clearPin() { this.lat = null; this.lng = null; if (this.marker) { this.marker.remove(); this.marker = null; } }
                    }">
                    <label for="location" class="mb-1 block text-sm font-bold">Miejsce</label>
                    <input type="text" id="location" name="location" value="{{ old('location', $event->location) }}" maxlength="255" placeholder="np. Nowy Sącz, ul. Barbackiego 28"
                        class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                    <p class="mt-1 text-xs text-muted">Wymagane, chyba że wydarzenie jest w pełni zdalne.</p>

                    {{-- Mapa —pin lokalizacji --}}
                    <div class="mt-3">
                        <div class="mb-1 flex items-center justify-between">
                            <p class="text-xs font-bold text-muted">
                                Pin na mapie <span class="font-normal">(opcjonalnie — kliknij mapę, aby ustawić)</span>
                            </p>
                            <button type="button" x-show="lat" @click="clearPin()"
                                class="text-xs text-muted hover:text-red-600" aria-label="Usuń pin">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i> Usuń pin
                            </button>
                        </div>

                        <div x-ref="mapEl" class="evf-map h-56 w-full overflow-hidden rounded-md bg-gray-50"
                            x-init="new IntersectionObserver((seen, watcher) => { if (seen[0].isIntersecting && window.L) { initMap(); watcher.disconnect(); } }).observe($el)"
                            @click="if (!map) initMap()"></div>

                        <p x-show="lat" class="mt-1 text-xs text-muted">
                            <span x-text="lat"></span>, <span x-text="lng"></span>
                        </p>
                        <p x-show="!lat" class="mt-1 text-xs text-muted">Brak pinu — kliknij mapę, aby dodać.</p>
                    </div>

                    <input type="hidden" name="latitude" :value="lat">
                    <input type="hidden" name="longitude" :value="lng">
                </div>
            </div>
            <div x-show="mode !== 'stacjonarnie'" x-cloak>
                <label for="online_url" class="mb-1 block text-sm font-bold">Link do spotkania online <span class="font-normal text-muted">(opcjonalnie)</span></label>
                <input type="url" id="online_url" name="online_url" value="{{ old('online_url', $event->online_url) }}" maxlength="500" placeholder="https://..."
                    class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
            </div>
        </fieldset>
            </div>
        </section>

        <section id="evf-zapisy" class="evf-sec" aria-labelledby="evf-zapisy-h">
            <header><h2 id="evf-zapisy-h">Zapisy i kontakt</h2><p>Limit miejsc, formularz i e-mail.</p></header>
            <div class="evf-body">
            @if (\App\Support\Ready4it::meetupsActive())
                <p class="evf-note">
                    @if ($event->exists)
                        Program z prelegentami i zapisy z listą rezerwową ustawisz w <a href="{{ route('admin.meetupy.edit', $event) }}">danych meetupu</a>. Włączone tam zapisy zastępują link i przycisk z tej sekcji.
                    @else
                        Program z prelegentami i zapisy z listą rezerwową ustawisz po zapisaniu wydarzenia, w Działalność → Meetupy.
                    @endif
                </p>
            @endif
        <fieldset class="space-y-4"
            x-data="{ hide: @js(old('hide_registration', $event->hide_registration ?? false)) }">
            <legend class="sr-only">Zapisy i kontakt</legend>

            <label class="flex items-center gap-2">
                <input type="checkbox" name="hide_registration" value="1"
                    x-model="hide"
                    {{ old('hide_registration', $event->hide_registration) ? 'checked' : '' }}
                    class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                <span class="text-sm font-bold">Nie pokazuj przycisku zapisów na stronie</span>
            </label>

            <div x-show="!hide" x-cloak class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="capacity" class="mb-1 block text-sm font-bold">Limit miejsc <span class="font-normal text-muted">(opcjonalnie)</span></label>
                        <input type="number" id="capacity" name="capacity" value="{{ old('capacity', $event->capacity) }}" min="1" max="9999" placeholder="np. 20"
                            class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                        <p class="mt-1 text-xs text-muted">Gdy puste — brak limitu.</p>
                    </div>
                    <div>
                        <label for="capacity_note" class="mb-1 block text-sm font-bold">Komentarz do limitu <span class="font-normal text-muted">(opcjonalnie)</span></label>
                        <input type="text" id="capacity_note" name="capacity_note" value="{{ old('capacity_note', $event->capacity_note) }}" maxlength="255"
                            placeholder="np. Rejestracja w kolejności zgłoszeń"
                            class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="registration_url" class="mb-1 block text-sm font-bold">Link do zapisów</label>
                        <input type="url" id="registration_url" name="registration_url" value="{{ old('registration_url', $event->registration_url) }}" maxlength="500" placeholder="https://..."
                            class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                        <p class="mt-1 text-xs text-muted">Zewnętrzny formularz (Typeform, Google Forms). Gdy pusty, przycisk zapisu użyje e-maila poniżej.</p>
                    </div>
                    <div>
                        <label for="registration_cta_label" class="mb-1 block text-sm font-bold">Napis na przycisku</label>
                        <input type="text" id="registration_cta_label" name="registration_cta_label" value="{{ old('registration_cta_label', $event->registration_cta_label ?: 'Zapisz się') }}" maxlength="60"
                            class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                    </div>
                </div>
                @include('admin.partials.szo-form-select', [
                    'model' => $event,
                    'label' => 'Formularz zapisów z SZO',
                    'emptyLabel' => '— bez formularza (przycisk z linkiem lub e-mailem) —',
                    'help' => 'Formularz pojawi się na stronie wydarzenia w sekcji „Zapisy i kontakt”, a przycisk zapisu będzie do niego prowadził (ma pierwszeństwo przed linkiem do zapisów). Po terminie wydarzenia formularz znika.',
                ])
                <div>
                    <label for="contact_email" class="mb-1 block text-sm font-bold">E-mail kontaktowy <span class="font-normal text-muted">(zapasowo, gdy brak linku)</span></label>
                    <input type="email" id="contact_email" name="contact_email" value="{{ old('contact_email', $event->contact_email) }}" maxlength="255" placeholder="np. szkolenia@feer.org.pl"
                        class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                </div>
            </div>
        </fieldset>
            </div>
        </section>

        <details id="evf-korzysci" class="pe-section evf-opt" data-pe-section="korzysci">
            <summary><span class="evf-opt-title">Korzyści</span><span class="evf-opt-hint">Lista „Co zyskasz?”</span><span class="evl-dot {{ $evfFilled['korzysci'] ? '' : 'is-draft' }}">{{ $evfFilled['korzysci'] ? 'Uzupełnione' : 'Puste' }}</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></summary>
            <div class="evf-opt-body">
        <fieldset class="space-y-4"
            x-data="{ enabled: @js(old('show_benefits', $event->show_benefits ?? false)) }">
            <legend class="sr-only">Korzyści — co zyskasz? <span class="font-normal text-muted">(opcjonalnie)</span></legend>

            <label class="flex items-center gap-2">
                <input type="checkbox" name="show_benefits" value="1"
                    x-model="enabled"
                    {{ old('show_benefits', $event->show_benefits) ? 'checked' : '' }}
                    class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark"
                    aria-expanded="enabled" aria-controls="benefits-fields">
                <span class="text-sm font-bold">Pokaż sekcję „Co zyskasz?" na stronie</span>
            </label>

            <div id="benefits-fields" x-show="enabled" x-cloak>
                <label for="benefits" class="mb-1 block text-sm font-bold">Lista korzyści</label>
                <textarea id="benefits" name="benefits" rows="6" maxlength="5000"
                    placeholder="Każda linia to osobna korzyść, np.:&#10;Poznasz standardy WCAG 2.2&#10;Otrzymasz gotowe szablony do pracy&#10;Uzyskasz certyfikat ukończenia"
                    class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">{{ old('benefits', $event->benefits) }}</textarea>
                <p class="mt-1 text-xs text-muted">Każda linia tekstu wyświetli się jako osobny punkt na stronie.</p>
            </div>
        </fieldset>
            </div>
        </details>

        <details id="evf-prowadzacy" class="pe-section evf-opt" data-pe-section="prowadzacy">
            <summary><span class="evf-opt-title">Osoba prowadząca</span><span class="evf-opt-hint">Zdjęcie, bio i linki</span><span class="evl-dot {{ $evfFilled['prowadzacy'] ? '' : 'is-draft' }}">{{ $evfFilled['prowadzacy'] ? 'Uzupełnione' : 'Puste' }}</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></summary>
            <div class="evf-opt-body">
        <fieldset class="space-y-4"
            x-data="{
                preview: @js($event->facilitatorPhotoUrl()),
                catalog: @js($facilitatorCatalog ?? []),
                pickerOpen: false,
                facilitatorId: @js(old('facilitator_id', $event->facilitator_id)),
                fname: @js(old('facilitator_name', $event->facilitator_name) ?? ''),
                frole: @js(old('facilitator_role', $event->facilitator_role) ?? ''),
                fbio: @js(old('facilitator_bio', $event->facilitator_bio) ?? ''),
                fwebsite: @js(old('facilitator_website', $event->facilitator_website) ?? ''),
                flinkedin: @js(old('facilitator_linkedin', $event->facilitator_linkedin) ?? ''),
                ffacebook: @js(old('facilitator_facebook', $event->facilitator_facebook) ?? ''),
                finstagram: @js(old('facilitator_instagram', $event->facilitator_instagram) ?? ''),
                ftwitter: @js(old('facilitator_twitter', $event->facilitator_twitter) ?? ''),
                pick(f) {
                    this.facilitatorId = f.id;
                    this.fname = f.name;
                    this.frole = f.role;
                    this.fbio = f.bio;
                    this.fwebsite = f.website;
                    this.flinkedin = f.linkedin;
                    this.ffacebook = f.facebook;
                    this.finstagram = f.instagram;
                    this.ftwitter = f.twitter;
                    this.preview = f.photo;
                    this.pickerOpen = false;
                }
            }" @click.outside="pickerOpen = false">
            <legend class="sr-only">Osoba prowadząca <span class="font-normal text-muted">(opcjonalnie)</span></legend>

            <input type="hidden" name="facilitator_id" :value="facilitatorId">

            {{-- Picker z katalogu --}}
            <template x-if="catalog.length > 0">
                <div class="relative">
                    <button type="button" @click="pickerOpen = !pickerOpen"
                        class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium text-muted hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-1 bg-gray-100 hover:bg-brand-light">
                        <i class="fa-solid fa-address-book" aria-hidden="true"></i>
                        Wybierz z katalogu
                        <i class="fa-solid fa-chevron-down text-xs" :class="pickerOpen ? 'rotate-180' : ''" aria-hidden="true"></i>
                    </button>
                    <div x-show="pickerOpen" x-cloak x-transition
                        class="absolute left-0 top-full z-20 mt-1 max-h-72 w-72 overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg"
                        role="listbox" aria-label="Katalog prowadzących">
                        <template x-for="f in catalog" :key="f.id">
                            <button type="button" @click="pick(f)"
                                class="flex w-full items-center gap-3 px-3 py-2.5 text-left hover:bg-gray-50"
                                role="option" :aria-selected="facilitatorId === f.id">
                                <template x-if="f.photo">
                                    <img :src="f.photo" :alt="'Zdjęcie: ' + f.name" class="h-9 w-9 flex-none rounded-full object-cover ring-1 ring-gray-200">
                                </template>
                                <template x-if="!f.photo">
                                    <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-gray-100 text-gray-300">
                                        <i class="fa-solid fa-user text-sm" aria-hidden="true"></i>
                                    </span>
                                </template>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-bold text-ink" x-text="f.name"></p>
                                    <p x-show="f.role" class="truncate text-xs text-muted" x-text="f.role"></p>
                                </div>
                                <i x-show="facilitatorId === f.id" class="fa-solid fa-check flex-none text-brand-dark" aria-hidden="true"></i>
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            <div class="flex flex-wrap items-start gap-5">
                <div class="flex flex-col items-center gap-2">
                    <span class="h-24 w-24 overflow-hidden rounded-full bg-gray-100 ring-1 ring-gray-200">
                        <template x-if="preview">
                            <img :src="preview" alt="Podgląd zdjęcia osoby prowadzącej" class="h-full w-full object-cover">
                        </template>
                        <template x-if="! preview">
                            <span class="flex h-full w-full items-center justify-center text-gray-300">
                                <i class="fa-solid fa-user text-3xl" aria-hidden="true"></i>
                            </span>
                        </template>
                    </span>
                    @if ($event->facilitatorPhotoUrl())
                        <label class="flex items-center gap-1.5 text-xs text-muted">
                            <input type="checkbox" name="remove_facilitator_photo" value="1" class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark"
                                @change="if ($event.target.checked) preview = null">
                            Usuń zdjęcie
                        </label>
                    @endif
                </div>

                <div class="min-w-[16rem] flex-1 space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="facilitator_name" class="mb-1 block text-sm font-bold">Imię i nazwisko</label>
                            <input type="text" id="facilitator_name" name="facilitator_name" x-model="fname" maxlength="160" placeholder="np. Anna Kowalska"
                                class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                        </div>
                        <div>
                            <label for="facilitator_role" class="mb-1 block text-sm font-bold">Rola / tytuł</label>
                            <input type="text" id="facilitator_role" name="facilitator_role" x-model="frole" maxlength="160" placeholder="np. trenerka dostępności cyfrowej"
                                class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                        </div>
                    </div>
                    <div>
                        <label for="facilitator_photo" class="mb-1 block text-sm font-bold">Zdjęcie osoby prowadzącej</label>
                        <input type="file" id="facilitator_photo" name="facilitator_photo" accept="image/*"
                            @change="const f = $event.target.files[0]; if (f) preview = URL.createObjectURL(f)"
                            class="w-full text-sm text-muted file:mr-3 file:rounded file:border-0 file:bg-brand-dark file:px-3 file:py-2 file:text-sm file:font-bold file:text-white hover:file:bg-brand-dark">
                        <p class="mt-1 text-xs text-muted">Kwadratowe zdjęcie wygląda najlepiej (kadrowane do koła). Maks. 4 MB. Zdjęcie z katalogu zostanie skopiowane automatycznie.</p>
                    </div>
                </div>
            </div>

            <div>
                <label for="facilitator_bio" class="mb-1 block text-sm font-bold">Bio</label>
                <textarea id="facilitator_bio" name="facilitator_bio" x-model="fbio" rows="4" maxlength="2000" placeholder="Kilka zdań o doświadczeniu i tym, co uczestnicy zyskają dzięki osobie prowadzącej."
                    class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark"></textarea>
            </div>

            <div class="space-y-3">
                <p class="text-sm font-bold">Linki i social media <span class="font-normal text-muted">(opcjonalnie)</span></p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="flex items-center gap-2">
                        <span class="w-5 flex-none text-center text-muted"><i class="fa-solid fa-globe" aria-hidden="true"></i></span>
                        <div class="flex-1">
                            <label for="facilitator_website" class="mb-0.5 block text-xs font-bold">Strona WWW</label>
                            <input type="url" id="facilitator_website" name="facilitator_website" x-model="fwebsite"
                                maxlength="500" placeholder="https://..."
                                class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-5 flex-none text-center" style="color:#0a66c2"><i class="fa-brands fa-linkedin" aria-hidden="true"></i></span>
                        <div class="flex-1">
                            <label for="facilitator_linkedin" class="mb-0.5 block text-xs font-bold">LinkedIn</label>
                            <input type="url" id="facilitator_linkedin" name="facilitator_linkedin" x-model="flinkedin"
                                maxlength="500" placeholder="https://linkedin.com/in/..."
                                class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-5 flex-none text-center" style="color:#1877f2"><i class="fa-brands fa-facebook" aria-hidden="true"></i></span>
                        <div class="flex-1">
                            <label for="facilitator_facebook" class="mb-0.5 block text-xs font-bold">Facebook</label>
                            <input type="url" id="facilitator_facebook" name="facilitator_facebook" x-model="ffacebook"
                                maxlength="500" placeholder="https://facebook.com/..."
                                class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-5 flex-none text-center" style="color:#e1306c"><i class="fa-brands fa-instagram" aria-hidden="true"></i></span>
                        <div class="flex-1">
                            <label for="facilitator_instagram" class="mb-0.5 block text-xs font-bold">Instagram</label>
                            <input type="url" id="facilitator_instagram" name="facilitator_instagram" x-model="finstagram"
                                maxlength="500" placeholder="https://instagram.com/..."
                                class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-5 flex-none text-center text-ink"><i class="fa-brands fa-x-twitter" aria-hidden="true"></i></span>
                        <div class="flex-1">
                            <label for="facilitator_twitter" class="mb-0.5 block text-xs font-bold">X / Twitter</label>
                            <input type="url" id="facilitator_twitter" name="facilitator_twitter" x-model="ftwitter"
                                maxlength="500" placeholder="https://x.com/..."
                                class="w-full rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
                        </div>
                    </div>
                </div>
            </div>
        </fieldset>
            </div>
        </details>

        <details id="evf-faq" class="pe-section evf-opt" data-pe-section="faq">
            <summary><span class="evf-opt-title">Pytania i odpowiedzi</span><span class="evf-opt-hint">Najczęstsze pytania o to wydarzenie</span><span class="evl-dot {{ $evfFilled['faq'] ? '' : 'is-draft' }}">{{ $evfFilled['faq'] ? 'Uzupełnione' : 'Puste' }}</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></summary>
            <div class="evf-opt-body">
        @php
            $faqsInit = old('faqs', $event->exists
                ? $event->faqs->map(fn ($f) => ['question' => $f->question, 'answer' => $f->answer])->values()->all()
                : []);
            $globalFaqOptions = ($allFaqs ?? collect())->map(fn ($f) => [
                'question' => $f->question,
                'answer' => $f->answer,
                'category' => $f->category,
                'is_published' => (bool) $f->is_published,
            ])->values()->all();
        @endphp
        <fieldset class="space-y-4"
            x-data="{
                faqs: {{ \Illuminate\Support\Js::from(array_values($faqsInit)) }},
                globalFaqs: {{ \Illuminate\Support\Js::from($globalFaqOptions) }},
                pickerOpen: false,
                isAdded(f) { return this.faqs.some((x) => (x.question || '').trim() === f.question.trim()); },
                addGlobal(f) { if (!this.isAdded(f)) this.faqs.push({ question: f.question, answer: f.answer }); },
            }">
            <legend class="sr-only">FAQ — najczęstsze pytania <span class="font-normal text-muted">(opcjonalnie)</span></legend>
            <p class="text-xs text-muted">Pytania i odpowiedzi pojawią się jako rozwijana lista na stronie wydarzenia.</p>

            <template x-for="(faq, i) in faqs" :key="i">
                <div class="p-4 rounded-md bg-gray-50">
                    <div class="mb-2 flex items-center justify-between">
                        <span class="text-sm font-bold text-ink" x-text="'Pytanie ' + (i + 1)"></span>
                        <button type="button" @click="faqs.splice(i, 1)" class="min-h-10 px-2 text-sm font-bold text-red-700 hover:underline">Usuń</button>
                    </div>
                    <input type="text" :name="`faqs[${i}][question]`" x-model="faq.question" maxlength="255" :aria-label="`Pytanie ${i + 1}`" placeholder="np. Czy otrzymam zaświadczenie?"
                        class="mb-2 w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                    <textarea :name="`faqs[${i}][answer]`" x-model="faq.answer" :aria-label="`Odpowiedź ${i + 1}`" rows="3" maxlength="2000" placeholder="Odpowiedź na pytanie."
                        class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark"></textarea>
                </div>
            </template>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="faqs.push({ question: '', answer: '' })"
                    class="evl-btn gap-2">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj pytanie
                </button>

                <template x-if="globalFaqs.length">
                    <button type="button" @click="pickerOpen = !pickerOpen" :aria-expanded="pickerOpen" aria-controls="global-faq-picker"
                        class="evl-btn gap-2">
                        <i class="fa-solid fa-list-check" aria-hidden="true"></i> Dodaj z globalnego FAQ
                    </button>
                </template>
            </div>

            <template x-if="globalFaqs.length">
                <div id="global-faq-picker" x-show="pickerOpen" x-cloak @keydown.escape="pickerOpen = false"
                    class="p-4 rounded-md bg-gray-50">
                    <div class="mb-2 flex items-start justify-between gap-3">
                        <p class="text-xs text-muted">Wybierz pytania z <a href="{{ route('admin.faq.index') }}" class="text-brand-dark underline">globalnego FAQ</a> — treść zostanie skopiowana do listy powyżej i możesz ją dowolnie zmienić dla tego wydarzenia.</p>
                        <button type="button" @click="pickerOpen = false" class="flex-none text-xs font-bold text-muted hover:text-ink">Zamknij</button>
                    </div>
                    <ul class="max-h-56 space-y-1 overflow-auto p-2 rounded-md bg-white">
                        <template x-for="(f, gi) in globalFaqs" :key="gi">
                            <li class="flex items-start justify-between gap-3 rounded px-2 py-1.5 hover:bg-gray-50">
                                <span class="text-sm">
                                    <span class="font-medium text-ink" x-text="f.question"></span>
                                    <span class="ml-1 text-xs text-muted" x-show="f.category" x-text="'(' + f.category + ')'"></span>
                                    <span class="ml-1 text-xs font-bold text-amber-600" x-show="!f.is_published">szkic</span>
                                </span>
                                <button type="button" @click="addGlobal(f)" :disabled="isAdded(f)"
                                    class="flex-none rounded px-2 py-1 text-xs font-bold text-brand-dark hover:bg-brand-light disabled:cursor-default disabled:text-muted disabled:hover:bg-transparent">
                                    <span x-show="!isAdded(f)"><i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj</span>
                                    <span x-show="isAdded(f)"><i class="fa-solid fa-check" aria-hidden="true"></i> Dodane</span>
                                </button>
                            </li>
                        </template>
                    </ul>
                </div>
            </template>
        </fieldset>
            </div>
        </details>

        </div>

        <aside class="evf-side" aria-label="Publikacja wydarzenia">
            <div class="evf-card">
                <h2>Publikacja</h2>
                <label class="evf-switch">
                    <input type="checkbox" name="is_published" value="1" {{ old('is_published', $event->is_published) ? 'checked' : '' }} class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                    <span><strong>Opublikowane</strong> Widoczne na stronie. Z listy znika po terminie.</span>
                </label>
                <label class="evf-switch">
                    <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $event->is_featured) ? 'checked' : '' }} class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark">
                    <span><strong>Wyróżnione</strong> Mocniej zaznaczone na liście w szablonach, które to obsługują.</span>
                </label>
                <button type="submit" class="evl-btn is-main">Zapisz</button>
                <button type="submit" name="draft" value="1" class="evl-btn">Zapisz wersję roboczą</button>
                <p class="evf-small">Wersja robocza nie jest widoczna na stronie.</p>
            </div>
            <details class="evf-card evf-look">
                <summary>Kolory i kolejność <i class="fa-solid fa-chevron-down" aria-hidden="true"></i></summary>
                <div class="space-y-4">
                    <div>
                        <label for="audience" class="mb-1 block text-sm font-bold">Schemat kolorów</label>
                        <select id="audience" name="audience" class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                            @foreach ($siteSettings->audienceOptions() as $value => $label)
                                <option value="{{ $value }}" {{ old('audience', $event->audience ?: 'brand') === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="order" class="mb-1 block text-sm font-bold">Kolejność</label>
                        <input type="number" id="order" name="order" value="{{ old('order', $event->order ?? 0) }}" min="0" aria-describedby="order-hint"
                            class="w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark">
                        <p id="order-hint" class="evf-small mt-1">Przy tym samym terminie mniejsza liczba jest wyżej.</p>
                    </div>
                </div>
            </details>
            @include('admin.content-a11y.panel', ['html' => old('description', $event->description), 'formId' => 'event-form', 'field' => 'description'])
        </aside>
    </form>
@endsection

@push('scripts')
<script>
    // Komunikaty walidacji przy polach: otwiera sekcję z błędem i łączy opis z polem (aria-describedby).
    document.addEventListener('DOMContentLoaded', function () {
        const errors = @json($errors->toArray());
        const keys = Object.keys(errors);
        if (! keys.length) return;
        // Pola pytań rysuje Alpine, więc czekamy na pierwszą klatkę po jego starcie.
        setTimeout(function () {
            const form = document.getElementById('event-form');
            keys.forEach(function (key) {
                const parts = key.split('.');
                const name = parts[0] + parts.slice(1).map((p) => '[' + p + ']').join('');
                const field = form.querySelector('[name="' + name + '"]:not([type="hidden"])') || document.getElementById(key);
                if (! field) return;
                if (! field.id) field.id = key;
                const note = document.createElement('p');
                note.id = 'blad-' + key.replace(/\W/g, '-');
                note.className = 'evf-err';
                note.textContent = errors[key][0];
                field.setAttribute('aria-invalid', 'true');
                field.setAttribute('aria-describedby', ((field.getAttribute('aria-describedby') || '') + ' ' + note.id).trim());
                field.after(note);
                for (let box = field.closest('details'); box; box = box.parentElement.closest('details')) box.open = true;
            });
            form.querySelector('.evf-errors')?.focus();
        }, 50);
    });
    // Link ze spisu sekcji otwiera zwiniętą sekcję.
    document.querySelectorAll('.evf-nav a').forEach(function (link) {
        link.addEventListener('click', function () {
            const box = document.querySelector(link.getAttribute('href'));
            if (box && box.tagName === 'DETAILS') box.open = true;
        });
    });
</script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV/XN/WLs=" crossorigin=""></script>
@endpush
