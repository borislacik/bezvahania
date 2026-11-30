<?php

use App\Enums\TimeSlot;
use App\Mail\BookingConfirmedMail;
use App\Models\Booking;
use App\Models\Course;
use App\Support\BookingCalendar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-23 10:00'));
    $this->booking = Booking::factory()
        ->for(Course::factory()->create(['name' => 'KPR a záchrana života s AED']))
        ->create(['date' => '2026-12-05', 'time_slot' => TimeSlot::Morning, 'address' => 'Hlavná 1, Bratislava; 2. poschodie', 'participants' => 3]);
});

it('describes the booked workshop as an iCalendar event in UTC', function () {
    $ics = BookingCalendar::ics($this->booking);

    expect($ics)->toStartWith("BEGIN:VCALENDAR\r\n")
        ->toEndWith("END:VCALENDAR\r\n")
        ->toContain("UID:{$this->booking->reference}@bezvahania.localhost\r\n")
        ->toContain("DTSTART:20261205T080000Z\r\n")
        ->toContain("DTEND:20261205T120000Z\r\n")
        ->toContain('LOCATION:Hlavná 1\, Bratislava\; 2. poschodie')
        ->toContain(__('calendar.participants', ['count' => 3]))
        ->and(collect(explode("\r\n", $ics))->every(fn (string $line): bool => strlen($line) <= 75))->toBeTrue();

    $afternoon = $this->booking->replicate()->fill(['time_slot' => TimeSlot::Afternoon, 'date' => '2026-07-01']);
    expect(BookingCalendar::ics($afternoon))->toContain('DTSTART:20260701T130000Z')->toContain('DTEND:20260701T170000Z');
});

it('attaches the event to the confirmation e-mail', function () {
    $mail = new BookingConfirmedMail($this->booking);

    $mail->assertHasAttachedData(BookingCalendar::ics($this->booking), BookingCalendar::filename($this->booking), ['mime' => 'text/calendar; charset=UTF-8; method=PUBLISH']);
    expect($mail->render())->toContain(__('mail.booking_confirmed.calendar'));
});

it('lets the customer download the event from the confirmation page with a signed link only', function () {
    $this->get(route('booking.calendar', $this->booking))->assertForbidden();

    $this->get(URL::temporarySignedRoute('booking.show', now()->addDay(), $this->booking))
        ->assertOk()
        ->assertSee('data-testid="booking-calendar"', escape: false);

    $this->get(URL::temporarySignedRoute('booking.calendar', now()->addDay(), $this->booking))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=UTF-8')
        ->assertHeader('Content-Disposition', 'attachment; filename="'.BookingCalendar::filename($this->booking).'"');
});
