{{-- Ustawienia paska zbiórki w menu przycisku „Edytuj stronę” na stronie głównej. Widzi je tylko osoba z uprawnieniem „ustawienia modułu”. --}}
<div class="dn-bar-admin">
    <h2 class="dn-bar-admin__h">Pasek zbiórki: {{ $settings['bar_enabled'] ? 'włączony' : 'wyłączony' }}</h2>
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
    </form>
    @if (! $current)<p class="dn-bar-admin__hint">Nie ma aktywnej zbiórki, więc pasek się nie pokaże.</p>@endif
    <p><a href="{{ route('admin.donations_module.settings.edit') }}#bar-h">Wszystkie ustawienia modułu</a></p>
</div>
<style>
    .dn-bar-admin { padding: .25rem .4rem; }
    .dn-bar-admin__h { margin: 0 0 .5rem; font-size: 1rem; font-weight: 700; }
    .dn-bar-admin__hint { color: #4B5563; margin: .5rem 0 0; }
    .dn-bar-admin__ok { color: #14532D; font-weight: 700; margin: 0 0 .5rem; }
    .dn-bar-admin__form { display: grid; gap: .35rem; }
    .dn-bar-admin__form label { font-weight: 700; margin-top: .25rem; }
    .dn-bar-admin__form select { width: 100%; padding: .4rem .5rem; border: 2px solid #6B7280; border-radius: .375rem; background: #fff; color: #1D1D1A; }
    .dn-bar-admin__form button { justify-self: start; margin-top: .5rem; padding: .5rem 1.1rem; border: 0; border-radius: .375rem; background: #1D1D1A; color: #fff; font-weight: 700; cursor: pointer; }
    .dn-bar-admin a { color: #1D1D1A; font-weight: 700; text-decoration: underline; }
    .dn-bar-admin__check { display: inline-flex; align-items: center; gap: .4rem; }
</style>
