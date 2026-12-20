@extends('saas.layout')
@section('title', $tenant->name)
@section('content')
    <div class="page-head">
        <h1>{{ $tenant->name }}</h1>
        <div class="actions">
            @if ($tenant->isAccessible())
                <form method="post" action="{{ route('saas.tenants.login', $tenant) }}">
                    @csrf
                    <button class="btn" type="submit">Zaloguj do panelu instalacji</button>
                </form>
                <a class="btn secondary" href="{{ $tenant->url() }}" target="_blank" rel="noopener">Otwórz stronę<span class="sr-only"> (nowa karta)</span></a>
            @endif
            <a class="btn secondary" href="{{ route('saas.tenants.edit', $tenant) }}">Edytuj</a>
        </div>
    </div>

    @if (session('reset_url'))
        <div class="key-box" role="status">
            <p><strong>Link do ustawienia hasła administratora</strong> (ważny {{ config('auth.passwords.users.expire', 60) }} min). Przekaż go osobie z organizacji:</p>
            <code class="wrap">{{ session('reset_url') }}</code>
        </div>
    @endif

    <ul class="summary" aria-label="Najważniejsze">
        <li><span class="summary-label">Stan</span><span class="dot {{ $tenant->dotClass() }}">{{ $tenant->statusLabel() }}</span></li>
        <li><span class="summary-label">Plan</span><span>{{ $tenant->plan?->name ?? 'bez planu' }}</span></li>
        <li><span class="summary-label">{{ $tenant->status === 'trial' ? 'Okres próbny do' : 'Opłacona do' }}</span><span>{{ $tenant->coveredUntil()?->format('d.m.Y') ?? '—' }}</span></li>
        <li><span class="summary-label">Adres</span><span>{{ $tenant->displayAddress() }}</span></li>
    </ul>

    @php($issues = $tenant->issues())
    @if ($issues)
        <h2>Wymaga uwagi</h2>
        <ul class="issues">
            @foreach ($issues as $issue)<li class="lvl-{{ $issue['level'] }}">{{ $issue['text'] }}</li>@endforeach
        </ul>
    @endif

    @if (session('output'))
        <h2>Wynik migracji</h2>
        <pre class="output">{{ session('output') }}</pre>
    @endif

    <div class="two-col">
        <section class="card" aria-labelledby="dane-h">
            <h2 id="dane-h">Dane instalacji</h2>
            <dl class="details">
                <dt>Adres w SektorCMS</dt><dd>{{ $tenant->pathUrl() }}</dd>
                <dt>Panel instalacji</dt><dd>{{ $tenant->adminUrl() }}</dd>
                <dt>Klient</dt><dd>@if ($tenant->customer)<a href="{{ route('saas.customers.show', $tenant->customer) }}">{{ $tenant->customer->name }}</a>@else — @endif</dd>
                <dt>Plan</dt>
                <dd>
                    {{ $tenant->plan ? $tenant->plan->name.' ('.$tenant->plan->editionLabel().')' : 'bez planu (wersja bezpłatna)' }}
                    @if ($tenant->plan?->isPaid())<br>{{ \App\SaaS\Money::format($tenant->plan->price($tenant->billing_cycle)) }} netto {{ $tenant->billing_cycle === 'yearly' ? 'za rok' : 'za miesiąc' }}@endif
                </dd>
                <dt>Okres próbny do</dt><dd>{{ $tenant->trial_ends_at?->format('d.m.Y') ?? '—' }}</dd>
                <dt>Opłacona do</dt><dd>{{ $tenant->paid_until?->format('d.m.Y') ?? '—' }}</dd>
                @if ($tenant->suspended_at)
                    <dt>Wstrzymana</dt><dd>{{ $tenant->suspended_at->format('d.m.Y H:i') }}{{ $tenant->suspended_reason ? ': '.$tenant->suspended_reason : '' }}</dd>
                @endif
                <dt>Baza danych</dt><dd>{{ $tenant->databaseSummary() }}</dd>
                <dt>Założona</dt><dd>{{ $tenant->created_at?->format('d.m.Y') ?? '—' }}</dd>
                @if ($tenant->notes)<dt>Notatki</dt><dd>{!! nl2br(e($tenant->notes)) !!}</dd>@endif
            </dl>
        </section>

        <section class="card" aria-labelledby="stan-h">
            <h2 id="stan-h">Zużycie i stan</h2>
            @php($usage = (array) $tenant->usage)
            @php($health = (array) $tenant->health)
            @php($plan = $tenant->plan)
            @if ($tenant->inspected_at === null)
                <p class="muted">Instalacja nie była jeszcze sprawdzana.</p>
            @else
                <dl class="details">
                    <dt>Pliki</dt>
                    <dd>
                        {{ \App\SaaS\Money::bytes((int) ($usage['storage_bytes'] ?? 0)) }}@if ($plan?->limit_storage_mb) z {{ \App\SaaS\Money::bytes($plan->limit_storage_mb * 1048576) }}@endif
                        @if ($plan?->limit_storage_mb)
                            @php($percent = min(100, (int) round((int) ($usage['storage_bytes'] ?? 0) / ($plan->limit_storage_mb * 1048576) * 100)))
                            <div class="meter {{ $percent >= 100 ? 'over' : '' }}" aria-hidden="true"><span style="width: {{ $percent }}%"></span></div>
                        @endif
                    </dd>
                    <dt>Konta</dt><dd>{{ $usage['users'] ?? '—' }}@if ($plan?->limit_users) z {{ $plan->limit_users }}@endif</dd>
                    <dt>Witryny</dt><dd>{{ $usage['sites'] ?? '—' }}@if ($plan?->limit_sites) z {{ $plan->limit_sites }}@endif</dd>
                    <dt>Strony</dt><dd>{{ $usage['pages'] ?? '—' }}</dd>
                    <dt>Aktualności</dt><dd>{{ $usage['news'] ?? '—' }}</dd>
                    <dt>Baza</dt><dd><span class="dot {{ ! empty($health['database']) ? 'dot-ok' : 'dot-danger' }}">{{ ! empty($health['database']) ? 'Połączenie działa' : 'Brak połączenia' }}</span></dd>
                    <dt>Migracje</dt>
                    <dd>
                        @if (($health['pending_migrations'] ?? null) === null) —
                        @elseif ($health['pending_migrations'] > 0)<span class="dot dot-warn">Niewykonane: {{ $health['pending_migrations'] }}</span>
                        @else<span class="dot dot-ok">Aktualne</span>
                        @endif
                    </dd>
                    <dt>Sprawdzono</dt><dd>{{ $tenant->inspected_at->format('d.m.Y H:i') }}</dd>
                </dl>
            @endif
            <div class="actions">
                <form method="post" action="{{ route('saas.tenants.inspect', $tenant) }}">
                    @csrf
                    <button class="btn secondary" type="submit">Sprawdź teraz</button>
                </form>
                <form method="post" action="{{ route('saas.tenants.migrate', $tenant) }}" data-confirm="Uruchomić migracje w bazie {{ $tenant->database }}?">
                    @csrf
                    <button class="btn secondary" type="submit">Uruchom migracje</button>
                </form>
            </div>
        </section>
    </div>

    <section class="card" aria-labelledby="domena-h">
        <h2 id="domena-h">Własna domena</h2>
        @if (! $tenant->domain)
            <p>Instalacja działa pod adresem {{ $tenant->pathUrl() }}. Domenę dodasz w <a href="{{ route('saas.tenants.edit', $tenant) }}">edycji instalacji</a>.</p>
        @else
            @php([$domainLabel, $domainDot] = $tenant->domainState())
            <ul class="summary" aria-label="Stan domeny">
                <li><span class="summary-label">Domena</span><span>{{ $tenant->domain }}</span></li>
                <li><span class="summary-label">Stan</span><span class="dot {{ $domainDot }}">{{ $domainLabel }}</span></li>
                <li><span class="summary-label">Sprawdzono</span><span>{{ $tenant->domain_checked_at?->format('d.m.Y H:i') ?? 'jeszcze nie' }}</span></li>
            </ul>
            @unless ($tenant->hasVerifiedDomain())
                <ol>
                    <li>W DNS domeny ustaw rekord A (i AAAA) na adres serwera SektorCMS{{ $centralAddresses ? ': '.implode(', ', $centralAddresses) : '' }}. Dla subdomeny, np. www, wystarczy CNAME na {{ config('sektorcms.central_domain') }}.</li>
                    <li>Dodaj domenę na serwerze i włącz dla niej certyfikat HTTPS (np. Let's Encrypt).</li>
                    <li>Kliknij „Sprawdź domenę”. Gdy strona odpowie przez HTTPS, domena zostanie głównym adresem, a {{ $tenant->pathUrl() }} zacznie na nią przekierowywać.</li>
                </ol>
                @if (! empty($tenant->domain_check['error']))
                    <p class="hint">Ostatni błąd: {{ $tenant->domain_check['error'] }}</p>
                @endif
            @endunless
            <form method="post" action="{{ route('saas.tenants.verify-domain', $tenant) }}">
                @csrf
                <button class="btn secondary" type="submit">Sprawdź domenę</button>
            </form>
        @endif
    </section>

    <section aria-labelledby="platnosci-h">
        <div class="page-head">
            <h2 id="platnosci-h">Należności</h2>
            <div class="actions">
                @if ($tenant->plan?->isPaid())
                    <form method="post" action="{{ route('saas.tenants.issue-payment', $tenant) }}">
                        @csrf
                        <button class="btn secondary" type="submit">Wystaw za kolejny okres</button>
                    </form>
                @endif
                <a class="btn secondary" href="{{ route('saas.payments.create', ['instalacja' => $tenant->id]) }}">Inna należność</a>
            </div>
        </div>
        @include('saas.payments._table', ['payments' => $payments, 'showTenant' => false])
    </section>

    <section class="card danger-zone" aria-labelledby="zarzadzanie-h">
        <h2 id="zarzadzanie-h">Wstrzymanie i archiwum</h2>
        @if ($tenant->isArchived())
            <p>Instalacja jest w archiwum od {{ $tenant->archived_at->format('d.m.Y') }}. Baza i pliki zostały. Trwałe usunięcie tylko z konsoli: <code>php artisan sektorcms:tenant-purge {{ $tenant->slug }}</code>.</p>
            <form method="post" action="{{ route('saas.tenants.restore', $tenant) }}">
                @csrf
                <button class="btn secondary" type="submit">Przywróć z archiwum</button>
            </form>
        @else
            @if (in_array($tenant->status, ['suspended', 'cancelled'], true))
                <form method="post" action="{{ route('saas.tenants.resume', $tenant) }}">
                    @csrf
                    <button class="btn" type="submit">Przywróć działanie</button>
                </form>
            @else
                <form method="post" action="{{ route('saas.tenants.suspend', $tenant) }}" class="inline-fields">
                    @csrf
                    <div class="field">
                        <label for="reason">Powód wstrzymania (opcjonalnie)</label>
                        <input id="reason" name="reason" type="text" maxlength="190">
                    </div>
                    <button class="btn danger" type="submit">Wstrzymaj instalację</button>
                </form>
                <p class="hint">Strona i panel instalacji pokażą komunikat o niedostępności. Dane zostają.</p>
            @endif

            <form method="post" action="{{ route('saas.tenants.archive', $tenant) }}" class="inline-fields">
                @csrf
                <div class="field">
                    <label for="confirm">Wpisz „{{ $tenant->slug }}”, żeby przenieść do archiwum</label>
                    <input id="confirm" name="confirm" type="text" required autocomplete="off" spellcheck="false" @error('confirm') aria-invalid="true" aria-describedby="confirm-error" @enderror>
                    @error('confirm')<span class="error-text" id="confirm-error">{{ $message }}</span>@enderror
                </div>
                <button class="btn danger" type="submit">Przenieś do archiwum</button>
            </form>
        @endif
    </section>

    <h2>Zdarzenia</h2>
    @include('saas.partials.activities', ['activities' => $activities, 'hideTenant' => true])
    <p><a href="{{ route('saas.activities.index', ['instalacja' => $tenant->id]) }}">Wszystkie zdarzenia tej instalacji</a></p>
@endsection
