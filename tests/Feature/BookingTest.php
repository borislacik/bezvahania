<?php

use App\Actions\Bookings\CancelBooking;
use App\Actions\Bookings\CreateBooking;
use App\Enums\BookingStatus;
use App\Enums\TimeSlot;
use App\Exceptions\SlotUnavailableException;
use App\Mail\BookingCancelledMail;
use App\Mail\BookingConfirmedMail;
use App\Mail\NewBookingAdminMail;
use App\Models\BlockedDay;
use App\Models\Booking;
use App\Models\Course;
use App\Support\BookingCalendar;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-23 10:00'));
    Mail::fake();
    $this->course = Course::factory()->create(['price' => 200]);
});

function bookingPayload(array $overrides = []): array
{
    return array_merge([
        'course_id' => test()->course->id,
        'date' => '2026-12-02',
        'time_slot' => 'morning',
        'contact_name' => 'Peter Novák',
        'email' => 'Peter@Example.com',
        'phone' => '+421 900 123 456',
        'address' => 'Hlavná 1, Bratislava',
        'participants' => 3,
        'note' => 'Máme malé dieťa.',
        'consent' => '1',
    ], $overrides);
}

it('shows the booking form with the calendar', function () {
    $this->get(route('booking.create'))
        ->assertOk()
        ->assertSee(__('booking.title'))
        ->assertSee('November 2026')
        ->assertSee('December 2026')
        ->assertSee($this->course->name)
        ->assertSee('data-date="2026-12-02"', escape: false)
        ->assertSee('data-status="available"', escape: false);
});

it('preselects the workshop from the query string', function () {
    $other = Course::factory()->create();

    $html = (string) $this->get(route('booking.create', ['workshop' => $other->slug]))->assertOk()->getContent();

    expect($html)->toMatch('/name="course_id"\s+value="'.$other->id.'"[^>]*checked/')
        ->not->toMatch('/name="course_id"\s+value="'.$this->course->id.'"[^>]*checked/');
});

it('creates a confirmed booking and queues both e-mails', function () {
    $response = $this->post(route('booking.store'), bookingPayload());

    $booking = Booking::query()->sole();

    expect($booking->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->time_slot)->toBe(TimeSlot::Morning)
        ->and($booking->date->toDateString())->toBe('2026-12-02')
        ->and($booking->email)->toBe('peter@example.com')
        ->and($booking->participants)->toBe(3)
        ->and((float) $booking->price)->toBe(200.0)
        ->and($booking->consent_at)->not->toBeNull()
        ->and($booking->consent_version)->toBe(CreateBooking::CONSENT_VERSION)
        ->and($booking->active_slot)->toBe('2026-12-02:morning')
        ->and($booking->reference)->toStartWith('BV-');

    $response->assertRedirect();
    expect($response->headers->get('Location'))->toContain('/rezervacia/'.$booking->reference)->toContain('signature=');

    Mail::assertQueued(BookingConfirmedMail::class, fn ($mail) => $mail->hasTo('peter@example.com') && $mail->hasReplyTo('info@bezvahania.sk'));
    Mail::assertQueued(NewBookingAdminMail::class, fn ($mail) => $mail->hasTo('info@bezvahania.sk'));
});

it('shows the confirmation page only with a valid signature', function () {
    $this->post(route('booking.store'), bookingPayload());
    $booking = Booking::query()->sole();

    $this->get(route('booking.show', $booking))->assertForbidden();

    $this->followingRedirects()
        ->post(route('booking.store'), bookingPayload(['date' => '2026-12-03']))
        ->assertOk()
        ->assertSee(__('booking.confirmation.title'))
        ->assertSee('Hlavná 1, Bratislava');
});

it('rejects a slot that is already booked', function () {
    Booking::factory()->create(['date' => '2026-12-02', 'time_slot' => TimeSlot::Morning]);

    $this->from(route('booking.create'))
        ->post(route('booking.store'), bookingPayload())
        ->assertRedirect(route('booking.create'))
        ->assertSessionHasErrors(['date' => __('booking.errors.slot_unavailable')]);

    expect(Booking::query()->count())->toBe(1);
    Mail::assertNothingQueued();
});

it('allows booking the other slot of the same day and a cancelled slot', function () {
    Booking::factory()->create(['date' => '2026-12-02', 'time_slot' => TimeSlot::Morning]);
    Booking::factory()->cancelled()->create(['date' => '2026-12-02', 'time_slot' => TimeSlot::Afternoon]);

    $this->post(route('booking.store'), bookingPayload(['time_slot' => 'afternoon']))->assertSessionHasNoErrors();

    expect(Booking::query()->whereNotNull('active_slot')->count())->toBe(2);
});

