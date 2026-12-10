@extends('layouts.site')

@section('title', $offer->title . ' — ' . $siteSettings->site_name)
@section('meta_description', $offer->lead)

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [
        ['label' => 'Praca', 'url' => route('praca.index')],
        ['label' => $offer->title, 'url' => null],
    ]])
@endsection

@php $accent = $siteSettings->contrastSafeColor($siteSettings->audienceColor($offer->audience)); @endphp

@section('content')
@php
    $feer = ($siteSettings->site_template ?? 'default') === 'feer';
    $card = $feer ? 'rounded-md bg-gray-50' : 'rounded-xl border border-gray-200 bg-white';
    $inp = $feer ? 'w-full rounded-t-md rounded-b-none border-0 border-b-2 border-gray-500 bg-gray-100 text-base text-ink focus:border-brand focus:bg-white focus:outline-none focus:ring-0' : 'w-full rounded border-gray-300 focus:border-brand focus:ring-brand';
    $btn = $feer ? 'rounded-md' : 'rounded';
@endphp
    <article class="mx-auto max-w-3xl px-4 py-12" style="--accent: {{ $accent }}">
        <header class="mb-8">
            <p class="text-sm font-bold uppercase tracking-wide" style="color: var(--accent)">Oferta pracy</p>
            <h1 class="mt-1 text-3xl font-bold text-ink">{{ $offer->title }}</h1>
        @if ($feer)<span class="mb-5 mt-3 block h-1 w-14 bg-brand" aria-hidden="true"></span>@endif
            <p class="mt-3 text-lg text-gray-700">{{ $offer->lead }}</p>

            <dl class="mt-5 flex flex-wrap gap-2 text-sm">
                <div class="inline-flex items-center gap-2 rounded-full bg-gray-100 px-3 py-1.5">
                    <i class="fa-solid fa-briefcase" aria-hidden="true" style="color: var(--accent)"></i>
                    <dt class="sr-only">Rodzaj umowy</dt>
                    <dd>{{ $offer->jobTypeLabel() }}</dd>
                </div>
                <div class="inline-flex items-center gap-2 rounded-full bg-gray-100 px-3 py-1.5">
                    <i class="fa-solid fa-location-dot" aria-hidden="true" style="color: var(--accent)"></i>
                    <dt class="sr-only">Tryb i miejsce</dt>
                    <dd>{{ $offer->modeLabel() }}@if ($offer->location) · {{ $offer->location }}@endif</dd>
                </div>
                @if ($offer->salary_range)
                    <div class="inline-flex items-center gap-2 rounded-full bg-gray-100 px-3 py-1.5">
                        <i class="fa-solid fa-coins" aria-hidden="true" style="color: var(--accent)"></i>
                        <dt class="sr-only">Wynagrodzenie</dt>
                        <dd>{{ $offer->salary_range }}</dd>
                    </div>
                @endif
                @if ($offer->offer_deadline)
                    <div class="inline-flex items-center gap-2 rounded-full bg-gray-100 px-3 py-1.5">
                        <i class="fa-solid fa-calendar-day" aria-hidden="true" style="color: var(--accent)"></i>
                        <dt class="sr-only">Termin składania ofert</dt>
                        <dd>Składanie ofert do {{ $offer->offer_deadline->locale('pl')->isoFormat('D MMMM YYYY') }}</dd>
                    </div>
                @endif
                @if ($offer->task_period)
                    <div class="inline-flex items-center gap-2 rounded-full bg-gray-100 px-3 py-1.5">
                        <i class="fa-solid fa-clock" aria-hidden="true" style="color: var(--accent)"></i>
                        <dt class="sr-only">Okres realizacji</dt>
                        <dd>Realizacja prawdopodobnie: {{ $offer->task_period }}</dd>
                    </div>
                @endif
                @if ($offer->closes_at)
                    <div class="inline-flex items-center gap-2 rounded-full bg-gray-100 px-3 py-1.5">
                        <i class="fa-solid fa-calendar-xmark" aria-hidden="true" style="color: var(--accent)"></i>
                        <dt class="sr-only">Termin aplikacji</dt>
                        <dd>Aplikuj do {{ $offer->closes_at->locale('pl')->isoFormat('D MMMM YYYY') }}</dd>
                    </div>
                @endif
            </dl>

            @if ($offer->applyHref())
                <a href="{{ $offer->applyHref() }}" @if ($offer->applyIsExternal()) target="_blank" rel="noopener" @endif
                   class="mt-6 inline-flex items-center gap-2 rounded-lg px-6 py-3 font-bold text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2"
                   style="background: var(--accent); outline-color: var(--accent)">
                    {{ $offer->application_cta_label }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            @endif
        </header>

        <div class="space-y-8">
            <section aria-labelledby="duties-heading">
                <h2 id="duties-heading" class="flex items-center gap-2 text-xl font-bold text-ink">
                    <i class="fa-solid fa-list-check" aria-hidden="true" style="color: var(--accent)"></i> Zakres obowiązków
                </h2>
                <ul class="mt-3 space-y-1.5">
                    @foreach ($offer->duties as $duty)
                        <li class="flex gap-2 text-gray-700">
                            <i class="fa-solid fa-check mt-1 shrink-0" aria-hidden="true" style="color: var(--accent)"></i>
                            <span>{{ $duty }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section aria-labelledby="requirements-heading">
                <h2 id="requirements-heading" class="flex items-center gap-2 text-xl font-bold text-ink">
                    <i class="fa-solid fa-user-check" aria-hidden="true" style="color: var(--accent)"></i> Wymagania
                </h2>
                <ul class="mt-3 space-y-1.5">
                    @foreach ($offer->requirements as $req)
                        <li class="flex gap-2 text-gray-700">
                            <i class="fa-solid fa-circle-dot mt-1.5 shrink-0 text-[8px]" aria-hidden="true" style="color: var(--accent)"></i>
                            <span>{{ $req }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            @if (!empty($offer->nice_to_have))
                <section aria-labelledby="nice-heading">
                    <h2 id="nice-heading" class="flex items-center gap-2 text-xl font-bold text-ink">
                        <i class="fa-solid fa-circle-plus" aria-hidden="true" style="color: var(--accent)"></i> Wymagania mile widziane
                    </h2>
                    <ul class="mt-3 space-y-1.5">
                        @foreach ($offer->nice_to_have as $item)
                            <li class="flex gap-2 text-gray-700">
                                <i class="fa-solid fa-circle-dot mt-1.5 shrink-0 text-[8px]" aria-hidden="true" style="color: var(--accent)"></i>
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if (!empty($offer->benefits))
                <section aria-labelledby="benefits-heading">
                    <h2 id="benefits-heading" class="flex items-center gap-2 text-xl font-bold text-ink">
                        <i class="fa-solid fa-seedling" aria-hidden="true" style="color: var(--accent)"></i> Co oferujemy
                    </h2>
                    <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                        @foreach ($offer->benefits as $benefit)
                            <li class="flex gap-2 rounded-lg bg-gray-50 p-3 text-gray-700">
                                <i class="fa-solid fa-check mt-0.5 shrink-0" aria-hidden="true" style="color: var(--accent)"></i>
                                <span>{{ $benefit }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @unless ($offer->isClosed())
            <section aria-labelledby="apply-heading" class="rounded-xl border-2 p-6" style="border-color: color-mix(in srgb, var(--accent) 30%, white)">
                <h2 id="apply-heading" class="flex items-center gap-2 text-xl font-bold text-ink">
                    <i class="fa-solid fa-paper-plane" aria-hidden="true" style="color: var(--accent)"></i> Jak aplikować?
                </h2>
                @if ($offer->apply_note)
                    <p class="mt-3 text-sm text-gray-700">{{ $offer->apply_note }}</p>
                @endif
                @if ($offer->grant_condition)
                    <p class="mt-3 flex items-start gap-2 text-sm text-gray-600">
                        <i class="fa-solid fa-circle-info mt-0.5 shrink-0" aria-hidden="true" style="color: var(--accent)"></i>
                        Oferta ma charakter informacyjny. Związanie ofertą oraz zawarcie umowy warunkowane jest pozyskaniem środków zewnętrznych (dotacji) na realizację zadania.
                    </p>
                @endif
                @if ($offer->contact_name || $offer->contact_email)
                    <p class="mt-3 text-sm text-gray-700">
                        <i class="fa-solid fa-user mr-1" aria-hidden="true" style="color: var(--accent)"></i>
                        Osoba kontaktowa:
                        @if ($offer->contact_name)<strong>{{ $offer->contact_name }}</strong>@endif
                        @if ($offer->contact_email)
                            — <a href="mailto:{{ $offer->contact_email }}" class="font-bold" style="color: var(--accent)">{{ $offer->contact_email }}</a>
                        @endif
                    </p>
                @endif
                @if ($offer->applyHref() && ! $offer->applicationForm())
                    <a href="{{ $offer->applyHref() }}" @if ($offer->applyIsExternal()) target="_blank" rel="noopener" @endif
                       class="mt-4 inline-flex items-center gap-2 rounded-lg px-6 py-3 font-bold text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2"
                       style="background: var(--accent); outline-color: var(--accent)">
                        {{ $offer->application_cta_label }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                    </a>
                @endif

                @if ($applyForm = $offer->applicationForm())
                    {{-- Formularz zgłoszeń z SZO (lustro w CMS) — cel przycisku „Aplikuj”. --}}
                    <div id="aplikuj-formularz" class="mt-6 scroll-mt-6">
                        @include('formularz._embed', ['form' => $applyForm, 'title' => 'Formularz zgłoszeniowy', 'headingTag' => 'h3'])
                    </div>
                @endif
            </section>
            @endunless

            @if ($offer->attachments->isNotEmpty())
                <section aria-labelledby="attachments-heading" class="border-t border-gray-100 pt-6">
                    <h2 id="attachments-heading" class="mb-4 flex items-center gap-2 text-xl font-bold text-ink">
                        <i class="fa-solid fa-paperclip" aria-hidden="true" style="color: var(--accent)"></i> Materiały do pobrania
                    </h2>
                    @include('partials.attachments-list', ['attachments' => $offer->attachments])
                </section>
            @endif
        </div>
    </article>
@endsection
