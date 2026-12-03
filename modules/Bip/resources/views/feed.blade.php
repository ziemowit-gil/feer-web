{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
    <title>BIP — {{ $settings->accessibilityEntityName() }}</title>
    <link>{{ bip_route('bip') }}</link>
    <atom:link href="{{ bip_route('bip.feed') }}" rel="self" type="application/rss+xml"/>
    <description>Ostatnio udostępnione i zmienione informacje w Biuletynie Informacji Publicznej.</description>
    <language>pl</language>
    @foreach ($documents as $doc)
        <item>
            <title>{{ $doc->title }}</title>
            <link>{{ $doc->publicUrl() }}</link>
            <guid isPermaLink="false">bip-{{ $doc->id }}-{{ $doc->updated_at->timestamp }}</guid>
            <pubDate>{{ $doc->updated_at->toRfc2822String() }}</pubDate>
            <category>{{ $doc->categoryLabel() }}</category>
            <description>{{ $doc->summary ?: \Illuminate\Support\Str::limit(strip_tags((string) $doc->content), 300) }}</description>
        </item>
    @endforeach
</channel>
</rss>
