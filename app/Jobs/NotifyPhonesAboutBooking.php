<?php

namespace App\Jobs;

use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use App\Models\PushSubscription;
use App\Support\PushNotifications;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Runs after the response (QUEUE_CONNECTION=deferred). A failure never affects the booking; the admin gets an e-mail too.
 */
class NotifyPhonesAboutBooking implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    public function handle(PushNotifications $pushNotifications): void
    {
        try {
            $pushNotifications->send(
                PushSubscription::query()->get(),
                __('mobile.push.new_booking'),
                __('mobile.push.new_booking_body', [
                    'date' => $this->booking->date->translatedFormat('D j. n.'),
                    'time' => $this->booking->timeRange(),
                    'course' => $this->booking->course->name,
                ]),
                BookingResource::getUrl('view', ['record' => $this->booking], panel: 'mobile'),
            );
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
