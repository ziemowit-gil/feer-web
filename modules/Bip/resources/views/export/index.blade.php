<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <title>BIP — {{ $site->accessibilityEntityName() }} — eksport {{ now()->format('d.m.Y') }}</title>
    <style>body{font-family:system-ui,sans-serif;max-width:60rem;margin:2rem auto;padding:0 1rem;color:#1d1d1a;line-height:1.6}a{color:#1650c8}td,th{padding:.4rem .6rem;border-bottom:1px solid #d1d5db;text-align:left}table{border-collapse:collapse;width:100%}</style>
</head>
<body>
<main>
    <h1>Biuletyn Informacji Publicznej — {{ $site->accessibilityEntityName() }}</h1>
    <p>Eksport z {{ now()->format('d.m.Y H:i') }}. Dokumentów: {{ $documents->count() }}.</p>
    <table>
        <caption style="text-align:left;font-weight:700">Dokumenty BIP</caption>
        <thead><tr><th scope="col">Tytuł</th><th scope="col">Dział</th><th scope="col">Status</th><th scope="col">Udostępniono</th></tr></thead>
        <tbody>
        @foreach ($documents as $d)
            <tr><td><a href="{{ $d->slug }}.html">{{ $d->title }}</a></td><td>{{ $d->categoryLabel() }}</td><td>{{ $status($d) }}</td><td>{{ $d->published_at?->format('d.m.Y H:i') ?? '—' }}</td></tr>
        @endforeach
        </tbody>
    </table>
</main>
</body>
</html>
