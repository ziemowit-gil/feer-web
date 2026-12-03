{{--
    Podstrona w szablonie „pietrus”: kremowy pas z nazwą działu, tytułem i zajawką (opis meta), pod nim dwie kolumny —
    menu boczne działu (podstrony strony nadrzędnej najwyższego poziomu; gałąź bieżącej strony rozwinięta) i treść.
    Podstrony nie są kafelkami pod treścią: wszystkie są w menu bocznym (na telefonie nad treścią, zwijane).
    Typy stron z własnym widokiem (np. „O organizacji”, kontakt) renderuje page.partials.typed-content na pełną szerokość.
    Edycja na żywo, wersja ETR, galeria i załączniki działają jak w zwykłym widoku strony.
--}}
@extends('layouts.site')

@section('title', ($page->meta_title ?: $page->title) . ' — ' . $siteSettings->site_name)
@section('meta_description', $page->meta_description ?: meta_excerpt($page->content))

@php
    $ptStandard = $page->usesStandardLayout();
    // Korzeń działu: strona najwyższego poziomu w drzewie (folder systemowy się nie liczy).
    $ptRoot = $page;
    foreach ($page->ancestors() as $ancestor) {
        if (! $ancestor->isSysFolder()) {
            $ptRoot = $ancestor;
            break;
        }
    }
    $ptItems = $ptRoot->is($page) && $page->project_id && ! $page->parent_id
        ? $page->menuSiblings()
        : $ptRoot->menuChildren()->get();
    $ptTrail = $page->ancestors()->pluck('id')->push($page->id)->all();
    $ptHasNav = $ptStandard && $ptItems->isNotEmpty() && ($page->show_side_nav ?? true);
    $ptEyebrow = $ptRoot->is($page) ? $siteSettings->site_name : $ptRoot->navLabel();
    $ptLead = trim((string) $page->meta_description);
    $ptCrumbs = array_filter([
        ...($page->ancestors()->isNotEmpty() ? [] : $page->menuTrail()),
        ...$page->rootlineCrumbs(),
    ]);
@endphp

