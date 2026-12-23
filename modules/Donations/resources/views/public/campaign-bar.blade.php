{{-- Pasek zbiórki (Support\CampaignBar). Nadpisanie w szablonie witryny: templates/<szablon>/donations/campaign-bar.blade.php --}}
@include('donations::public._style')
{!! $theme !!}
<aside class="dn dn-bar dn-bar--{{ $position }}" aria-label="{{ $t('bar.label') }}: {{ $title }}" lang="{{ $locale }}" @if ($position === 'sticky') x-data="{ shut: false }" x-init="try { shut = sessionStorage.getItem('dn-bar-{{ $campaign->id }}') === '1' } catch (e) {}" x-show="!shut" @endif>
    <div class="dn-bar__inner">
        @if ($position === 'bottom' && $campaign->image_url)
            <img class="dn-bar__img" src="{{ $campaign->image_url }}" alt="{{ $campaign->tr('image_alt', $locale) }}" loading="lazy">
        @endif
        <div class="dn-bar__text">
            @if ($position === 'bottom')
                <p class="dn-bar__kicker">{{ $t('form.heading') }}</p>
                <h2 class="dn-bar__title"><a href="{{ $url }}">{{ $title }}</a></h2>
            @else
                <p class="dn-bar__title"><a href="{{ $url }}">{{ $title }}</a></p>
            @endif
            @if ($position !== 'sticky' && $lead)<p class="dn-bar__lead">{{ $lead }}</p>@endif
        </div>
        @if ($goal)
            <div class="dn-bar__progress">
                <progress max="100" value="{{ $percent }}" aria-label="{{ $t('campaign.progress_label') }}">{{ $percent }}%</progress>
                <span>{{ $t('campaign.raised', ['raised' => $raised, 'goal' => $goal]) }}</span>
            </div>
        @elseif ($raisedText)
            <p class="dn-bar__raised">{{ $raisedText }}</p>
        @endif
        <a class="dn-btn {{ $position === 'bottom' ? 'dn-bar__cta' : 'dn-btn--small' }}" href="{{ $url }}">{{ $t('bar.button') }}</a>
        @if ($position === 'sticky')
            <button type="button" class="dn-bar__close" @click="shut = true; try { sessionStorage.setItem('dn-bar-{{ $campaign->id }}', '1') } catch (e) {}" aria-label="{{ $t('bar.close') }}"><span aria-hidden="true">×</span></button>
        @endif
    </div>
</aside>
@once
<style>
    .dn-bar { background: var(--dn-light); color: var(--dn-ink); }
    .dn-bar__inner { max-width: var(--dn-wrap, 72rem); margin: 0 auto; padding: .75rem 1rem; display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1.25rem; }
    .dn-bar:not(.dn-bar--sticky) .dn-bar__inner { padding-block: 1.25rem; }
    .dn-bar__text { flex: 1 1 14rem; min-width: 0; }
    .dn .dn-bar__title { margin: 0; font-weight: 800; line-height: 1.35; }
    .dn-bar:not(.dn-bar--sticky) .dn-bar__title { font-size: 1.2rem; }
    .dn .dn-bar__title a { color: var(--dn-ink); text-decoration: none; }
    .dn .dn-bar__title a:hover { color: var(--dn-brand-hover); text-decoration: underline; }
    .dn .dn-bar__lead { margin: .2rem 0 0; color: var(--dn-muted); font-size: .95rem; line-height: 1.5; }
    .dn .dn-bar__raised { margin: 0; font-weight: 700; font-size: .95rem; }
    .dn-bar__progress { display: flex; align-items: center; gap: .75rem; flex: 2 1 18rem; font-size: .925rem; font-weight: 700; }
    .dn-bar__progress progress { flex: 1; min-width: 6rem; height: .75rem; appearance: none; border: 0; border-radius: 999px; background: var(--dn-card); overflow: hidden; }
    .dn-bar__progress progress::-webkit-progress-bar { background: var(--dn-card); }
    .dn-bar__progress progress::-webkit-progress-value { background: var(--dn-brand); }
    .dn-bar__progress progress::-moz-progress-bar { background: var(--dn-brand); }
    /* Pozycja „na dole strony”: pełna sekcja ze zdjęciem i dużym przyciskiem zamiast wąskiego paska. */
    .template-kreatywni .dn-bar--bottom { --dn-bar-bg: #FCE98B; --dn-muted: #3B4636; }
    .dn-bar--bottom { background: var(--dn-bar-bg, var(--dn-light)); }
    .dn-bar.dn-bar--bottom .dn-bar__inner { padding-block: clamp(2.5rem, 5vw, 4rem); gap: 1.5rem 2.5rem; }
    .dn-bar__img { flex: 0 1 20rem; width: 100%; min-width: 0; aspect-ratio: 16 / 10; object-fit: cover; border-radius: var(--dn-radius); }
    .dn .dn-bar__kicker { margin: 0 0 .35rem; font-weight: 700; font-size: 1rem; color: var(--dn-ink); }
    .dn-bar.dn-bar--bottom .dn-bar__title { font-size: clamp(1.75rem, 1.3rem + 2vw, 2.6rem); line-height: 1.2; overflow-wrap: anywhere; }
    .dn-bar.dn-bar--bottom .dn-bar__lead { margin-top: .6rem; font-size: 1.125rem; }
    .dn-bar.dn-bar--bottom .dn-bar__raised { font-size: 1.125rem; }
    .dn-bar--bottom .dn-bar__progress progress { height: 1rem; }
    .dn-bar__cta { min-height: 3.75rem; padding: .9rem 2.25rem; font-size: 1.25rem; }
    @media (max-width: 47.99rem) { .dn-bar__img { flex-basis: 100%; } .dn-bar__cta { width: 100%; } }
    .dn-bar--sticky { position: fixed; left: 0; right: 0; bottom: 0; z-index: 40; box-shadow: 0 -2px 10px rgba(0,0,0,.12); padding-bottom: env(safe-area-inset-bottom, 0px); }
    .dn-bar__close { margin-left: auto; width: 2.5rem; height: 2.5rem; border: 2px solid var(--dn-line); border-radius: var(--dn-radius); background: var(--dn-card); color: var(--dn-ink); font-size: 1.25rem; line-height: 1; cursor: pointer; }
    .dn-bar__close:focus-visible { outline: 3px solid var(--dn-ink); outline-offset: 2px; }
    @media (forced-colors: active) { .dn-bar { border-top: 2px solid CanvasText; border-bottom: 2px solid CanvasText; } }
</style>
@endonce
