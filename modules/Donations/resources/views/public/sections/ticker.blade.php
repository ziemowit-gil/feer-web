{{-- Sekcja układu strony zbiórki: Lista ostatnich wpłat (za zgodą darczyńców). Nadpisanie w szablonie witryny: templates/<szablon>/donations/sections/ticker.blade.php --}}
@if ($ticker->isNotEmpty())
    <section class="dn-card" aria-labelledby="dn-ticker-h">
        <h2 id="dn-ticker-h">{{ $t('ticker.heading') }}</h2>
        <ul class="dn-ticker">
            @foreach ($ticker as $row)
                <li><span>{{ $t('ticker.item', ['name' => $row->is_anonymous || ! $row->ticker_name ? $t('ticker.anonymous') : $row->ticker_name, 'amount' => \Modules\Donations\Services\Money::format($row->amount, $row->currency)]) }}</span>
                    <span class="dn-muted"><time datetime="{{ $row->paid_at?->toIso8601String() }}">{{ $row->paid_at?->format('d.m.Y') }}</time></span></li>
            @endforeach
        </ul>
    </section>
@endif