it('rejects blocked days, past days, days inside the lead time and days more than two months ahead', function (string $date) {
    BlockedDay::factory()->create(['date' => '2026-12-05']);

    $this->post(route('booking.store'), bookingPayload(['date' => $date]))
        ->assertSessionHasErrors('date');

    expect(Booking::query()->count())->toBe(0);
})->with(['blocked' => '2026-12-05', 'past' => '2026-11-20', 'today' => '2026-11-23', 'lead time' => '2026-11-24', 'too far' => '2027-01-23']);

it('never lets two bookings occupy the same slot', function () {
    Booking::factory()->create(['date' => '2026-12-02', 'time_slot' => TimeSlot::Morning]);

    // Simulates a race: the availability check is skipped, the unique index must still stop it.
    expect(fn () => app(CreateBooking::class)->handle([
        'course_id' => $this->course->id,
        'date' => '2026-12-02',
        'time_slot' => 'morning',
        'contact_name' => 'Druhý',
        'email' => 'druhy@example.com',
        'phone' => '0900 000 000',
        'address' => 'Ulica 2',
        'participants' => 2,
    ], checkWindow: false))->toThrow(SlotUnavailableException::class);

    expect(Booking::query()->count())->toBe(1);
});

it('validates the booking form', function (array $overrides, string $field) {
    $this->post(route('booking.store'), bookingPayload($overrides))->assertSessionHasErrors($field);
})->with([
    'missing name' => [['contact_name' => ''], 'contact_name'],
    'invalid email' => [['email' => 'nie-je-email'], 'email'],
    'invalid phone' => [['phone' => 'abc'], 'phone'],
    'missing address' => [['address' => ''], 'address'],
    'too many people' => [['participants' => 5], 'participants'],
    'no people' => [['participants' => 0], 'participants'],
    'unknown slot' => [['time_slot' => 'evening'], 'time_slot'],
    'bad date' => [['date' => '2. 12. 2026'], 'date'],
    'no consent' => [['consent' => null], 'consent'],
    'honeypot' => [['website' => 'spam'], 'website'],
]);

it('stores separate billing details when the customer asks for them', function () {
    $this->post(route('booking.store'), bookingPayload([
        'billing_different' => '1',
        'billing_address' => "  Firma s.r.o.\nObchodná 5, 811 01 Bratislava\nIČO 12345678  ",
    ]))->assertRedirect();

    $booking = Booking::query()->sole();
    expect($booking->billing_address)->toBe("Firma s.r.o.\nObchodná 5, 811 01 Bratislava\nIČO 12345678");

    Mail::assertQueued(BookingConfirmedMail::class, fn (BookingConfirmedMail $mail) => str_contains($mail->render(), 'Firma s.r.o.<br>Obchodná 5'));
    Mail::assertQueued(NewBookingAdminMail::class, fn (NewBookingAdminMail $mail) => str_contains($mail->render(), 'IČO 12345678'));
});

it('ignores billing details when the billing checkbox is not ticked', function () {
    $this->post(route('booking.store'), bookingPayload(['billing_address' => 'Firma s.r.o.']))->assertRedirect();

    expect(Booking::query()->sole()->billing_address)->toBeNull();
});

it('requires billing details when the billing checkbox is ticked', function () {
    $this->post(route('booking.store'), bookingPayload(['billing_different' => '1', 'billing_address' => '']))
        ->assertSessionHasErrors('billing_address');

    expect(Booking::query()->count())->toBe(0);
});

it('shows the billing details on the confirmation page only when given', function () {
    $this->followingRedirects()
        ->post(route('booking.store'), bookingPayload(['billing_different' => '1', 'billing_address' => 'Firma s.r.o.']))
        ->assertOk()
        ->assertSee('data-testid="billing-summary"', escape: false)
        ->assertSee('Firma s.r.o.');

    $this->followingRedirects()
        ->post(route('booking.store'), bookingPayload(['date' => '2026-12-03']))
        ->assertOk()
        ->assertDontSee('data-testid="billing-summary"', escape: false);
});

it('points to the cancellation terms in the form, the confirmation page and the e-mail', function () {
    $this->get(route('booking.create'))->assertOk()
        ->assertDontSee('data-testid="cancellation-note"', escape: false)
        ->assertSee('href="'.route('legal.cancellation').'"', escape: false)
        ->assertSee(__('booking.fields.consent_cancellation'));

    $this->followingRedirects()
        ->post(route('booking.store'), bookingPayload())
        ->assertOk()
        ->assertSee('7 a viac dní pred termínom je bez poplatku')
        ->assertSee('href="'.route('legal.cancellation').'"', escape: false);

    Mail::assertQueued(BookingConfirmedMail::class, function (BookingConfirmedMail $mail): bool {
        $html = $mail->render();

        return str_contains($html, 'menej ako 72 hodín pred termínom 40 %')
            && str_contains($html, 'href="'.route('legal.cancellation').'"');
    });
});

it('rejects inactive workshops', function () {
    $inactive = Course::factory()->inactive()->create();

    $this->post(route('booking.store'), bookingPayload(['course_id' => $inactive->id]))->assertSessionHasErrors('course_id');
});

