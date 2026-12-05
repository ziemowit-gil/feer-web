{{-- Okienka materiałów: [okienka:seria] (App\Support\MaterialWindows). Zamknięte okienko nie zawiera tytułu, opisu ani linku. --}}
<section class="mw" aria-label="Kalendarz materiałów">
    <style>
        .mw{--mw-b:#1E6DFF;--mw-ink:#1D1D1A;--mw-g:#CBD5E7;font-family:Montserrat,system-ui,sans-serif;color:var(--mw-ink);margin:24px 0}
        .mw ol{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px}
        .mw li{border:1.5px solid var(--mw-g);border-radius:6px;background:#fff;display:flex;flex-direction:column;min-height:170px;margin:0}
        .mw li.mw-open{border-right:4px solid var(--mw-b);border-bottom:4px solid var(--mw-b)}
        .mw li.mw-today{outline:3px solid var(--mw-ink);outline-offset:2px}
        .mw .mw-day{display:flex;align-items:center;gap:10px;padding:14px 16px 0}
        .mw .mw-num{width:44px;height:44px;border-radius:4px;background:var(--mw-b);color:#fff;font-weight:700;font-size:20px;display:flex;align-items:center;justify-content:center;flex:none}
        .mw li.mw-locked .mw-num{background:var(--mw-g);color:var(--mw-ink)}
        .mw .mw-date{font-weight:700;font-size:15px}
        .mw .mw-body{padding:10px 16px 16px;display:flex;flex-direction:column;gap:8px;flex:1}
        .mw h3{font-size:18px;font-weight:700;line-height:1.3;margin:0}
        .mw .mw-body p{margin:0;font-size:15px;line-height:1.5;font-weight:600}
        .mw a.mw-pdf{margin-top:auto;align-self:flex-start;display:inline-flex;align-items:center;min-height:44px;padding:0 16px;border-radius:4px;background:var(--mw-ink);color:#fff;font-weight:700;font-size:15px;text-decoration:none}
        .mw a.mw-pdf:hover{background:#000;text-decoration:underline}
        .mw a.mw-pdf:focus-visible,.mw summary:focus-visible{outline:3px solid var(--mw-b);outline-offset:3px}
        .mw summary{cursor:pointer;font-weight:700;font-size:15px;min-height:44px;display:flex;align-items:center}
    </style>
    <p class="sr-only">Otwarte okienka: {{ $openCount }} z {{ $windows->count() }}.</p>
    <ol>
        @foreach ($windows as $w)
            @php($dateLabel = $w['date']->copy()->locale('pl')->translatedFormat('j F'))
            <li class="{{ $w['open'] ? 'mw-open' : 'mw-locked' }}{{ $w['today'] ? ' mw-today' : '' }}" id="okienko-{{ $w['id'] }}" @if ($w['today']) aria-current="date" @endif>
                <div class="mw-day">
                    <span class="mw-num" aria-hidden="true">{{ $w['date']->day }}</span>
                    <span class="mw-date">{{ $dateLabel }}@if ($w['today']) · dziś @endif</span>
                </div>
                <div class="mw-body">
                    @if ($w['open'])
                        <h3>{{ $w['title'] }}</h3>
                        @if (filled($w['description']))
                            <details>
                                <summary>O karcie</summary>
                                <p>{{ $w['description'] }}</p>
                            </details>
                        @endif
                        @if ($w['url'])
                            <a class="mw-pdf" href="{{ $w['url'] }}" download>Pobierz PDF<span class="sr-only">: {{ $w['title'] }}</span></a>
                        @endif
                    @else
                        <p>Okienko otworzy się {{ $dateLabel }}.</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
</section>
