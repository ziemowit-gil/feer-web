{{-- Panel ustawień paska zbiórki na stronie głównej. Widzi go tylko osoba z uprawnieniem „ustawienia modułu”. --}}
<div class="dn-bar-admin" role="region" aria-label="Ustawienia paska zbiórki">
    <details @if (session('dn_bar_status')) open @endif>
        <summary><span aria-hidden="true">⚙</span> Pasek zbiórki: {{ $settings['bar_enabled'] ? 'włączony' : 'wyłączony' }} <span class="dn-bar-admin__hint">(ustawienia widzi tylko administrator)</span></summary>
        @if (session('dn_bar_status'))<p class="dn-bar-admin__ok" role="status">{{ session('dn_bar_status') }}</p>@endif
        <form method="POST" action="{{ route('admin.donations_module.settings.bar') }}" class="dn-bar-admin__form">
            @csrf @method('PUT')
            <label class="dn-bar-admin__check"><input type="hidden" name="bar_enabled" value="0"><input type="checkbox" name="bar_enabled" value="1" @checked($settings['bar_enabled'])> Pokazuj pasek</label>
            <label for="dn-bar-position">Gdzie</label>
            <select id="dn-bar-position" name="bar_position">@foreach (\Modules\Donations\Support\CampaignBar::POSITIONS as $k => $l)<option value="{{ $k }}" @selected($settings['bar_position'] === $k)>{{ $l }}</option>@endforeach</select>
            <label for="dn-bar-scope">Na których stronach</label>
            <select id="dn-bar-scope" name="bar_scope">@foreach (\Modules\Donations\Support\CampaignBar::SCOPES as $k => $l)<option value="{{ $k }}" @selected($settings['bar_scope'] === $k)>{{ $l }}</option>@endforeach</select>
            <label for="dn-bar-campaign">Która zbiórka</label>
            <select id="dn-bar-campaign" name="bar_campaign_id"><option value="">Jak na stronie /wsparcie (albo najnowsza aktywna)</option>@foreach ($campaigns as $c)<option value="{{ $c->id }}" @selected((string) $settings['bar_campaign_id'] === (string) $c->id)>{{ $c->tr('title', 'pl') }}</option>@endforeach</select>
            <button type="submit">Zapisz</button>
            <a href="{{ route('admin.donations_module.settings.edit') }}#bar-h">Wszystkie ustawienia modułu</a>
        </form>
        @if (! $current)<p class="dn-bar-admin__hint">Nie ma aktywnej zbiórki, więc pasek się nie pokaże.</p>@endif
    </details>
</div>
@once
<style>
    .dn-bar-admin { font: 14px/1.5 system-ui, sans-serif; background: #FFF4E5; color: #1D1D1A; border-top: 2px solid #7A4100; border-bottom: 2px solid #7A4100; }
    .dn-bar-admin details { max-width: 72rem; margin: 0 auto; padding: .5rem 1rem; }
    .dn-bar-admin summary { cursor: pointer; font-weight: 700; }
    .dn-bar-admin summary:focus-visible, .dn-bar-admin button:focus-visible, .dn-bar-admin a:focus-visible, .dn-bar-admin select:focus-visible, .dn-bar-admin input:focus-visible { outline: 3px solid #1D1D1A; outline-offset: 2px; }
    .dn-bar-admin__hint { font-weight: 400; color: #5C4636; }
    .dn-bar-admin__ok { color: #14532D; font-weight: 700; margin: .5rem 0 0; }
    .dn-bar-admin__form { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem .75rem; margin-top: .5rem; }
    .dn-bar-admin__form label { font-weight: 700; }
    .dn-bar-admin__form select { padding: .35rem .5rem; border: 2px solid #8A6A55; border-radius: .375rem; background: #fff; color: #1D1D1A; max-width: 100%; }
    .dn-bar-admin__form button { padding: .4rem 1rem; border: 0; border-radius: .375rem; background: #7A4100; color: #fff; font-weight: 700; cursor: pointer; }
    .dn-bar-admin__form a { color: #7A4100; font-weight: 700; }
    .dn-bar-admin__check { display: inline-flex; align-items: center; gap: .4rem; }
</style>
@endonce
