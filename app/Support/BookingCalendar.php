<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Setting;
use Illuminate\Support\Carbon;

/**
 * The booked workshop as a calendar event (iCalendar, RFC 5545) for "Pridať do kalendára":
 * attached to the confirmation e-mail and downloadable from the confirmation page.
 * Times are written in UTC, so every calendar shows them in the visitor's time zone.
 */
final class BookingCalendar
{
    public static function filename(Booking $booking): string
    {
        return 'workshop-'.$booking->reference.'.ics';
    }

    public static function ics(Booking $booking): string
    {
        $timezone = (string) config('app.timezone');
        $date = $booking->date->toDateString();
        $start = Carbon::parse($date.' '.$booking->time_slot->startsAt(), $timezone)->utc();
        $end = Carbon::parse($date.' '.$booking->time_slot->endsAt($booking->course->duration_minutes), $timezone)->utc();

        $description = implode("\n", [
            __('calendar.reference', ['reference' => $booking->reference]),
            __('calendar.participants', ['count' => $booking->participants]),
            __('calendar.contact', ['phone' => Setting::get('contact_phone'), 'email' => Setting::get('contact_email')]),
        ]);

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.config('app.name').'//'.__('calendar.product').'//SK',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.$booking->reference.'@'.config('app.domain'),
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$start->format('Ymd\THis\Z'),
            'DTEND:'.$end->format('Ymd\THis\Z'),
            'SUMMARY:'.self::escape(__('calendar.summary', ['course' => $booking->course->name, 'name' => config('app.name')])),
            'LOCATION:'.self::escape($booking->address),
            'DESCRIPTION:'.self::escape($description),
            'STATUS:CONFIRMED',
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", array_map(self::fold(...), $lines))."\r\n";
    }

    /**
     * Escapes text values (backslash, semicolon, comma, new lines).
     */
    private static function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $text);
    }

    /**
     * Folds lines longer than 75 octets (continuation lines start with a space), without splitting UTF-8 characters.
     */
    private static function fold(string $line): string
    {
        $folded = '';
        $current = '';

        foreach (mb_str_split($line) as $character) {
            if (strlen($current.$character) > 75) {
                $folded .= $current."\r\n ";
                $current = '';
            }
            $current .= $character;
        }

        return $folded.$current;
    }
}
