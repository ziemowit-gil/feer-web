<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <title>{{ $doc->title }} — BIP — {{ $site->accessibilityEntityName() }}</title>
    <style>body{font-family:system-ui,sans-serif;max-width:60rem;margin:2rem auto;padding:0 1rem;color:#1d1d1a;line-height:1.6}a{color:#1650c8}dt{font-weight:700}dd{margin:0 0 .4rem}</style>
</head>
<body>
<main>
    <p><a href="index.html">← Wszystkie dokumenty</a></p>
    <h1>{{ $doc->title }}</h1>
    <p>Dział: {{ $doc->categoryLabel() }} · status: {{ $status }}</p>
    @if ($doc->summary)<p>{{ $doc->summary }}</p>@endif
    <div>{!! $doc->content !!}</div>

    <h2>Metryczka</h2>
    <dl>
        <dt>Podmiot</dt><dd>{{ $site->accessibilityEntityName() }}</dd>
        <dt>Wytworzył(a)</dt><dd>{{ $doc->producerName() }}, {{ $doc->producedAt()->format('d.m.Y H:i') }}</dd>
        <dt>Wprowadził(a)</dt><dd>{{ $doc->creator?->name ?? '—' }}, {{ $doc->created_at->format('d.m.Y H:i') }}</dd>
        <dt>Udostępniono</dt><dd>{{ $doc->published_at?->format('d.m.Y H:i') ?? '—' }}</dd>
        <dt>Ostatnia zmiana</dt><dd>{{ $doc->updated_at->format('d.m.Y H:i') }}{{ $doc->updater ? ' — '.$doc->updater->name : '' }}</dd>
    </dl>

    @if ($doc->getMedia('files')->isNotEmpty())
        <h2>Załączniki</h2>
        <ul>
            @foreach ($doc->getMedia('files') as $m)
                <li><a href="../pliki/{{ $doc->slug }}/{{ rawurlencode($m->file_name) }}">{{ $m->file_name }}</a> ({{ \Modules\Bip\Support\Attachments::format($m) }}, {{ $m->human_readable_size }})</li>
            @endforeach
        </ul>
    @endif

    <h2>Rejestr wersji</h2>
    <ol>
        @foreach ($revisions as $rev)
            <li>{{ $rev->created_at->format('d.m.Y H:i') }} — {{ $rev->user?->name ?? '—' }} — {{ $rev->reason ?: 'bez podanego powodu' }}</li>
        @endforeach
    </ol>
</main>
</body>
</html>
