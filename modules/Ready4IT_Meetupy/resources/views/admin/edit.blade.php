@extends('admin.layout')

@section('title', 'Meetup: ' . $event->title)

@php
    $in = 'w-full rounded border-gray-500 focus:border-brand-dark focus:ring-brand-dark';
    $lb = 'mb-1 block text-sm font-bold';
    $talks = old('talks', $meetup->talks->map->only(['kind', 'title', 'description', 'speaker', 'speaker_role', 'speaker_url', 'starts_at', 'room'])->all());
    $dt = fn ($d) => $d?->format('Y-m-d\TH:i');
@endphp

@section('content')
    @if (session('status'))<p class="mb-4 rounded-md bg-brand-light px-4 py-2 text-sm text-ink" role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())
        <div class="mb-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"><p class="font-bold">Popraw formularz:</p><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    <p class="mb-4 flex flex-wrap gap-4 text-sm font-bold">
        <a class="text-brand-dark underline" href="{{ route('admin.meetupy.index') }}">Wszystkie meetupy</a>
        <a class="text-brand-dark underline" href="{{ route('admin.wydarzenia.edit', $event) }}">Termin, miejsce i opis</a>
        @if ($meetup->exists)<a class="text-brand-dark underline" href="{{ route('admin.meetupy.registrations', $event) }}">Uczestnicy</a>@endif
        <a class="text-brand-dark underline" href="{{ route('events.show', $event) }}">Zobacz na stronie</a>
    </p>

    <form method="POST" action="{{ route('admin.meetupy.update', $event) }}" class="max-w-4xl space-y-6">
        @csrf @method('PUT')

        <fieldset class="rounded-md bg-white p-5"><legend class="float-left mb-4 w-full text-lg font-bold">Spotkanie</legend>
            <div class="clear-both grid gap-4 sm:grid-cols-2">
                <div><label class="{{ $lb }}" for="project_id">Cykl (projekt)</label>
                    <select id="project_id" name="project_id" class="{{ $in }}"><option value="">Bez cyklu</option>@foreach ($projects as $pid => $title)<option value="{{ $pid }}" @selected((int) old('project_id', $meetup->project_id) === $pid)>{{ $title }}</option>@endforeach</select></div>
                <div><label class="{{ $lb }}" for="edition">Numer edycji</label><input id="edition" name="edition" type="number" min="1" value="{{ old('edition', $meetup->edition) }}" class="{{ $in }}"></div>
                <div><label class="{{ $lb }}" for="host_name">Gospodarz lub partner</label><input id="host_name" name="host_name" maxlength="160" value="{{ old('host_name', $meetup->host_name) }}" class="{{ $in }}"></div>
                <div><label class="{{ $lb }}" for="host_url">Strona gospodarza</label><input id="host_url" name="host_url" type="url" placeholder="https://" value="{{ old('host_url', $meetup->host_url) }}" class="{{ $in }}"></div>
                <div><label class="{{ $lb }}" for="level">Poziom</label>
                    <select id="level" name="level" class="{{ $in }}"><option value="">Nie podawaj</option>@foreach (\Modules\Ready4IT_Meetupy\Models\Meetup::LEVELS as $k => $v)<option value="{{ $k }}" @selected(old('level', $meetup->level) === $k)>{{ $v }}</option>@endforeach</select></div>
                <div><label class="{{ $lb }}" for="language">Język</label>
                    <select id="language" name="language" class="{{ $in }}">@foreach (\Modules\Ready4IT_Meetupy\Models\Meetup::LANGUAGES as $k => $v)<option value="{{ $k }}" @selected(old('language', $meetup->language) === $k)>{{ $v }}</option>@endforeach</select></div>
            </div>
        </fieldset>

        <fieldset class="rounded-md bg-white p-5" x-data="{ seq: 0, talks: [], add(t = {}) { this.talks.push({ kind: 'talk', title: '', description: '', speaker: '', speaker_role: '', speaker_url: '', starts_at: '', room: '', ...t, _k: ++this.seq }) }, move(i, d) { const j = i + d; if (j >= 0 && j < this.talks.length) this.talks.splice(j, 0, this.talks.splice(i, 1)[0]) } }"
                  x-init="@js(array_values((array) $talks)).forEach(t => add(t))">
            <legend class="float-left mb-4 w-full text-lg font-bold">Program</legend>
            <div class="clear-both space-y-4">
                <template x-for="(t, i) in talks" :key="t._k">
                    <div class="rounded-md bg-gray-50 p-4" role="group" :aria-label="'Punkt programu ' + (i + 1)">
                        <div class="grid gap-3 sm:grid-cols-4">
                            <div><label class="{{ $lb }}" :for="'t-kind-' + t._k">Rodzaj</label><select class="{{ $in }}" :id="'t-kind-' + t._k" :name="`talks[${i}][kind]`" x-model="t.kind">@foreach (\Modules\Ready4IT_Meetupy\Models\MeetupTalk::KINDS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                            <div class="sm:col-span-3"><label class="{{ $lb }}" :for="'t-title-' + t._k">Tytuł</label><input class="{{ $in }}" maxlength="200" :id="'t-title-' + t._k" :name="`talks[${i}][title]`" x-model="t.title"></div>
                            <div><label class="{{ $lb }}" :for="'t-time-' + t._k">Godzina</label><input type="time" class="{{ $in }}" :id="'t-time-' + t._k" :name="`talks[${i}][starts_at]`" x-model="t.starts_at"></div>
                            <div><label class="{{ $lb }}" :for="'t-room-' + t._k">Sala</label><input class="{{ $in }}" maxlength="100" :id="'t-room-' + t._k" :name="`talks[${i}][room]`" x-model="t.room"></div>
                            <div class="sm:col-span-2"><label class="{{ $lb }}" :for="'t-sp-' + t._k">Prelegent lub prelegentka</label><input class="{{ $in }}" maxlength="200" :id="'t-sp-' + t._k" :name="`talks[${i}][speaker]`" x-model="t.speaker"></div>
                            <div class="sm:col-span-2"><label class="{{ $lb }}" :for="'t-role-' + t._k">Rola i firma</label><input class="{{ $in }}" maxlength="200" :id="'t-role-' + t._k" :name="`talks[${i}][speaker_role]`" x-model="t.speaker_role"></div>
                            <div class="sm:col-span-2"><label class="{{ $lb }}" :for="'t-url-' + t._k">Profil, np. LinkedIn</label><input type="url" placeholder="https://" class="{{ $in }}" :id="'t-url-' + t._k" :name="`talks[${i}][speaker_url]`" x-model="t.speaker_url"></div>
                            <div class="sm:col-span-4"><label class="{{ $lb }}" :for="'t-desc-' + t._k">Opis</label><textarea rows="2" maxlength="3000" class="{{ $in }}" :id="'t-desc-' + t._k" :name="`talks[${i}][description]`" x-model="t.description"></textarea></div>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2 text-sm font-bold">
                            <button type="button" class="rounded px-3 py-2 text-brand-dark hover:bg-white" @click="move(i, -1)" :disabled="i === 0">Wyżej</button>
                            <button type="button" class="rounded px-3 py-2 text-brand-dark hover:bg-white" @click="move(i, 1)" :disabled="i === talks.length - 1">Niżej</button>
                            <button type="button" class="rounded px-3 py-2 text-red-700 hover:bg-white" @click="talks.splice(i, 1)">Usuń punkt</button>
                        </div>
                    </div>
                </template>
                <button type="button" class="rounded bg-gray-100 px-4 py-2 text-sm font-bold text-ink hover:bg-gray-200" @click="add()"><i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj punkt programu</button>
            </div>
        </fieldset>

        <fieldset class="rounded-md bg-white p-5"><legend class="float-left mb-4 w-full text-lg font-bold">Informacje praktyczne</legend>
            <div class="clear-both space-y-4">
                @foreach (['directions' => 'Dojazd i wejście', 'to_bring' => 'Co zabrać', 'minors_info' => 'Zasady dla osób poniżej 18 lat'] as $f => $l)
                    <div><label class="{{ $lb }}" for="{{ $f }}">{{ $l }}</label><textarea id="{{ $f }}" name="{{ $f }}" rows="2" maxlength="2000" class="{{ $in }}">{{ old($f, $meetup->$f) }}</textarea></div>
                @endforeach
                <div class="grid gap-4 sm:grid-cols-3">
                    @foreach (['live_url' => 'Transmisja', 'recording_url' => 'Nagranie (po spotkaniu)', 'materials_url' => 'Prezentacje (po spotkaniu)'] as $f => $l)
                        <div><label class="{{ $lb }}" for="{{ $f }}">{{ $l }}</label><input id="{{ $f }}" name="{{ $f }}" type="url" placeholder="https://" value="{{ old($f, $meetup->$f) }}" class="{{ $in }}"></div>
                    @endforeach
                </div>
            </div>
        </fieldset>

        <fieldset class="rounded-md bg-white p-5"><legend class="float-left mb-4 w-full text-lg font-bold">Zapisy</legend>
            <div class="clear-both space-y-4">
                <label class="flex items-center gap-3"><input type="checkbox" name="signup_enabled" value="1" @checked($errors->any() ? old('signup_enabled') : $meetup->signup_enabled) class="h-5 w-5 rounded border-gray-500 text-brand-dark focus:ring-brand-dark"> <span><strong>Przyjmuj zapisy na stronie.</strong> Zastępuje link do zewnętrznego formularza w wydarzeniu.</span></label>
                <label class="flex items-center gap-3"><input type="checkbox" name="waitlist" value="1" @checked($errors->any() ? old('waitlist') : $meetup->waitlist) class="h-5 w-5 rounded border-gray-500 text-brand-dark focus:ring-brand-dark"> <span>Po wyczerpaniu miejsc prowadź listę rezerwową.</span></label>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div><label class="{{ $lb }}" for="seats">Liczba miejsc</label><input id="seats" name="seats" type="number" min="1" value="{{ old('seats', $meetup->seats) }}" class="{{ $in }}" aria-describedby="seats-hint"><p id="seats-hint" class="mt-1 text-xs text-muted">Puste: bez limitu.</p></div>
                    <div><label class="{{ $lb }}" for="opens_at">Początek zapisów</label><input id="opens_at" name="opens_at" type="datetime-local" value="{{ old('opens_at', $dt($meetup->opens_at)) }}" class="{{ $in }}" aria-describedby="opens-hint"><p id="opens-hint" class="mt-1 text-xs text-muted">Puste: od razu.</p></div>
                    <div><label class="{{ $lb }}" for="closes_at">Koniec zapisów</label><input id="closes_at" name="closes_at" type="datetime-local" value="{{ old('closes_at', $dt($meetup->closes_at)) }}" class="{{ $in }}" aria-describedby="closes-hint"><p id="closes-hint" class="mt-1 text-xs text-muted">Puste: do rozpoczęcia spotkania.</p></div>
                </div>
            </div>
        </fieldset>

        <button type="submit" class="rounded bg-brand-dark px-6 py-3 font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">Zapisz</button>
    </form>
@endsection
