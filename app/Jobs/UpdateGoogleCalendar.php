<?php

namespace App\Jobs;

use App\Actions\Bookings\SyncBookingToCalendar;
use App\Exceptions\CalendarSyncException;
use App\Models\Booking;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Runs after the response (QUEUE_CONNECTION=deferred), so nobody waits for Google. A failure never affects the booking;
 * the admin sees it in the list and can repeat it.
 */
class UpdateGoogleCalendar implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    public function handle(SyncBookingToCalendar $syncBooking): void
    {
        try {
            $syncBooking->handle($this->booking);
        } catch (CalendarSyncException $exception) {
            report($exception);
        }
    }
}
