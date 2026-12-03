{{--
    Metryczka informacji publicznej (ustawa o dostępie do informacji publicznej, art. 8 ust. 4 i rozporządzenie w sprawie BIP):
    podmiot, kto wytworzył i kiedy, kto wprowadził i kiedy, kiedy udostępniono, ostatnia zmiana, liczba wersji.
    Lista definicji, daty z godziną w <time>. Kontrast tekstu ≥ 4,5:1 (#374151 na białym).
--}}
@php
    /** @var \App\Models\BipDocument $doc */
    $doc = $bipDocument;
    $site = $siteSettings ?? \App\Models\SiteSetting::current();
    $when = fn ($d) => $d ? $d->locale('pl')->isoFormat('D MMMM YYYY, [godz.] HH:mm') : '—';
    $versions = \Modules\Bip\Support\BipSchema::hasTable('content_revisions') ? $doc->revisions()->count() : 0;
    $rows = [
        'Podmiot udostępniający' => e($site->accessibilityEntityName()),
        'Informację wytworzył(a)' => e($doc->producerName()),
        'Data wytworzenia' => '<time datetime="'.$doc->producedAt()->toIso8601String().'">'.e($when($doc->producedAt())).'</time>',
        'Informację wprowadził(a)' => e($doc->creator?->name ?? 'redakcja'),
        'Data wprowadzenia' => '<time datetime="'.$doc->created_at->toIso8601String().'">'.e($when($doc->created_at)).'</time>',
    ];
    if (\Modules\Bip\Support\BipSchema::document('approved_by') && $doc->approver) {
        $rows['Zatwierdził(a)'] = e($doc->approver->name).($doc->approved_at ? ', <time datetime="'.$doc->approved_at->toIso8601String().'">'.e($when($doc->approved_at)).'</time>' : '');
    }
    $published = $doc->published_at ?? $doc->created_at;
    $rows['Data udostępnienia'] = '<time datetime="'.$published->toIso8601String().'">'.e($when($published)).'</time>';
    if ($doc->updated_at && $doc->updated_at->ne($doc->created_at)) {
        $rows['Ostatnia zmiana'] = '<time datetime="'.$doc->updated_at->toIso8601String().'">'.e($when($doc->updated_at)).'</time>'
            .($doc->updater ? ' — '.e($doc->updater->name) : '');
    }
@endphp
<section class="bip-meta" aria-labelledby="bip-meta-h">
    <style>
        .bip-meta { margin-top: 2.5rem; padding: 1.25rem 1.5rem; border-radius: .5rem; background: #f9fafb; }
        .bip-meta h2 { margin: 0 0 .75rem; font-size: 1rem; font-weight: 800; color: #1d1d1a; }
        .bip-meta dl { display: grid; gap: .35rem 1.5rem; margin: 0; font-size: .875rem; }
        @media (min-width: 640px) { .bip-meta dl { grid-template-columns: max-content 1fr; } }
        .bip-meta dt { font-weight: 700; color: #1d1d1a; }
        .bip-meta dd { margin: 0; color: #374151; }
        .bip-meta a { color: var(--color-brand-dark, #1650c8); font-weight: 700; text-decoration: underline; }
        .bip-meta a:focus-visible { outline: 3px solid #1d1d1a; outline-offset: 2px; }
    </style>
    <h2 id="bip-meta-h">Metryczka informacji</h2>
    <dl>
        @foreach ($rows as $label => $value)
            <dt>{{ $label }}</dt>
            <dd>{!! $value !!}</dd>
        @endforeach
        @if ($versions > 0)
            <dt>Wersje</dt>
            <dd>{{ $versions }} — <a href="{{ bip_route('bip.versions', $doc->slug) }}">rejestr wersji z powodami zmian</a></dd>
        @endif
    </dl>
</section>
