@extends('admin.layout')

@section('title', 'Szkolenia i wydarzenia')

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">Szkolenia i wydarzenia (strona <a href="{{ route('events.index') }}" target="_blank" rel="noopener" class="text-brand-dark underline">/wydarzenia</a>).</p>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.wydarzenia.statystyki') }}"
                class="rounded-md px-3 py-2 text-sm font-bold text-muted bg-white hover:bg-brand-light">
                <i class="fa-solid fa-chart-bar" aria-hidden="true"></i> Statystyki
            </a>
            @if ($showArchived || $archivedCount > 0)
                <a href="{{ route('admin.wydarzenia.index', ['archived' => $showArchived ? null : 1]) }}"
                    class="rounded border px-3 py-2 text-sm font-bold {{ $showArchived ? 'border-brand-dark bg-brand-light text-brand-dark' : 'border-gray-300 text-muted hover:bg-gray-100' }}">
                    <i class="fa-solid fa-box-archive" aria-hidden="true"></i>
                    {{ $showArchived ? 'Pokaż aktywne' : 'Archiwum ('.$archivedCount.')' }}
                </a>
            @endif
            <a href="{{ route('admin.wydarzenia.create') }}" class="rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">
                <i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj wydarzenie
            </a>
        </div>
    </div>

    @if ($showArchived)
        <p class="mb-4 rounded-md bg-amber-50 px-4 py-2 text-sm text-amber-800">
            <i class="fa-solid fa-box-archive" aria-hidden="true"></i> Widok archiwum — zakończone wydarzenia schowane z domyślnej listy.
        </p>
    @endif

    {{-- Formularz zbiorczy stoi osobno, a pola wyboru wskazują go przez form="bulk-form": akcje w wierszach mają własne
         formularze, a zagnieżdżonych formularzy przeglądarki nie obsługują. --}}
    <form id="bulk-form" method="POST" action="{{ route('admin.wydarzenia.bulk') }}" class="evl-bulk" hidden>
        @csrf
        <strong id="bulk-count" aria-live="polite"></strong>
        <label for="bulk-action" class="sr-only">Co zrobić z zaznaczonymi</label>
        <select id="bulk-action" name="action" class="rounded border-gray-500 text-sm focus:border-brand-dark focus:ring-brand-dark">
            @if ($showArchived)
                <option value="restore">Przywróć z archiwum</option>
            @else
                <option value="archive">Zarchiwizuj</option>
            @endif
            <option value="delete">Usuń</option>
        </select>
        <button type="submit" onclick="return confirm('Wykonać tę operację na zaznaczonych pozycjach?')" class="evl-btn is-main">Wykonaj</button>
    </form>

    @php
        [$evPast, $evNext] = $events->partition(fn ($e) => $e->isPast());
        $evGroups = $showArchived
            ? ['Archiwum' => $events]
            : ['Nadchodzące' => $evNext->sortBy('starts_at'), 'Zakończone' => $evPast];
        $evMeetups = \App\Support\Ready4it::meetupsActive();
    @endphp

    @if ($events->isEmpty())
        <div class="overflow-hidden rounded-md bg-white"><table class="w-full"><tbody>
            @include('admin.partials.empty-state', ['icon' => 'fa-calendar-days', 'title' => $showArchived ? 'Archiwum jest puste' : 'Nie ma jeszcze wydarzeń', 'text' => 'Szkolenia i wydarzenia pokażą się w kalendarzu na stronie, z zapisami.', 'route' => 'admin.wydarzenia.create', 'action' => 'Dodaj wydarzenie', 'colspan' => 1])
        </tbody></table></div>
    @endif

    @foreach ($evGroups as $evLabel => $evItems)
        @continue($evItems->isEmpty())
        <section class="evl-group" aria-labelledby="evl-{{ $loop->index }}">
            <div class="evl-head">
                <h2 id="evl-{{ $loop->index }}">{{ $evLabel }} <span>{{ $evItems->count() }}</span></h2>
                <label><input type="checkbox" class="evl-all rounded border-gray-500 text-brand-dark focus:ring-brand-dark"> Zaznacz wszystkie<span class="sr-only">: {{ $evLabel }}</span></label>
            </div>
            <ul role="list">
                @foreach ($evItems as $event)
                    @php
                        $evStart = $event->starts_at->locale('pl');
                        $evMeetup = $evMeetups ? $event->meetup?->setRelation('event', $event) : null;
                    @endphp
                    <li class="evl-row">
                        <input type="checkbox" name="ids[]" value="{{ $event->id }}" form="bulk-form" class="row-check rounded border-gray-500 text-brand-dark focus:ring-brand-dark" aria-label="Zaznacz: {{ $event->title }}">
                        <time class="evl-date" datetime="{{ $event->starts_at->toIso8601String() }}"><b>{{ $evStart->isoFormat('D') }}</b><span>{{ $evStart->isoFormat('MMM YYYY') }}</span></time>
                        <div class="evl-main">
                            <h3><a href="{{ route('admin.wydarzenia.edit', $event) }}">{{ $event->title }}</a></h3>
                            <p>{{ collect([
                                $evStart->isoFormat('dddd, HH:mm').($event->ends_at?->isSameDay($event->starts_at) ? '–'.$event->ends_at->format('H:i') : ''),
                                $event->typeLabel(),
                                $event->location ?: $event->modeLabel(),
                                $event->isSeries() ? 'seria, terminy: '.($event->instances_count + 1) : ($event->isInstance() ? 'termin z serii' : null),
                            ])->filter()->implode(' · ') }}</p>
                        </div>
                        <div class="evl-state">
                            @if (! $event->is_published)
                                <span class="evl-dot is-draft">Szkic</span>
                            @elseif ($event->isPast())
                                <span class="evl-dot is-past">Zakończone</span>
                            @else
                                <span class="evl-dot">Opublikowane</span>
                            @endif
                            @if ($evMeetup?->signup_enabled)
                                <a href="{{ route('admin.meetupy.registrations', $event) }}">Uczestnicy: {{ $evMeetup->confirmed_count }}{{ $evMeetup->seats ? ' z '.$evMeetup->seats : '' }}<span class="sr-only">, {{ $event->title }}</span></a>
                            @endif
                        </div>
                        <div class="evl-actions">
                            @if ($evMeetups)
                                <a href="{{ route('admin.meetupy.edit', $event) }}" class="evl-btn">Meetup<span class="sr-only">: {{ $event->title }}</span></a>
                            @endif
                            <a href="{{ route('admin.wydarzenia.edit', $event) }}" class="evl-btn is-main">Edytuj<span class="sr-only">: {{ $event->title }}</span></a>
                            <details class="evl-more">
                                <summary class="evl-btn" aria-label="Więcej akcji: {{ $event->title }}"><i class="fa-solid fa-ellipsis" aria-hidden="true"></i></summary>
                                <div>
                                    @if ($event->is_published)
                                        <a href="{{ route('events.show', $event) }}"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Zobacz na stronie</a>
                                    @endif
                                    @if ($siteSettings->isModuleEnabled('news'))
                                        <form method="POST" action="{{ route('admin.wydarzenia.na-aktualnosc', $event) }}" onsubmit="return confirm('Utworzyć aktualność na podstawie tego wydarzenia? Powstanie szkic do przejrzenia.');">
                                            @csrf<button type="submit"><i class="fa-solid fa-newspaper" aria-hidden="true"></i> Utwórz aktualność</button>
                                        </form>
                                    @endif
                                    @if ($siteSettings->isModuleEnabled('landing'))
                                        <form method="POST" action="{{ route('admin.wydarzenia.na-landing', $event) }}" onsubmit="return confirm('Utworzyć landing page na podstawie tego wydarzenia? Powstanie szkic do przejrzenia.');">
                                            @csrf<button type="submit"><i class="fa-solid fa-bullhorn" aria-hidden="true"></i> Utwórz landing page</button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.wydarzenia.klonuj', $event) }}">
                                        @csrf<button type="submit"><i class="fa-solid fa-clone" aria-hidden="true"></i> Klonuj</button>
                                    </form>
                                    @include('admin.partials.copy-to-site', ['action' => route('admin.wydarzenia.copy-to-site', $event), 'siteId' => $event->site_id, 'label' => $event->title, 'note' => 'Kopia będzie szkicem z tym samym terminem.', 'variant' => 'button', 'buttonClass' => ''])
                                    <form method="POST" action="{{ route($event->archived_at ? 'admin.wydarzenia.restore' : 'admin.wydarzenia.archive', $event) }}">
                                        @csrf @method('PUT')
                                        <button type="submit"><i class="fa-solid {{ $event->archived_at ? 'fa-box-open' : 'fa-box-archive' }}" aria-hidden="true"></i> {{ $event->archived_at ? 'Przywróć' : 'Archiwizuj' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.wydarzenia.destroy', $event) }}" onsubmit="return confirm('Usunąć to wydarzenie? Tej operacji nie można cofnąć.');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="is-danger"><i class="fa-solid fa-trash" aria-hidden="true"></i> Usuń</button>
                                    </form>
                                </div>
                            </details>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach

    <style>
        .evl-bulk { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; margin-bottom: 1rem; padding: .75rem 1rem; border-radius: .375rem; background: #fff; }
        .evl-bulk[hidden] { display: none; }
        .evl-group + .evl-group { margin-top: 2rem; }
        .evl-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem 1.5rem; margin-bottom: .6rem; }
        .evl-head h2 { font-size: 1.25rem; font-weight: 700; }
        .evl-head h2 span { margin-left: .25rem; font-weight: 400; color: #4b5563; }
        .evl-head label { display: inline-flex; align-items: center; gap: .5rem; min-height: 2.5rem; font-size: .9rem; cursor: pointer; }
        .evl-group > ul { display: grid; gap: .4rem; }
        .evl-row { display: grid; grid-template-columns: auto 4.5rem minmax(0, 1fr) 11rem auto; align-items: center; gap: .5rem 1.25rem; padding: .85rem 1.1rem; border-radius: .375rem; background: #fff; }
        .evl-date { text-align: center; line-height: 1.2; }
        .evl-date b { display: block; font-size: 1.75rem; line-height: 1; font-weight: 700; }
        .evl-date span { font-size: .85rem; color: #4b5563; white-space: nowrap; }
        .evl-main h3 { font-size: 1.05rem; line-height: 1.35; font-weight: 700; }
        .evl-main h3 a:hover { text-decoration: underline; text-underline-offset: 3px; }
        .evl-main p { margin-top: .15rem; font-size: .9rem; color: #4b5563; }
        .evl-state { display: grid; gap: .2rem; font-size: .9rem; }
        .evl-state a { text-decoration: underline; text-underline-offset: 3px; }
        .evl-dot { display: inline-flex; align-items: center; gap: .5rem; font-weight: 600; }
        .evl-dot::before { content: ""; width: .6rem; height: .6rem; border-radius: 50%; background: #15803d; }
        .evl-dot.is-past::before { background: #6b7280; }
        .evl-dot.is-draft::before { background: #fff; box-shadow: inset 0 0 0 2px #6b7280; }
        .evl-actions { display: flex; align-items: center; gap: .4rem; }
        .evl-btn { display: inline-flex; align-items: center; justify-content: center; min-width: 2.75rem; min-height: 2.75rem; padding: .35rem .95rem; border-radius: .375rem; background: #f3f4f6; color: #1a1a1a; font-size: .9rem; font-weight: 700; white-space: nowrap; cursor: pointer; }
        .evl-btn:hover { background: #e5e7eb; }
        .evl-btn.is-main { background: var(--color-brand-dark); color: #fff; }
        .evl-btn.is-main:hover { background: #1a1a1a; }
        :is(.evl-row, .evl-bulk) :is(a, button, summary):focus-visible { outline: 3px solid var(--color-brand-dark); outline-offset: 2px; }
        .evl-more { position: relative; }
        .evl-more > summary { list-style: none; }
        .evl-more > summary::-webkit-details-marker { display: none; }
        .evl-more > div { position: absolute; right: 0; top: calc(100% + .3rem); z-index: 20; width: 15rem; padding: .4rem; border-radius: .5rem; background: #fff; box-shadow: 0 .75rem 2rem rgba(0, 0, 0, .22); }
        .evl-more > div :is(a, button) { display: flex; align-items: center; gap: .7rem; width: 100%; min-height: 2.6rem; padding: .35rem .75rem; border-radius: .3rem; font-size: .92rem; font-weight: 600; text-align: left; color: #1a1a1a; cursor: pointer; }
        .evl-more > div :is(a, button):hover { background: #f3f4f6; }
        .evl-more > div .is-danger { color: #b91c1c; }
        .evl-more i { width: 1.1rem; text-align: center; }
        @media (max-width: 900px) {
            .evl-row { grid-template-columns: auto 4rem minmax(0, 1fr); }
            .evl-state, .evl-actions { grid-column: 3; }
            .evl-more > div { right: auto; left: 0; }
        }
    </style>
    <script>
        (function () {
            const form = document.getElementById('bulk-form');
            const count = document.getElementById('bulk-count');
            const boxes = (root) => Array.from(root.querySelectorAll('.row-check'));
            function update() {
                const n = boxes(document).filter((b) => b.checked).length;
                form.hidden = n === 0;
                count.textContent = 'Zaznaczono: ' + n;
                document.querySelectorAll('.evl-group').forEach((g) => {
                    const all = boxes(g), on = all.filter((b) => b.checked).length, box = g.querySelector('.evl-all');
                    box.checked = on === all.length;
                    box.indeterminate = on > 0 && on < all.length;
                });
            }
            document.querySelectorAll('.evl-group').forEach((g) => {
                g.querySelector('.evl-all').addEventListener('change', (e) => { boxes(g).forEach((b) => { b.checked = e.target.checked; }); update(); });
            });
            boxes(document).forEach((b) => b.addEventListener('change', update));
            // Menu „Więcej”: jedno otwarte naraz, zamyka je klik obok i Escape (fokus wraca na przycisk).
            const menus = Array.from(document.querySelectorAll('.evl-more'));
            document.addEventListener('click', (e) => menus.forEach((m) => { if (!m.contains(e.target)) m.open = false; }));
            document.addEventListener('keydown', (e) => {
                if (e.key !== 'Escape') return;
                menus.filter((m) => m.open).forEach((m) => { m.open = false; m.querySelector('summary').focus(); });
            });
            update();
        })();
    </script>
@endsection
