<?php

use App\Mail\BookingReminderMail;
use App\Models\Booking;
use App\Models\Course;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-23 10:00'));
    config(['queue.default' => 'deferred']);
});

function submitBooking(): TestResponse
{
    return test()->post(route('booking.store'), [
        'course_id' => Course::factory()->create()->id,
        'date' => '2026-12-02',
        'time_slot' => 'morning',
        'contact_name' => 'Peter Novák',
        'email' => 'peter@example.com',
        'phone' => '+421 900 123 456',
        'address' => 'Hlavná 1, Bratislava',
        'participants' => 3,
        'consent' => '1',
    ]);
}

it('sends both booking e-mails within the request, without a queue worker', function () {
    submitBooking()->assertRedirect();

    $recipients = Mail::mailer('array')->getSymfonyTransport()->messages()
        ->map(fn ($message): string => $message->getEnvelope()->getRecipients()[0]->getAddress());

    expect($recipients->all())->toBe(['peter@example.com', 'info@bezvahania.sk']);
    $this->assertDatabaseCount('jobs', 0);
});

it('keeps the booking when the mail program fails', function () {
    config(['mail.default' => 'sendmail', 'mail.mailers.sendmail.path' => '/bin/false -bs']);

    submitBooking()->assertRedirect()->assertSessionHasNoErrors();

    expect(Booking::query()->count())->toBe(1);
});

it('puts the date, address and contact into the reminder', function () {
    $booking = Booking::factory()->create(['date' => '2026-12-01', 'address' => 'Dlhá 5, Pezinok']);
    $mail = new BookingReminderMail($booking);

    $mail->assertHasSubject('Pripomienka workshopu prvej pomoci 1. 12. 2026');
    $mail->assertHasReplyTo('info@bezvahania.sk');
    $mail->assertSeeInHtml('1. 12. 2026');
    $mail->assertSeeInHtml('Dlhá 5, Pezinok');
    $mail->assertSeeInHtml($booking->reference);
    $mail->assertDontSeeInHtml('x-mail::');
});
