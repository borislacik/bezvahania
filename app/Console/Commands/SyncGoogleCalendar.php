<?php

namespace App\Console\Commands;

use App\Actions\Bookings\SyncBookingToCalendar;
use App\Exceptions\CalendarSyncException;
use App\Models\Booking;
use App\Support\GoogleCalendar;
use Illuminate\Console\Command;

/**
 * Run once after connecting the calendar: verifies the access and adds bookings made earlier.
 */
class SyncGoogleCalendar extends Command
{
    protected $signature = 'app:sync-calendar';

    protected $description = 'Check the Google Calendar access and write missing upcoming bookings';

    public function handle(GoogleCalendar $calendar, SyncBookingToCalendar $syncBooking): int
    {
        if (! $calendar->isEnabled()) {
            $this->warn('Google Kalendár nie je nastavený.');

            return self::FAILURE;
        }

        try {
            $calendar->checkAccess();
            $bookings = Booking::query()->whereDate('date', '>=', today())->with('course')->get()
                ->filter(fn (Booking $booking): bool => $booking->needsCalendarSync());
            $bookings->each(fn (Booking $booking) => $syncBooking->handle($booking));
        } catch (CalendarSyncException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Google Kalendár je pripojený. Počet doplnených zmien: {$bookings->count()}.");

        return self::SUCCESS;
    }
}
