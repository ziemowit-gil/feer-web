{{-- Pasek zbiórki (Support\CampaignBar). Nadpisanie w szablonie witryny: templates/<szablon>/donations/campaign-bar.blade.php --}}
@include('donations::public._style')
{!! $theme !!}
<aside class="dn dn-bar dn-bar--{{ $position }}" aria-label="{{ $t('bar.label') }}: {{ $title }}" lang="{{ $locale }}" @if ($position === 'sticky') x-data="{ shut: false }" x-init="try { shut = sessionStorage.getItem('dn-bar-{{ $campaign->id }}') === '1' } catch (e) {}" x-show="!shut" @endif>
    <div class="dn-bar__inner">
        <p class="dn-bar__title"><a href="{{ $url }}">{{ $title }}</a></p>
        @if ($goal)
            <div class="dn-bar__progress">
                <progress max="100" value="{{ $percent }}" aria-label="{{ $t('campaign.progress_label') }}">{{ $percent }}%</progress>
                <span>{{ $t('campaign.raised', ['raised' => $raised, 'goal' => $goal]) }}</span>
            </div>
        @endif
        <a class="dn-btn dn-btn--small" href="{{ $url }}">{{ $t('bar.button') }}</a>
        @if ($position === 'sticky')
            <button type="button" class="dn-bar__close" @click="shut = true; try { sessionStorage.setItem('dn-bar-{{ $campaign->id }}', '1') } catch (e) {}" aria-label="{{ $t('bar.close') }}"><span aria-hidden="true">×</span></button>
        @endif
    </div>
</aside>
@once
<style>
    .dn-bar { background: var(--dn-light); color: var(--dn-ink); }
    .dn-bar__inner { max-width: 72rem; margin: 0 auto; padding: .75rem 1rem; display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1.25rem; }
    .dn-bar__title { margin: 0; font-weight: 800; flex: 1 1 14rem; }
    .dn-bar__title a { color: var(--dn-ink); }
    .dn-bar__progress { display: flex; align-items: center; gap: .75rem; flex: 2 1 18rem; font-size: .925rem; font-weight: 700; }
    .dn-bar__progress progress { flex: 1; min-width: 6rem; height: .75rem; appearance: none; border: 0; border-radius: 999px; background: var(--dn-card); overflow: hidden; }
    .dn-bar__progress progress::-webkit-progress-bar { background: var(--dn-card); }
    .dn-bar__progress progress::-webkit-progress-value { background: var(--dn-brand); }
    .dn-bar__progress progress::-moz-progress-bar { background: var(--dn-brand); }
    .dn-bar--sticky { position: fixed; left: 0; right: 0; bottom: 0; z-index: 40; box-shadow: 0 -2px 10px rgba(0,0,0,.12); padding-bottom: env(safe-area-inset-bottom, 0px); }
    .dn-bar__close { margin-left: auto; width: 2.5rem; height: 2.5rem; border: 2px solid var(--dn-line); border-radius: var(--dn-radius); background: var(--dn-card); color: var(--dn-ink); font-size: 1.25rem; line-height: 1; cursor: pointer; }
    .dn-bar__close:focus-visible { outline: 3px solid var(--dn-ink); outline-offset: 2px; }
    @media (forced-colors: active) { .dn-bar { border-top: 2px solid CanvasText; border-bottom: 2px solid CanvasText; } }
</style>
@endonce
