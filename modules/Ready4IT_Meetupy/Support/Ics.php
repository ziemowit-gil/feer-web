<?php

declare(strict_types=1);

namespace Modules\Ready4IT_Meetupy\Support;

use App\Models\Event;

/** Plik kalendarza (iCalendar) z terminem meetupu. */
final class Ics
{
    public static function for(Event $event): string
    {
        $utc = fn ($date) => $date->copy()->utc()->format('Ymd\THis\Z');
        $text = fn (string $value) => str_replace(["\\", ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $value);
        $url = route('events.show', $event);

        return implode("\r\n", array_filter([
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Ready4IT Meetupy//PL', 'BEGIN:VEVENT',
            'UID:meetup-'.$event->id.'@'.(parse_url($url, PHP_URL_HOST) ?: 'localhost'),
            'DTSTAMP:'.$utc(now()),
            'DTSTART:'.$utc($event->starts_at),
            'DTEND:'.$utc($event->ends_at ?? $event->starts_at->copy()->addHours(2)),
            'SUMMARY:'.$text($event->title),
            filled($event->location) ? 'LOCATION:'.$text($event->location) : null,
            'URL:'.$url,
            'END:VEVENT', 'END:VCALENDAR',
        ]))."\r\n";
    }
}
