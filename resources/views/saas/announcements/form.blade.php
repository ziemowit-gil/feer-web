@extends('saas.layout')
@section('title', $announcement->exists ? 'Edycja komunikatu' : 'Nowy komunikat')
@section('content')
    <div class="page-head"><h1>{{ $announcement->exists ? 'Edycja komunikatu' : 'Nowy komunikat' }}</h1></div>

    <form method="post" action="{{ $announcement->exists ? route('saas.announcements.update', $announcement) : route('saas.announcements.store') }}" class="card">
        @csrf
        @if ($announcement->exists) @method('PUT') @endif

        <div class="field">
            <label for="title">Tytuł</label>
            <input id="title" name="title" type="text" value="{{ old('title', $announcement->title) }}" required maxlength="150" @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
            @error('title')<span class="error-text" id="title-error">{{ $message }}</span>@enderror
        </div>
        <div class="field">
            <label for="body">Treść</label>
            <textarea id="body" name="body" rows="4" required maxlength="3000" @error('body') aria-invalid="true" aria-describedby="body-error" @enderror>{{ old('body', $announcement->body) }}</textarea>
            @error('body')<span class="error-text" id="body-error">{{ $message }}</span>@enderror
        </div>

        <fieldset class="field">
            <legend>Rodzaj</legend>
            <ul class="checks">
                @foreach (\App\SaaS\Models\Announcement::LEVELS as $key => $label)
                    <li><label><input type="radio" name="level" value="{{ $key }}" @checked(old('level', $announcement->level) === $key)>{{ $label }}</label></li>
                @endforeach
            </ul>
        </fieldset>

        @php($audience = old('audience', $announcement->audience))
        <fieldset class="field">
            <legend>Dla kogo</legend>
            <ul class="checks">
                @foreach (\App\SaaS\Models\Announcement::AUDIENCES as $key => $label)
                    <li><label><input type="radio" name="audience" value="{{ $key }}" data-audience @checked($audience === $key)>{{ $label }}</label></li>
                @endforeach
            </ul>
        </fieldset>

        @php($planIds = array_map('intval', (array) old('plan_ids', $announcement->audience === 'plans' ? $announcement->audience_ids : [])))
        <fieldset class="field" data-audience-for="plans">
            <legend>Plany</legend>
            <ul class="checks">
                @foreach ($plans as $plan)
                    <li><label><input type="checkbox" name="plan_ids[]" value="{{ $plan->id }}" @checked(in_array($plan->id, $planIds, true))>{{ $plan->name }}</label></li>
                @endforeach
            </ul>
            @error('plan_ids')<span class="error-text">{{ $message }}</span>@enderror
        </fieldset>

        @php($tenantIds = array_map('intval', (array) old('tenant_ids', $announcement->audience === 'tenants' ? $announcement->audience_ids : [])))
        <fieldset class="field" data-audience-for="tenants">
            <legend>Instalacje</legend>
            <ul class="checks">
                @foreach ($tenants as $tenant)
                    <li><label><input type="checkbox" name="tenant_ids[]" value="{{ $tenant->id }}" @checked(in_array($tenant->id, $tenantIds, true))>{{ $tenant->name }} ({{ $tenant->slug }})</label></li>
                @endforeach
            </ul>
            @error('tenant_ids')<span class="error-text">{{ $message }}</span>@enderror
        </fieldset>

        <div class="inline-fields">
            <div class="field">
                <label for="starts_at">Pokazuj od</label>
                <input id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $announcement->starts_at?->format('Y-m-d\TH:i')) }}">
            </div>
            <div class="field">
                <label for="ends_at">Pokazuj do</label>
                <input id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $announcement->ends_at?->format('Y-m-d\TH:i')) }}">
                @error('ends_at')<span class="error-text">{{ $message }}</span>@enderror
            </div>
        </div>
        <ul class="checks">
            <li><label><input type="checkbox" name="is_active" value="1" @checked(session()->hasOldInput() ? old('is_active') : $announcement->is_active)>Komunikat włączony</label></li>
        </ul>

        <div class="actions">
            <button class="btn" type="submit">Zapisz</button>
            <a class="btn secondary" href="{{ route('saas.announcements.index') }}">Anuluj</a>
        </div>
    </form>

    @if ($announcement->exists)
        <form method="post" action="{{ route('saas.announcements.destroy', $announcement) }}" data-confirm="Usunąć komunikat?">
            @csrf
            @method('DELETE')
            <button class="link-btn danger" type="submit">Usuń komunikat</button>
        </form>
    @endif
@endsection

@push('scripts')
<script>
(function () {
    var radios = document.querySelectorAll('[data-audience]');
    function sync() {
        var value = (document.querySelector('[data-audience]:checked') || {}).value;
        document.querySelectorAll('[data-audience-for]').forEach(function (box) { box.hidden = box.dataset.audienceFor !== value; });
    }
    radios.forEach(function (radio) { radio.addEventListener('change', sync); });
    sync();
})();
</script>
@endpush
