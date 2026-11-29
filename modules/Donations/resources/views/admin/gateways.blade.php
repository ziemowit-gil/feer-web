@extends('admin.layout')
@section('title', 'Bramki płatności')
@section('content')
    @include('donations::admin.partials.nav')
    @php $inp = 'w-full rounded border-gray-300 focus:border-brand-dark focus:ring-brand-dark'; @endphp
    @unless ($multi)
        <p class="mb-4 rounded-md bg-brand-light px-4 py-3 text-sm text-ink">Plan basic: jednocześnie może działać {{ $limit }} bramka. Wszystkie trzy (PayU, Tpay, Przelewy24) są w planie PRO.</p>
    @endunless
    <div class="space-y-6">
        <section class="rounded-md bg-white p-6" aria-labelledby="gw-test">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <h2 id="gw-test" class="text-lg font-bold"><i class="fa-solid fa-flask" aria-hidden="true"></i> Testowy dostawca płatności</h2>
                <span class="text-sm font-bold {{ $testMode ? 'text-green-900' : 'text-muted' }}">{{ $testMode ? 'Włączony' : 'Wyłączony' }}</span>
            </div>
            <p class="mb-3 text-sm text-muted">Do sprawdzania zbiórek bez pieniędzy i bez kluczy operatora. W formularzu pojawia się „Płatność testowa” (na samej górze listy, poza limitem planu basic) i komunikat o trybie testowym. Wpłata przechodzi przez symulator: „Zapłać” albo „Odrzuć”; BLIK na stronie: kod <code>777123</code> = sukces, inny = odmowa; wpłaty cykliczne zapisują testową kartę i każde kolejne obciążenie się udaje. Wpłaty testowe są oznaczone, nie liczą się do licznika, listy ostatnich wpłat ani eksportu i nie wysyłają webhooka. Maile z podziękowaniem wychodzą normalnie.</p>
            <div class="flex flex-wrap items-center gap-3">
                <form method="POST" action="{{ route('admin.donations_module.gateways.test_provider') }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="enabled" value="{{ $testMode ? 0 : 1 }}">
                    <button type="submit" class="rounded {{ $testMode ? 'bg-gray-100 hover:bg-brand-light' : 'bg-brand-dark text-white hover:bg-ink' }} px-5 py-2 text-sm font-bold">{{ $testMode ? 'Wyłącz testowego dostawcę' : 'Włącz testowego dostawcę' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.donations_module.settings.purge_test') }}" onsubmit="return confirm('Usunąć wszystkie wpłaty testowe i testowe wpłaty cykliczne? Tego nie da się cofnąć.')">
                    @csrf
                    <button type="submit" class="rounded bg-gray-100 px-5 py-2 text-sm font-bold text-red-800 hover:bg-brand-light">Usuń dane testowe</button>
                </form>
            </div>
        </section>
        @foreach ($configs as $code => $cfg)
            @php $fields = config('donations.gateways.' . $code . '.fields'); $secret = config('donations.gateways.' . $code . '.secret_fields'); @endphp
            <section class="rounded-md bg-white p-6" aria-labelledby="gw-{{ $code }}">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h2 id="gw-{{ $code }}" class="text-lg font-bold">{{ $cfg->label() }}</h2>
                    <span class="text-sm font-bold {{ in_array($code, $active, true) ? 'text-green-900' : 'text-muted' }}">{{ in_array($code, $active, true) ? ($cfg->isSandbox() ? 'Działa w trybie TESTOWYM (sandbox)' : 'Działa w trybie produkcyjnym') : 'Wyłączona' }}</span>
                </div>
                <form method="POST" action="{{ route('admin.donations_module.gateways.update', $code) }}" class="space-y-4">
                    @csrf @method('PUT')
                    <div class="flex flex-wrap items-end gap-6 text-sm">
                        <label class="inline-flex items-center gap-2"><input type="hidden" name="is_enabled" value="0"><input type="checkbox" name="is_enabled" value="1" class="rounded border-gray-500 text-brand-dark focus:ring-brand-dark" @checked($cfg->is_enabled)> Włączona dla darczyńców</label>
                        <fieldset class="flex gap-4"><legend class="sr-only">Tryb</legend>
                            <label class="inline-flex items-center gap-2"><input type="radio" name="mode" value="sandbox" class="border-gray-500 text-brand-dark" @checked($cfg->mode !== 'live')> Sandbox (testy)</label>
                            <label class="inline-flex items-center gap-2"><input type="radio" name="mode" value="live" class="border-gray-500 text-brand-dark" @checked($cfg->mode === 'live')> Produkcja</label></fieldset>
                        <div><label for="sort-{{ $code }}" class="mb-1 block font-bold">Kolejność</label><input id="sort-{{ $code }}" type="number" min="0" max="99" name="sort" value="{{ $cfg->sort }}" class="{{ $inp }} w-20"></div>
                    </div>
                    <div class="grid gap-6 md:grid-cols-2">
                        @foreach (['sandbox' => 'Klucze sandbox', 'live' => 'Klucze produkcyjne'] as $env => $envLabel)
                            @php $creds = (array) ($env === 'sandbox' ? $cfg->credentials_sandbox : $cfg->credentials_live); @endphp
                            <fieldset class="space-y-3 rounded-md bg-gray-50 p-4"><legend class="px-1 text-sm font-bold">{{ $envLabel }}</legend>
                                @foreach ($fields as $f => $fLabel)
                                    @php $isSecret = in_array($f, $secret, true); $fid = $code . '-' . $env . '-' . $f; @endphp
                                    <div><label for="{{ $fid }}" class="mb-1 block text-sm font-bold">{{ $fLabel }}</label>
                                        <input id="{{ $fid }}" name="{{ $env }}[{{ $f }}]" type="{{ $isSecret ? 'password' : 'text' }}" autocomplete="off" value="{{ $isSecret ? '' : ($creds[$f] ?? '') }}" class="{{ $inp }} font-mono text-sm"
                                            @if ($isSecret) placeholder="{{ filled($creds[$f] ?? null) ? '•••••••• zapisane — wpisz, aby zmienić' : '' }}" aria-describedby="{{ $fid }}-h" @endif>
                                        @if ($isSecret)<p id="{{ $fid }}-h" class="mt-1 text-xs text-muted">{{ filled($creds[$f] ?? null) ? 'Zapisane (szyfrowane). Puste pole = bez zmian.' : 'Nie zapisano.' }}</p>@endif</div>
                                @endforeach
                            </fieldset>
                        @endforeach
                    </div>
                    <p class="text-xs text-muted">Adres powiadomień (IPN / notifyUrl / urlStatus) przekazujemy automatycznie: <code>{{ route('donations.webhook', $code) }}</code></p>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="submit" class="rounded bg-brand-dark px-5 py-2 text-sm font-bold text-white hover:bg-ink">Zapisz {{ $cfg->label() }}</button>
                        <button type="submit" form="test-{{ $code }}" class="rounded bg-gray-100 px-5 py-2 text-sm font-bold hover:bg-brand-light"><i class="fa-solid fa-plug" aria-hidden="true"></i> Testuj połączenie z API</button>
                        @if ($cfg->last_test_at)<span class="text-xs {{ $cfg->last_test_ok ? 'text-green-900' : 'text-red-800' }}">Ostatni test {{ $cfg->last_test_at->format('d.m.Y H:i') }}: {{ $cfg->last_test_message }}</span>@endif
                    </div>
                </form>
                <form id="test-{{ $code }}" method="POST" action="{{ route('admin.donations_module.gateways.test', $code) }}" class="hidden">@csrf</form>
            </section>
        @endforeach
    </div>
@endsection
