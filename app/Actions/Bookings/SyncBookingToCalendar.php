<?php

namespace App\Actions\Bookings;

use App\Exceptions\CalendarSyncException;
use App\Models\Booking;
use App\Support\GoogleCalendar;

/**
 * Makes the operator's Google Calendar match the booking: blocks its time, or frees it after a cancellation.
 */
final class SyncBookingToCalendar
{
    public function __construct(private readonly GoogleCalendar $calendar) {}

    /**
     * @throws CalendarSyncException
     */
    public function handle(Booking $booking): void
    {
        if (! $this->calendar->isEnabled()) {
            return;
        }

        $occupied = $booking->status->occupiesSlot();
        $occupied ? $this->calendar->block($booking) : $this->calendar->release($booking);

        $booking->update(['calendar_synced_at' => $occupied ? now() : null]);
    }
}
