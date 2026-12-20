<div class="field">
    <label for="name">Nazwa organizacji</label>
    <input id="name" name="name" type="text" value="{{ old('name', $tenant->name) }}" required maxlength="150" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
    @error('name')<span class="error-text" id="name-error">{{ $message }}</span>@enderror
</div>

@if ($isNew)
    <div class="field">
        <label for="slug">Adres w SektorCMS</label>
        <div class="prefix-input"><span aria-hidden="true">{{ config('sektorcms.central_domain') }}/</span><input id="slug" name="slug" type="text" value="{{ old('slug') }}" required maxlength="50" autocomplete="off" spellcheck="false" aria-describedby="slug-hint @error('slug') slug-error @enderror" @error('slug') aria-invalid="true" @enderror></div>
        <span id="slug-hint" class="hint">Strona będzie pod {{ config('sektorcms.central_domain') }}/nazwa. Małe litery, cyfry i myślniki. Tego adresu nie da się później zmienić.</span>
        @error('slug')<span class="error-text" id="slug-error">{{ $message }}</span>@enderror
    </div>
@endif

<div class="field">
    <label for="domain">Własna domena (opcjonalnie)</label>
    <input id="domain" name="domain" type="text" value="{{ old('domain', $tenant->domain) }}" maxlength="190" autocomplete="off" spellcheck="false" aria-describedby="domain-hint @error('domain') domain-error @enderror" @error('domain') aria-invalid="true" @enderror>
    <span id="domain-hint" class="hint">Sama domena, np. fundacja.org.pl. Stanie się głównym adresem, gdy zacznie działać przez HTTPS.</span>
    @error('domain')<span class="error-text" id="domain-error">{{ $message }}</span>@enderror
</div>

<div class="field">
    <label for="customer_id">Klient</label>
    <select id="customer_id" name="customer_id">
        <option value="">— bez klienta —</option>
        @foreach ($customers as $customer)
            <option value="{{ $customer->id }}" @selected((string) old('customer_id', $tenant->customer_id ?? request('klient')) === (string) $customer->id)>{{ $customer->name }}{{ $customer->tax_id ? ' (NIP '.$customer->tax_id.')' : '' }}</option>
        @endforeach
    </select>
    @error('customer_id')<span class="error-text">{{ $message }}</span>@enderror
</div>

@if ($isNew)
    <div class="field">
        <label for="new_customer">Albo nowy klient</label>
        <input id="new_customer" name="new_customer" type="text" value="{{ old('new_customer') }}" maxlength="150" aria-describedby="new_customer-hint">
        <span id="new_customer-hint" class="hint">Nazwa do rozliczeń. NIP i adres do faktury uzupełnisz w „Klienci”.</span>
    </div>
@endif

<div class="field">
    <label for="plan_id">Plan</label>
    <select id="plan_id" name="plan_id">
        <option value="">— bez planu (wersja bezpłatna) —</option>
        @foreach ($plans as $plan)
            <option value="{{ $plan->id }}" @selected((string) old('plan_id', $tenant->plan_id) === (string) $plan->id)>{{ $plan->name }} ({{ $plan->priceSummary() }})</option>
        @endforeach
    </select>
    @error('plan_id')<span class="error-text">{{ $message }}</span>@enderror
</div>

<fieldset class="field">
    <legend>Rozliczenie</legend>
    <ul class="checks">
        @foreach (\App\SaaS\Models\Plan::CYCLES as $key => $label)
            <li><label><input type="radio" name="billing_cycle" value="{{ $key }}" @checked(old('billing_cycle', $tenant->billing_cycle ?: 'monthly') === $key)>{{ $label }}</label></li>
        @endforeach
    </ul>
</fieldset>
