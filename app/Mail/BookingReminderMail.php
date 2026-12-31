<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\Setting;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sent only by hand from the admin. Not queued, so the operator sees at once whether it was sent.
 */
class BookingReminderMail extends Mailable
{
    use SerializesModels;

    public function __construct(public Booking $booking) {}

    public function envelope(): Envelope
    {
        // Sent from the automatic address (MAIL_FROM_ADDRESS); customer replies go to the contact e-mail.
        return new Envelope(replyTo: [new Address(Setting::get('contact_email'), (string) config('app.name'))], subject: __('mail.booking_reminder.subject', ['date' => $this->booking->date->format('j. n. Y')]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.booking-reminder');
    }
}