it('rate limits the booking form', function () {
    foreach (range(1, 5) as $i) {
        $this->post(route('booking.store'), bookingPayload(['contact_name' => '']));
    }

    $this->post(route('booking.store'), bookingPayload())->assertTooManyRequests();
});

it('cancels a booking, frees the slot and informs the customer', function () {
    $booking = Booking::factory()->create(['date' => '2026-12-02', 'time_slot' => TimeSlot::Morning]);

    app(CancelBooking::class)->handle($booking, 'Choroba lektora');

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Cancelled)
        ->and($booking->active_slot)->toBeNull()
        ->and($booking->cancellation_reason)->toBe('Choroba lektora')
        ->and($booking->cancelled_at)->not->toBeNull();

    Mail::assertQueued(BookingCancelledMail::class, fn ($mail) => $mail->hasTo($booking->email));

    expect(fn () => app(CancelBooking::class)->handle($booking))->toThrow(InvalidArgumentException::class);
});

it('shows the time of a shorter workshop everywhere', function () {
    $course = Course::factory()->create(['duration_minutes' => 120]);
    $booking = Booking::factory()->for($course)->create(['date' => '2026-12-02', 'time_slot' => TimeSlot::Afternoon]);

    (new BookingConfirmedMail($booking))->assertSeeInHtml('15:00 – 17:00');
    (new BookingCancelledMail($booking))->assertSeeInHtml('15:00 – 17:00');
    (new NewBookingAdminMail($booking))->assertSeeInHtml('15:00 – 17:00')
        ->assertHasSubject(__('mail.new_booking_admin.subject', ['date' => '2. 12. 2026', 'slot' => 'Poobede (15:00 – 17:00)']));

    expect(BookingCalendar::ics($booking))->toContain('DTSTART:20261202T140000Z')->toContain('DTEND:20261202T160000Z');

    $this->get(URL::temporarySignedRoute('booking.show', now()->addDay(), $booking))->assertOk()->assertSee('15:00 – 17:00');
});

it('explains the booking rules with the current dates', function () {
    $this->get(route('booking.create'))
        ->assertOk()
        ->assertSee("Najskorší termín je o 2 dni, teda 25.\u{a0}11.\u{a0}2026.")
        ->assertSee("dnes teda do 22.\u{a0}1.\u{a0}2027.");
});

it('renders the booking e-mails in Slovak', function () {
    $booking = Booking::factory()->for($this->course)->create([
        'date' => '2026-12-02',
        'time_slot' => TimeSlot::Afternoon,
        'cancellation_reason' => 'Choroba',
    ]);

    (new BookingConfirmedMail($booking))->assertSeeInHtml($booking->reference)
        ->assertSeeInHtml('15:00 – 19:00')
        ->assertSeeInHtml(__('mail.booking_confirmed.heading'))
        ->assertHasSubject(__('mail.booking_confirmed.subject', ['reference' => $booking->reference]));

    (new NewBookingAdminMail($booking))->assertSeeInHtml($booking->phone)->assertSeeInHtml(e($booking->contact_name));

    $booking->update(['status' => BookingStatus::Cancelled]);
    (new BookingCancelledMail($booking))->assertSeeInHtml('Choroba')->assertSeeInHtml(__('mail.booking_cancelled.button'));
});

it('sends automatic e-mails from the booking address and takes replies on the contact address', function () {
    $booking = Booking::factory()->for($this->course)->create();

    expect(config('mail.from.address'))->toBe('rezervacie@bezvahania.sk');
    (new BookingConfirmedMail($booking))->assertHasReplyTo('info@bezvahania.sk')->assertSeeInHtml('+421 915 918 386')->assertSeeInHtml('info@bezvahania.sk');
    (new BookingCancelledMail($booking))->assertHasReplyTo('info@bezvahania.sk');
});

it('generates unique booking references', function () {
    $references = collect(range(1, 20))->map(fn () => Booking::newReference());

    expect($references->unique())->toHaveCount(20)
        ->and($references->first())->toMatch('/^BV-[A-Z0-9]{6}$/');
});

it('lets a single person book the workshop through a short number field', function () {
    $this->get(route('booking.create'))
        ->assertOk()
        ->assertSee('type="number"', escape: false)
        ->assertSee('name="participants"', escape: false)
        ->assertSee('min="1"', escape: false)
        ->assertSee('max="4"', escape: false);

    $this->post(route('booking.store'), bookingPayload(['participants' => 1]))->assertSessionHasNoErrors();

    expect(Booking::query()->sole()->participants)->toBe(1);
});

it('asks for the workshop before the day and the slot', function () {
    $this->get(route('booking.create'))
        ->assertOk()
        ->assertSeeInOrder([__('booking.steps.course'), __('booking.steps.date'), __('booking.steps.slot'), __('booking.steps.contact')]);
});
