@extends('admin.layout')

@section('title', 'Pulpit sklepu')

@section('content')
    @php
        $btn = 'inline-flex min-h-10 items-center gap-2 rounded-md px-4 text-sm font-bold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2';
        $link = 'font-bold text-brand-dark underline hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark';
        $money = fn (int $g) => \App\Http\Controllers\Admin\SklepDashboardController::money($g);
        $shopUrl = \Illuminate\Support\Facades\Route::has('sklep.index') ? route('sklep.index') : null;
    @endphp

    {{-- ── Nagłówek i szybkie akcje ─────────────────────────────────── --}}
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="text-2xl font-extrabold text-ink sm:text-3xl">Sklep z materiałami</h2>
            <p class="mt-1 text-sm text-muted">Sprzedaż, płatności Przelewy24 i lista rzeczy do sprawdzenia. Materiały bez ceny zostają bezpłatne.</p>
        </div>
        <nav aria-label="Szybkie akcje sklepu" class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.materialy-edukacyjne.create') }}" class="{{ $btn }} bg-brand-dark text-white hover:bg-ink">
                <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i> Nowy materiał
            </a>
            <a href="{{ route('admin.sklep.kody-rabatowe.create') }}" class="{{ $btn }} bg-gray-100 text-ink hover:bg-brand-light">
                <i class="fa-solid fa-tags text-xs" aria-hidden="true"></i> Nowy kod rabatowy
            </a>
            <a href="{{ route('admin.sklep.orders.export') }}" class="{{ $btn }} bg-gray-100 text-ink hover:bg-brand-light">
                <i class="fa-solid fa-file-csv text-xs" aria-hidden="true"></i> Eksport zamówień
            </a>
            @if ($shopUrl)
                <a href="{{ $shopUrl }}" target="_blank" rel="noopener" class="{{ $btn }} bg-gray-100 text-ink hover:bg-brand-light">
                    <i class="fa-solid fa-arrow-up-right-from-square text-xs" aria-hidden="true"></i> Zobacz sklep<span class="sr-only"> (otwiera się w nowej karcie)</span>
                </a>
            @endif
        </nav>
    </header>

    {{-- ── Liczniki ─────────────────────────────────────────────── --}}
    <section aria-labelledby="shop-stats" class="mb-8">
        <h2 id="shop-stats" class="sr-only">Liczniki</h2>
        <ul role="list" class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
            @foreach ($stats as $stat)
                <li>
                    <a href="{{ $stat['url'] }}" class="block h-full rounded-md bg-gray-50 p-4 hover:bg-brand-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark">
                        <span class="block text-2xl font-extrabold leading-none text-ink">{{ $stat['count'] }}</span>
                        <span class="mt-2 block text-sm font-bold text-muted">{{ $stat['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    <div class="grid gap-8 lg:grid-cols-3">
        {{-- ── Do zrobienia ─────────────────────────────────────── --}}
        <section aria-labelledby="shop-todo" class="lg:col-span-2">
            <h2 id="shop-todo" class="mb-3 text-lg font-bold text-ink">Do zrobienia</h2>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ([
                    ['Płatność czeka ponad godzinę', $todo['stalePending'], 'Brak zamówień, które utknęły. Co 10 minut system sam pyta Przelewy24 o status.', 'order'],
                    ['Nieudane płatności (7 dni)', $todo['failed'], 'Brak nieudanych płatności.', 'order'],
                    ['Opłacone, dostęp niewysłany', $todo['undelivered'], 'Wszyscy kupujący dostali e-mail z dostępem.', 'order'],
                    ['W sprzedaży bez pliku', $todo['noFile'], 'Każdy płatny materiał ma plik albo nagranie.', 'material'],
                ] as [$title, $rows, $emptyText, $kind])
                    <div class="rounded-md bg-gray-50 p-4">
                        <h3 class="font-bold text-ink">{{ $title }} <span class="font-normal text-muted">({{ $rows->count() }})</span></h3>
                        @if ($rows->isEmpty())
                            <p class="mt-2 flex items-center gap-2 text-sm text-muted"><i class="fa-solid fa-circle-check text-green-800" aria-hidden="true"></i> {{ $emptyText }}</p>
                        @else
                            <ul role="list" class="mt-2 space-y-2 text-sm">
                                @foreach ($rows as $row)
                                    <li>
                                        @if ($kind === 'order')
                                            <a href="{{ route('admin.sklep.orders.show', $row) }}" class="{{ $link }}">#{{ $row->id }} {{ $row->buyer_email }}</a>
                                            <span class="text-muted">· {{ $money((int) $row->amount_grosze) }} · {{ $row->created_at->format('d.m H:i') }}</span>
                                        @else
                                            <a href="{{ route('admin.materialy-edukacyjne.edit', $row) }}" class="{{ $link }}">{{ $row->title }}</a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- ── Sprzedaż z 30 dni ─────────────────────────────── --}}
            <h2 class="mb-3 mt-8 text-lg font-bold text-ink">Sprzedaż z ostatnich 30 dni</h2>
            @if ($daily->isEmpty())
                <p class="rounded-md bg-gray-50 p-4 text-sm text-muted">Brak opłaconych zamówień w tym okresie.</p>
            @else
                <div class="overflow-x-auto rounded-md bg-white">
                    <table class="w-full text-left text-sm">
                        <caption class="sr-only">Opłacone zamówienia dzień po dniu</caption>
                        <thead class="bg-gray-50 text-ink">
                            <tr><th scope="col" class="px-4 py-2 font-bold">Dzień</th><th scope="col" class="px-4 py-2 font-bold">Zamówienia</th><th scope="col" class="px-4 py-2 text-right font-bold">Kwota</th></tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($daily->sortKeysDesc() as $day => $row)
                                <tr>
                                    <td class="px-4 py-2">{{ \Illuminate\Support\Carbon::parse($day)->locale('pl')->isoFormat('dd D MMMM') }}</td>
                                    <td class="px-4 py-2">{{ $row['orders'] }}</td>
                                    <td class="px-4 py-2 text-right font-bold tabular-nums">{{ $money($row['amount']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr><th scope="row" class="px-4 py-2 font-bold">Razem</th><td class="px-4 py-2 font-bold">{{ $daily->sum('orders') }}</td><td class="px-4 py-2 text-right font-bold tabular-nums">{{ $money((int) $daily->sum('amount')) }}</td></tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </section>

        {{-- ── Kolumna boczna ───────────────────────────────────── --}}
        <aside class="space-y-6" aria-label="Zamówienia, bestsellery i kody">
            <section aria-labelledby="shop-recent" class="rounded-md bg-gray-50 p-4">
                <h2 id="shop-recent" class="font-bold text-ink">Ostatnie zamówienia</h2>
                @if ($recent->isEmpty())
                    <p class="mt-2 text-sm text-muted">Jeszcze nikt nic nie kupił.</p>
                @else
                    <ul role="list" class="mt-2 space-y-2 text-sm">
                        @foreach ($recent as $order)
                            <li>
                                <a href="{{ route('admin.sklep.orders.show', $order) }}" class="{{ $link }}">#{{ $order->id }} · {{ $money((int) $order->amount_grosze) }}</a>
                                <span class="block text-muted">{{ \App\Models\SklepOrder::STATUSES[$order->status] ?? $order->status }} · {{ $order->created_at->format('d.m H:i') }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('admin.sklep.orders.index') }}" class="mt-3 inline-block text-sm {{ $link }}">Wszystkie zamówienia</a>
                @endif
            </section>

            <section aria-labelledby="shop-best" class="rounded-md bg-gray-50 p-4">
                <h2 id="shop-best" class="font-bold text-ink">Najczęściej kupowane</h2>
                @if ($bestsellers->isEmpty())
                    <p class="mt-2 text-sm text-muted">Brak sprzedaży.</p>
                @else
                    <ol class="mt-2 list-decimal space-y-1 pl-5 text-sm">
                        @foreach ($bestsellers as $b)
                            <li><span class="font-bold text-ink">{{ $b->title }}</span> <span class="text-muted">· {{ $b->sold }} szt. · {{ $money((int) $b->revenue) }}</span></li>
                        @endforeach
                    </ol>
                @endif
            </section>

            <section aria-labelledby="shop-codes" class="rounded-md bg-gray-50 p-4">
                <h2 id="shop-codes" class="font-bold text-ink">Kody kończące się w 14 dni</h2>
                @if ($expiringCodes->isEmpty())
                    <p class="mt-2 text-sm text-muted">Żaden aktywny kod nie kończy się wkrótce.</p>
                @else
                    <ul role="list" class="mt-2 space-y-1 text-sm">
                        @foreach ($expiringCodes as $code)
                            <li><a href="{{ route('admin.sklep.kody-rabatowe.edit', $code) }}" class="{{ $link }}">{{ $code->code }}</a> <span class="text-muted">· do {{ $code->valid_until->format('d.m.Y') }}</span></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </aside>
    </div>
@endsection
