<?php

namespace App\Actions\Bookings;

use App\Mail\BookingReminderMail;
use App\Models\Booking;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Reminds the customer of an upcoming workshop. Reminders are never sent automatically.
 */
final class SendBookingReminder
{
    /**
     * @throws TransportExceptionInterface when the e-mail could not be sent
     */
    public function handle(Booking $booking): Booking
    {
        if (! $booking->isRemindable()) {
            throw new InvalidArgumentException('Only upcoming confirmed bookings can be reminded.');
        }

        Mail::to($booking->email)->send(new BookingReminderMail($booking));

        $booking->update(['reminded_at' => now()]);

        return $booking;
    }
}
