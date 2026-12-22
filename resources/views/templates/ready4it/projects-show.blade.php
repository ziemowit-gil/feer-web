{{--
    Strona projektu w szablonie „ready4it”: duży tytuł obok kwadratowej grafiki, fakty zwykłym tekstem, a niżej wiersze
    „tytuł sekcji po lewej, treść po prawej” bez panelu bocznego i ramek. Na końcu duże przejście do następnego projektu.
    Usługi odpłatne i działalność wydawnicza zostają przy wspólnym widoku (cennik, lista publikacji).
--}}
@extends('layouts.site')

@section('title', ($project->meta_title ?: $project->title) . ' — ' . $siteSettings->site_name)
@section('meta_description', $project->meta_description ?: $project->excerpt)
@if ($project->image_url)
    @section('og_image', $project->image_url)
@endif

@section('content')
@php
    $r4Extras = (bool) $siteSettings->projects_extras_enabled;
    $r4Facts = $r4Extras ? (array) $project->quick_facts : [];
    $r4Cta = $r4Extras ? (array) $project->main_cta : [];
    $r4Term = $project->starts_on
        ? $project->starts_on->locale('pl')->isoFormat('D MMMM YYYY').($project->ends_on ? ' – '.$project->ends_on->locale('pl')->isoFormat('D MMMM YYYY') : '')
        : ($r4Facts['duration'] ?? null);
    $r4Key = array_filter([
        'Dla kogo' => $project->for_whom,
        'Termin' => $r4Term,
        'Miejsce' => $r4Facts['place'] ?? null,
        'Forma' => \App\Models\Project::MODES[$r4Facts['mode'] ?? ''] ?? null,
        'Liczba miejsc' => $r4Facts['seats'] ?? null,
        'Od kiedy' => $project->since,
    ], 'filled');
    $r4Rows = fn ($rows, string $key) => collect($rows)->filter(fn ($r) => filled($r[$key] ?? null));
    $r4Terms = $siteSettings->projects_terms_enabled ? $r4Rows($project->terms, 'text') : collect();
    $r4Metrics = $r4Extras ? $r4Rows($project->metrics, 'value') : collect();
    $r4Quotes = $r4Extras ? $r4Rows($project->testimonials, 'text') : collect();
    $r4Faq = $r4Extras ? $r4Rows($project->faq, 'q') : collect();
    $r4Stages = $siteSettings->projects_stages_enabled ? $r4Rows($project->stages, 'title') : collect();
    $r4ShowTeam = (bool) $siteSettings->projects_team_funding_enabled;
    $r4Team = $r4ShowTeam ? $r4Rows($project->team, 'name') : collect();
    $r4Funding = $r4ShowTeam ? (array) $project->funding : [];
    $r4Sources = $r4Rows($r4Funding['sources'] ?? [], 'name');
    $r4Budget = ! empty($r4Funding['budget_public']) ? ($r4Funding['budget'] ?? null) : null;
    $r4Notice = $r4ShowTeam ? $project->funding_notice : null;
    $r4Partners = $r4ShowTeam ? $project->partners()->orderBy('order')->get() : collect();
    $r4News = $siteSettings->isModuleEnabled('news') ? $project->publishedNews->take(5) : collect();
    $r4Links = $project->publishedChildren->map(fn ($c) => ['url' => route('projects.show', $c), 'label' => $c->title])
        ->concat($project->pageTree(true)->map(fn ($p) => ['url' => $p->navUrl(), 'label' => $p->navLabel()]));
    $r4Content = \App\Support\ShortcodeParser::render((string) $project->content);
    $r4Date = fn ($d) => \Illuminate\Support\Carbon::parse($d)->locale('pl')->isoFormat('D MMM YYYY');
    $r4All = \App\Support\Ready4it::projects(50)->values();
    $r4Pos = $r4All->search(fn ($p) => $p->is($project->parent ?? $project));
    $r4Next = $r4All->count() > 1 ? $r4All[($r4Pos === false ? 0 : $r4Pos + 1) % $r4All->count()] : null;