@section('content')
    @include('templates.pietrus.partials.styles')
    <div class="pt-scope">
        <header class="pt-page-head">
            <div class="pt-wrap">
                <nav aria-label="Jesteś tutaj" class="pt-crumbs">
                    <ol>
                        <li><a href="{{ site_home_url() }}">Strona główna</a></li>
                        @foreach ($ptCrumbs as $crumb)
                            <li>
                                @if (! empty($crumb['url']))
                                    <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                                @else
                                    {{ $crumb['label'] }}
                                @endif
                            </li>
                        @endforeach
                        <li aria-current="page">{{ $page->navLabel() }}</li>
                    </ol>
                </nav>
                <span class="pt-eyebrow">{{ $ptEyebrow }}</span>
                @php $canInlineEdit = $ptStandard && ! $page->showsPlaceholder() && auth('web')->check() && auth('web')->user()->canAccessModule('pages'); @endphp
                <h1 class="pt-page-title">{{ $page->title }}</h1>
                @if ($ptLead !== '')<p class="pt-lead max-w-3xl">{{ $ptLead }}</p>@endif
            </div>
        </header>

        @if ($page->showsPlaceholder())
            <div class="pt-wrap pt-section">@include('partials.unavailable-notice', ['entity' => $page])</div>
        @elseif (! $ptStandard)
            <div class="pt-typed">@include('page.partials.typed-content')</div>
        @else
            @php
                $contentHasShortcode = \App\Support\ShortcodeParser::has($page->content);
                $contentHtml = \App\Support\ShortcodeParser::render($page->content);
            @endphp
            <div class="pt-wrap pt-page-grid {{ $ptHasNav ? 'has-nav' : '' }}">
                @if ($ptHasNav)
                    <aside class="pt-side" x-data="{ open: false }">
                        <nav aria-labelledby="pt-side-title">
                            <button type="button" class="pt-side-toggle" @click="open = !open" :aria-expanded="open" aria-controls="pt-side-list">
                                <span id="pt-side-title">{{ $ptRoot->navLabel() }}</span>
                                <i class="fa-solid fa-chevron-down" :class="open && 'rotate-180'" aria-hidden="true"></i>
                            </button>
                            <p class="pt-side-head" aria-hidden="true">
                                @if ($ptRoot->is($page))
                                    {{ $ptRoot->navLabel() }}
                                @else
                                    <a href="{{ $ptRoot->navUrl() }}" tabindex="-1">{{ $ptRoot->navLabel() }}</a>
                                @endif
                            </p>
                            <ul id="pt-side-list" class="pt-side-list" :class="open && 'is-open'">
                                @unless ($ptRoot->is($page))
                                    <li class="lg:hidden"><a href="{{ $ptRoot->navUrl() }}">{{ $ptRoot->navLabel() }}</a></li>
                                @endunless
                                @foreach ($ptItems as $item)
                                    @php
                                        $isCurrent = $item->is($page);
                                        $inTrail = in_array($item->id, $ptTrail, true);
                                        $kids = $inTrail || $item->isMenuHeading() ? $item->menuChildren()->get() : collect();
                                    @endphp
                                    <li>
                                        @if ($item->isMenuHeading())
                                            <span class="pt-side-group">{{ $item->navLabel() }}</span>
                                        @else
                                            <a href="{{ $item->navUrl() }}" {!! $item->navLinkAttributes() !!} @if ($isCurrent) aria-current="page" @endif
                                               @class(['is-trail' => $inTrail && ! $isCurrent])>
                                                <span>{{ $item->navLabel() }}{!! $item->navNewTabNotice() !!}</span>
                                                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                            </a>
                                        @endif
                                        @if ($kids->isNotEmpty())
                                            <ul class="pt-side-sub">
                                                @foreach ($kids as $kid)
                                                    <li><a href="{{ $kid->navUrl() }}" {!! $kid->navLinkAttributes() !!} @if ($kid->is($page)) aria-current="page" @endif
                                                           @class(['is-trail' => in_array($kid->id, $ptTrail, true) && ! $kid->is($page)])>
                                                        <span>{{ $kid->navLabel() }}{!! $kid->navNewTabNotice() !!}</span></a></li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </nav>

                        @php
                            $ptSupportUrl = (class_exists(\Modules\Donations\Support\SupportPage::class) ? \Modules\Donations\Support\SupportPage::donateUrl() : null)
                                ?? ($siteSettings->isModuleEnabled('support') && \Illuminate\Support\Facades\Route::has('support.show') ? route('support.show') : null);
                        @endphp
                        @if ($ptSupportUrl)
                            <div class="pt-side-cta">
                                <p class="pt-display">Chcesz pomóc?</p>
                                <p>Wesprzyj nasze działania darowizną lub 1,5% podatku{{ $siteSettings->krs_number ? ' (KRS '.$siteSettings->krs_number.')' : '' }}.</p>
                                <a href="{{ $ptSupportUrl }}" class="pt-btn pt-btn-light pt-btn-sm">Wesprzyj nas</a>
                            </div>
                        @endif
                    </aside>
                @endif

                <article class="pt-page-main" x-data="{ etr: false }">
                    <div @if ($canInlineEdit) x-data="inlineContentEditor('page', {{ $page->id }}, '{{ route('admin.inline-edit.update') }}', { engine: '{{ $siteSettings->contentEditorValue() }}', uploadUrl: '{{ route('admin.multimedia.upload-ajax') }}' })" @endif>
                        @if ($canInlineEdit)
                            @include('partials.inline-edit-bar')
                        @endif
                        @include('partials.etr-toggle', ['etr' => $page->etr, 'title' => $page->title])
                        @include('partials.pjm-video', ['url' => $page->pjm_video_url, 'title' => $page->title])

                        <div x-show="!etr">
                            @if ($page->is_archived)
                                @include('partials.archival-notice', ['date' => $page->created_at, 'class' => 'mb-6'])
                            @endif

                            @include('partials.page-content-image')

                            @if ($canInlineEdit && ! $contentHasShortcode)
                                <div id="page-text" class="pt-prose prose max-w-none" data-inline-field="content" data-inline-kind="rich" :class="editMode ? 'outline-dashed outline-2 outline-offset-4 outline-brand rounded' : ''">{!! $contentHtml !!}</div>
                            @else
                                <div id="page-text" class="pt-prose prose max-w-none">{!! $contentHtml !!}</div>
                            @endif

                            @include('partials.page-gallery', ['page' => $page])
                            @include('partials.attachments-list', ['attachments' => $page->attachments])
                        </div>
                    </div>
                </article>
            </div>
        @endif
    </div>
@endsection
