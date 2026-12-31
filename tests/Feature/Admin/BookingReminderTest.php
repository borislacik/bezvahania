<?php

use App\Actions\Bookings\SendBookingReminder;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Mail\BookingReminderMail;
use App\Models\Booking;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-23 10:00'));
    actingAsAdmin();
});

it('sends a reminder by hand and remembers when', function () {
    Mail::fake();
    $booking = Booking::factory()->create(['date' => '2026-12-01']);

    Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
        ->assertSee(__('admin.fields.reminded_never'))
        ->callAction('remind')
        ->assertNotified(__('admin.actions.reminded'))
        ->assertSee('23. 11. 2026 10:00');

    Mail::assertSent(BookingReminderMail::class, fn (BookingReminderMail $mail): bool => $mail->hasTo($booking->email));
    expect($booking->refresh()->reminded_at?->toDateTimeString())->toBe('2026-11-23 10:00:00');
});

it('warns that a reminder was already sent', function () {
    $booking = Booking::factory()->create(['date' => '2026-12-01', 'reminded_at' => '2026-11-22 09:30']);

    Livewire::test(ListBookings::class)
        ->mountTableAction('remind', $booking)
        ->assertMountedActionModalSee(__('admin.actions.remind_again', ['date' => '22. 11. 2026 09:30']));
});

it('offers no reminder for past or cancelled bookings', function (Booking $booking) {
    Mail::fake();

    Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])->assertActionHidden('remind');

    expect(fn () => app(SendBookingReminder::class)->handle($booking))->toThrow(InvalidArgumentException::class);
    Mail::assertNothingSent();
})->with([
    'past' => fn () => Booking::factory()->create(['date' => '2026-11-20']),
    'cancelled' => fn () => Booking::factory()->cancelled()->create(['date' => '2026-12-01']),
]);

it('tells the admin when the reminder could not be sent', function () {
    config(['mail.default' => 'sendmail', 'mail.mailers.sendmail.path' => '/bin/false -bs']);
    $booking = Booking::factory()->create(['date' => '2026-12-01']);

    Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
        ->callAction('remind')
        ->assertNotified(__('admin.actions.remind_failed'));

    expect($booking->refresh()->reminded_at)->toBeNull();
});