@endphp
<article class="r4-scope">
    <header class="r4-wrap r4-proj-head">
        <div>
            <h1>{{ $project->title }}</h1>
            @if ($project->excerpt)<p class="r4-proj-lead">{{ $project->excerpt }}</p>@endif
            @if ($project->is_completed)<p class="r4-status is-past">Projekt zakończony</p>@endif
            <div class="r4-btns">
                @if (! empty($r4Cta['label']) && ! empty($r4Cta['url']))
                    <a href="{{ $r4Cta['url'] }}" class="r4-btn">{{ $r4Cta['label'] }}</a>
                @endif
                @if ($siteSettings->isModuleEnabled('events') && ! $project->is_completed)
                    @if ($r4Meet = \App\Support\Ready4it::nextInProject($project))
                        <a href="{{ site_route('events.show', $r4Meet) }}" class="r4-btn {{ empty($r4Cta['url']) ? '' : 'r4-btn-night' }}">Najbliższe: {{ $r4Meet->starts_at->locale('pl')->isoFormat('D MMMM') }}</a>
                    @else
                        <a href="{{ site_route('events.index') }}" class="r4-btn {{ empty($r4Cta['url']) ? '' : 'r4-btn-night' }}">Najbliższe wydarzenia</a>
                    @endif
                @endif
                @foreach ((array) $project->sidebar_buttons as $r4Btn)
                    @if (! empty($r4Btn['url']) && ! empty($r4Btn['label']))
                        <a href="{{ $r4Btn['url'] }}" class="r4-btn r4-btn-night" @if (! empty($r4Btn['new_tab'])) target="_blank" rel="noopener" @endif>{{ $r4Btn['label'] }}@if (! empty($r4Btn['new_tab']))<span class="sr-only"> (otwiera się w nowej karcie)</span>@endif</a>
                    @endif
                @endforeach
            </div>
        </div>
        <div class="r4-strip-art" style="background: {{ \App\Support\Color::isValid($project->accent_color) ? $project->accent_color : '#13214d' }}">
            @if ($project->image_url)
                <img src="{{ $project->image_url }}" alt="{{ $project->image_alt }}" fetchpriority="high">
            @else
                <span class="r4-ring" aria-hidden="true"></span>
            @endif
        </div>
    </header>

    @if ($r4Key)
        <dl class="r4-wrap r4-keys">
            @foreach ($r4Key as $r4Label => $r4Value)<div><dt>{{ $r4Label }}</dt><dd>{{ $r4Value }}</dd></div>@endforeach
        </dl>
    @endif

    <div class="r4-wrap r4-rows">
        @if (trim(strip_tags($r4Content, '<img><iframe>')) !== '')
            <section class="r4-row"><h2>O projekcie</h2><div class="r4-prose">{!! $r4Content !!}</div></section>
        @endif
        @if ($project->why)
            <section class="r4-row"><h2>Dlaczego to robimy</h2><div class="r4-prose whitespace-pre-line">{{ $project->why }}</div></section>
        @endif
        @if ($r4Extras && filled($project->easy_summary))
            <section class="r4-row"><h2>Prosto o projekcie</h2><div class="r4-prose whitespace-pre-line">{{ $project->easy_summary }}</div></section>
        @endif
        @if ($r4Metrics->isNotEmpty())
            <section class="r4-row"><h2>W liczbach</h2>
                <dl class="r4-metrics">@foreach ($r4Metrics as $m)<div><dt>{{ $m['label'] ?? '' }}</dt><dd>{{ $m['value'] }}</dd></div>@endforeach</dl>
            </section>
        @endif
        @if ($r4Terms->isNotEmpty())
            <section class="r4-row"><h2>Kto może wziąć udział</h2>
                <dl class="r4-pairs">@foreach ($r4Terms as $t)<div><dt>{{ $t['label'] ?? '' }}</dt><dd>{{ $t['text'] }}</dd></div>@endforeach</dl>
            </section>
        @endif
        @foreach (collect($project->custom_sections)->filter(fn ($s) => ! empty($s['title']) || ! empty($s['content'])) as $r4Section)
            <section class="r4-row"><h2>{{ $r4Section['title'] ?? '' ?: 'Więcej' }}</h2><div class="r4-prose">{!! $r4Section['content'] ?? '' !!}</div></section>
        @endforeach
        @if ($r4Stages->isNotEmpty())
            <section class="r4-row"><h2>Etapy</h2>
                <ol class="r4-pairs">
                    @foreach ($r4Stages as $s)
                        <li @if (($s['state'] ?? '') === 'current') aria-current="step" @endif>
                            <strong>{{ $s['title'] }}</strong>
                            <span>{{ collect([\App\Models\Project::STAGE_STATES[$s['state'] ?? 'upcoming'] ?? null, collect([$s['from'] ?? null, $s['to'] ?? null])->filter()->map($r4Date)->implode(' – ')])->filter()->implode(', ') }}@if (! empty($s['text']))<br>{{ $s['text'] }}@endif</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
        @if ($project->outcomes)
            <section class="r4-row"><h2>Efekty</h2><div class="r4-prose">{!! $project->outcomes !!}</div></section>
        @endif
        @if ($r4Quotes->isNotEmpty())
            <section class="r4-row"><h2>Głosy uczestników</h2>
                <div class="r4-quotes">@foreach ($r4Quotes as $q)<blockquote><p>„{{ $q['text'] }}”</p>@if (! empty($q['author']))<footer>{{ $q['author'] }}</footer>@endif</blockquote>@endforeach</div>
            </section>
        @endif
        @if ($r4Team->isNotEmpty())
            <section class="r4-row"><h2>Zespół</h2>
                <ul class="r4-pairs">@foreach ($r4Team as $m)<li><strong>{{ $m['name'] }}</strong><span>{{ $m['role'] ?? '' }}@if (! empty($m['text']))<br>{{ $m['text'] }}@endif</span></li>@endforeach</ul>
            </section>
        @endif
        @if ($r4Faq->isNotEmpty())
            <section class="r4-row"><h2>Pytania i odpowiedzi</h2>
                <div class="r4-faq" style="margin-top:0">@foreach ($r4Faq as $f)<details><summary>{{ $f['q'] }}<i class="fa-solid fa-plus" aria-hidden="true"></i></summary><div>{{ $f['a'] ?? '' }}</div></details>@endforeach</div>
            </section>
        @endif
        @if ($r4Links->isNotEmpty())
            <section class="r4-row"><h2>Więcej o projekcie</h2>
                <ul class="r4-linklist">@foreach ($r4Links as $l)<li><a href="{{ $l['url'] }}">{{ $l['label'] }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></li>@endforeach</ul>
            </section>
        @endif
        @if ($project->attachments->isNotEmpty())
            <section class="r4-row"><h2>Do pobrania</h2><div>@include('partials.attachments-list', ['attachments' => $project->attachments])</div></section>
        @endif
        @if ($r4News->isNotEmpty())
            <section class="r4-row"><h2>Aktualności</h2>
                <ul class="r4-linklist">@foreach ($r4News as $n)<li><a href="{{ route('news.show', $n) }}">{{ $n->title }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></li>@endforeach</ul>
            </section>
        @endif
        @if ($r4Sources->isNotEmpty() || $r4Partners->isNotEmpty() || filled($r4Notice) || filled($r4Budget))
            <section class="r4-row"><h2>Finansowanie i partnerzy</h2>
                <div class="r4-prose">
                    @if ($r4Sources->isNotEmpty())
                        <ul>@foreach ($r4Sources as $s)<li>@if (! empty($s['url']))<a href="{{ $s['url'] }}">{{ $s['name'] }}</a>@else{{ $s['name'] }}@endif @if (! empty($s['text'])): {{ $s['text'] }}@endif</li>@endforeach</ul>
                    @endif
                    @if ($r4Partners->isNotEmpty())<p>Partnerzy: {{ $r4Partners->pluck('name')->implode(', ') }}</p>@endif
                    @if (filled($r4Budget))<p>Budżet: {{ $r4Budget }}</p>@endif
                    @if (filled($r4Notice))<p>{{ $r4Notice }}</p>@endif
                </div>
            </section>
        @endif
        @if (! $project->is_completed && $project->showsCoordinator() && $project->contactEmail())
            <section class="r4-row"><h2>Kontakt</h2>
                <div class="r4-person">
                    @if ($r4Photo = $project->coordinatorPhoto())<img src="{{ $r4Photo }}" alt="" loading="lazy">@endif
                    <div>
                        @if ($project->coordinator_name)<strong>{{ $project->coordinator_name }}</strong>@endif
                        <a href="mailto:{{ $project->contactEmail() }}">{{ $project->contactEmail() }}</a>
                        @if ($project->coordinator_phone)<br><a href="tel:{{ preg_replace('/[^0-9+]/', '', $project->coordinator_phone) }}">{{ $project->coordinator_phone }}</a>@endif
                    </div>
                </div>
            </section>
        @endif
    </div>

    @if ($r4Next && ! $r4Next->is($project))
        <a class="r4-nextproj" href="{{ route('projects.show', $r4Next) }}">
            <span class="r4-wrap"><span>Następny projekt</span><strong>{{ $r4Next->title }}</strong><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
        </a>
    @endif
</article>
@endsection
