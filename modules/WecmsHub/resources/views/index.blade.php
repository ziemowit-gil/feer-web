@extends('admin.layout')

@section('title', 'Licencje i płatności')

@section('content')
    @php
        $btn = 'inline-flex min-h-11 items-center gap-2 rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2';
        $btn2 = 'inline-flex min-h-11 items-center gap-2 rounded-md bg-white px-4 text-sm font-bold text-ink ring-1 ring-gray-500 hover:bg-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2';
        $statusClass = fn (string $s) => match ($s) {
            'active' => 'text-green-800',
            'expiring' => 'text-amber-800',
            'expired' => 'text-red-800',
            default => 'text-muted',
        };
        $date = fn (?string $d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d.m.Y') : 'bezterminowo';
    @endphp

    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-lg font-bold text-ink">Licencje i płatności</h1>
            <p class="text-sm text-muted">
                Stan licencji tej instalacji weCMS, usługi (wersja płatna, moduły, hosting) i płatności — z usługi
                <a href="{{ $hubUrl }}" class="font-bold text-brand-dark underline hover:text-ink" rel="noopener">{{ parse_url($hubUrl, PHP_URL_HOST) }}</a>.
            </p>
        </div>
        @if ($connected)
            <form method="post" action="{{ route('admin.wecms-hub.sync') }}">
                @csrf
                <button type="submit" class="{{ $btn2 }}"><i class="fa-solid fa-rotate-right" aria-hidden="true"></i> Odśwież teraz</button>
            </form>
        @endif
    </div>

    <section aria-labelledby="hub-edition" class="mb-6 rounded-md bg-gray-50 p-4">
        <h2 id="hub-edition" class="text-base font-bold text-ink">Wersja weCMS</h2>
        <p class="mt-1 text-sm text-ink">
            <strong>{{ $edition === 'pro' ? 'Płatna (pełna)' : 'Darmowa' }}</strong>
            <span class="text-muted">— {{ $editionReason }}</span>
        </p>
        @if ($syncedAt)
            <p class="mt-1 text-xs text-muted">Ostatnia synchronizacja: {{ \Illuminate\Support\Carbon::parse($syncedAt)->format('d.m.Y H:i') }}</p>
        @endif
        @if ($error)
            <p class="mt-2 text-sm font-bold text-red-800">Ostatnia próba się nie udała: {{ $error }}</p>
        @endif
    </section>

    @if (! $connected)
        <section aria-labelledby="hub-connect" class="mb-6 rounded-md bg-brand-light p-4">
            <h2 id="hub-connect" class="text-base font-bold text-ink">Połącz z usługą</h2>
            <p class="mt-1 text-sm text-ink">
                Token witryny dostaniesz od dostawcy weCMS (w usłudze: Witryny → Wygeneruj token API).
                Dla wersji bezpłatnej wygenerujesz go sam na stronie
                <a href="{{ rtrim($hubUrl, '/') }}/darmowy-token" class="font-bold text-brand-dark underline hover:text-ink" rel="noopener">{{ parse_url($hubUrl, PHP_URL_HOST) }}/darmowy-token</a>.
                Po połączeniu klucz wersji płatnej i klucze modułów pobierają się same.
            </p>
            <form method="post" action="{{ route('admin.wecms-hub.connect') }}" class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-end" novalidate>
                @csrf
                <div class="min-w-0 w-full max-w-md">
                    <label for="hub-token" class="block text-sm font-bold text-ink">Token witryny</label>
                    <input id="hub-token" name="token" type="text" required autocomplete="off" spellcheck="false" value="{{ old('token') }}"
                           @error('token') aria-invalid="true" aria-describedby="hub-token-error" @enderror
                           class="mt-1 w-full rounded border border-gray-500 px-3 py-2 font-mono text-sm text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                    @error('token')<p id="hub-token-error" class="mt-1 text-sm font-bold text-red-800">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="{{ $btn }}">Połącz</button>
            </form>
        </section>
    @endif

    @if ($snapshot)
        <section aria-labelledby="hub-site" class="mb-6">
            <h2 id="hub-site" class="mb-2 text-base font-bold text-ink">Witryna w usłudze</h2>
            <dl class="grid gap-x-6 gap-y-1 text-sm" style="grid-template-columns:max-content 1fr">
                <dt class="font-bold text-ink">Witryna</dt><dd class="text-ink">{{ $snapshot['site']['name'] }} ({{ $snapshot['site']['domain'] }})</dd>
                <dt class="font-bold text-ink">Organizacja</dt><dd class="text-ink">{{ $snapshot['site']['customer'] }}</dd>
                <dt class="font-bold text-ink">Hosting</dt><dd class="text-ink">{{ $snapshot['site']['hosting_label'] }}</dd>
                @if (! empty($snapshot['contact_email']))
                    <dt class="font-bold text-ink">Kontakt</dt><dd><a class="font-bold text-brand-dark underline hover:text-ink" href="mailto:{{ $snapshot['contact_email'] }}">{{ $snapshot['contact_email'] }}</a></dd>
                @endif
            </dl>
        </section>

        @if (! empty($snapshot['orders']))
            <section aria-labelledby="hub-orders" class="mb-6 rounded-md bg-amber-50 p-4">
                <h2 id="hub-orders" class="text-base font-bold text-ink">Płatności do zrobienia</h2>
                <ul class="mt-2 space-y-3">
                    @foreach ($snapshot['orders'] as $order)
                        <li class="text-sm text-ink">
                            <strong>{{ $order['number'] }}</strong> — {{ $order['total_gross'] }} brutto,
                            termin {{ $date($order['due_on']) }}@if ($order['overdue']) <strong class="text-red-800">(po terminie)</strong>@endif
                            <span class="block text-muted">{{ implode('; ', $order['items']) }}</span>
                            <a href="{{ $order['pay_url'] }}" class="mt-1 inline-flex min-h-11 items-center font-bold text-brand-dark underline hover:text-ink" rel="noopener">
                                Zapłać<span class="sr-only"> zamówienie {{ $order['number'] }}</span></a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section aria-labelledby="hub-subs" class="mb-6">
            <h2 id="hub-subs" class="mb-2 text-base font-bold text-ink">Usługi i licencje</h2>
            @if (empty($snapshot['subscriptions']))
                <p class="text-sm text-muted">Ta witryna nie ma jeszcze usług w weCMS.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-sm">
                        <caption class="sr-only">Usługi i licencje witryny</caption>
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th scope="col" class="px-3 py-2 font-bold text-ink">Usługa</th>
                                <th scope="col" class="px-3 py-2 font-bold text-ink">Ważna do</th>
                                <th scope="col" class="px-3 py-2 font-bold text-ink">Stan</th>
                                <th scope="col" class="px-3 py-2 font-bold text-ink">Cena</th>
                                <th scope="col" class="px-3 py-2 font-bold text-ink"><span class="sr-only">Akcje</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($snapshot['subscriptions'] as $sub)
                                <tr class="border-b border-gray-200">
                                    <td class="px-3 py-3 align-top text-ink">{{ $sub['name'] }}<span class="mt-1 block text-xs text-muted">{{ $sub['type_label'] }}</span></td>
                                    <td class="whitespace-nowrap px-3 py-3 align-top text-ink">{{ $date($sub['expires_on']) }}</td>
                                    <td class="px-3 py-3 align-top font-bold {{ $statusClass($sub['status']) }}">{{ $sub['status_label'] }}</td>
                                    <td class="px-3 py-3 align-top text-ink">{{ $sub['price'] ?? '—' }}</td>
                                    <td class="px-3 py-3 align-top">
                                        @if ($sub['renewable'])
                                            <form method="post" action="{{ route('admin.wecms-hub.order') }}">
                                                @csrf
                                                <input type="hidden" name="subscription" value="{{ $sub['id'] }}">
                                                <button type="submit" class="{{ $btn2 }}">Odnów<span class="sr-only"> {{ $sub['name'] }}</span></button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        @if (! empty($snapshot['catalog']))
            <section aria-labelledby="hub-catalog" class="mb-6">
                <h2 id="hub-catalog" class="mb-2 text-base font-bold text-ink">Dostępne usługi</h2>
                <ul class="grid gap-3 sm:grid-cols-2">
                    @foreach ($snapshot['catalog'] as $product)
                        <li class="flex flex-col gap-2 rounded-md bg-gray-50 p-4 text-sm text-ink">
                            <strong>{{ $product['name'] }}</strong>
                            @if ($product['description'])<span class="text-muted">{{ $product['description'] }}</span>@endif
                            <span>{{ $product['price'] }}</span>
                            @if ($product['orderable'])
                                <form method="post" action="{{ route('admin.wecms-hub.order') }}">
                                    @csrf
                                    <input type="hidden" name="product" value="{{ $product['code'] }}">
                                    <button type="submit" class="{{ $btn }}">Zamów<span class="sr-only"> {{ $product['name'] }}</span></button>
                                </form>
                            @else
                                <span class="text-muted">Zapytaj o cenę{{ ! empty($snapshot['contact_email']) ? ': '.$snapshot['contact_email'] : '' }}.</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <p class="mt-2 text-xs text-muted">Zamówienie otwiera stronę płatności (przelew albo płatność online). Po zaksięgowaniu wpłaty usługa i klucze odświeżą się same.</p>
            </section>
        @endif
    @endif

    @if ($connected)
        <section aria-labelledby="hub-self-admin" class="mt-8 rounded-md bg-gray-50 p-4">
            <h2 id="hub-self-admin" class="text-base font-bold text-ink">Dostęp usługi do panelu</h2>
            @if ($selfAdmin)
                <p class="mt-1 text-sm text-ink"><strong>Samodzielna administracja</strong>{{ $selfAdminAt ? ' od '.\Illuminate\Support\Carbon::parse($selfAdminAt)->format('d.m.Y H:i') : '' }}.
                    Usługa weCMS nie loguje się do panelu i nie zakłada ani nie zmienia kont. Licencje, płatności i synchronizacja działają dalej.</p>
                <form method="post" action="{{ route('admin.wecms-hub.restore-access') }}" class="mt-3"
                      onsubmit="return confirm('Przywrócić dostęp usługi weCMS do panelu? Dostawca znów będzie mógł się zalogować jako administrator.')">
                    @csrf
                    <button type="submit" class="{{ $btn2 }}">Przywróć dostęp usługi</button>
                </form>
            @else
                <p class="mt-1 text-sm text-ink">Dostawca weCMS może zalogować się do panelu jako administrator (link jednorazowy z usługi) i zakładać konta demo.
                    Jeśli witryną zarządzacie sami, wyłącz ten dostęp. Licencje, płatności i synchronizacja działają dalej.</p>
                <form method="post" action="{{ route('admin.wecms-hub.self-admin') }}" class="mt-3"
                      onsubmit="return confirm('Oddać witrynę do samodzielnej administracji? Usługa weCMS straci dostęp do panelu. Przywrócić go możesz tylko tutaj.')">
                    @csrf
                    <button type="submit" class="{{ $btn }}">Oddaj do samodzielnej administracji</button>
                </form>
            @endif
        </section>
    @endif

    @if ($connected && ! $tokenFromEnv)
        <form method="post" action="{{ route('admin.wecms-hub.disconnect') }}" class="mt-8"
              onsubmit="return confirm('Rozłączyć instalację z usługą? Klucze pobrane z usługi przestaną działać.')">
            @csrf
            <button type="submit" class="inline-flex min-h-11 items-center px-1 text-sm font-bold text-red-800 underline hover:text-ink">Rozłącz z usługą</button>
        </form>
    @elseif ($tokenFromEnv)
        <p class="mt-8 text-xs text-muted">Token ustawiony w pliku .env (WECMS_HUB_TOKEN) — rozłączenie przez zmianę konfiguracji serwera.</p>
    @endif
@endsection
