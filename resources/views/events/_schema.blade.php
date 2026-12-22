<script type="application/ld+json">
    {!! json_encode(array_filter([
        '@@context' => 'https://schema.org',
        '@type' => 'Event',
        'name' => $event->title,
        'description' => $event->lead,
        'startDate' => optional($event->starts_at)->toIso8601String(),
        'endDate' => optional($event->ends_at)->toIso8601String(),
        'eventAttendanceMode' => $event->mode === 'zdalnie'
            ? 'https://schema.org/OnlineEventAttendanceMode'
            : 'https://schema.org/OfflineEventAttendanceMode',
        'location' => $event->mode === 'zdalnie'
            ? array_filter(['@type' => 'VirtualLocation', 'url' => $event->online_url])
            : array_filter(['@type' => 'Place', 'name' => $event->location]),
        'organizer' => ['@type' => 'Organization', 'name' => $siteSettings->site_name],
    ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
