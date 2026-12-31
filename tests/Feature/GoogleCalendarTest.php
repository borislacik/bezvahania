<?php

use App\Actions\Bookings\CancelBooking;
use App\Actions\Bookings\CreateBooking;
use App\Enums\TimeSlot;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Models\Booking;
use App\Models\Course;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-23 10:00'));
    Mail::fake();
    Http::preventStrayRequests();

    openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048]), $privateKey);
    config([
        'services.google_calendar.id' => 'workshops@group.calendar.google.com',
        'services.google_calendar.credentials' => base64_encode((string) json_encode(['client_email' => 'web@test.iam.gserviceaccount.com', 'private_key' => $privateKey])),
    ]);
    $this->course = Course::factory()->create(['name' => 'Prvá pomoc doma', 'duration_minutes' => 120]);
});

/**
 * Google answers the token request, then the given responses to event requests.
 */
function fakeGoogle(mixed ...$eventResponses): void
{
    $events = Http::sequence();
    foreach ($eventResponses as $response) {
        $events->pushResponse($response);
    }
    Http::fake(['oauth2.googleapis.com/*' => Http::response(['access_token' => 'test-token']), 'www.googleapis.com/*' => $events]);
}

function createCalendarBooking(): Booking
{
    return app(CreateBooking::class)->handle([
        'course_id' => test()->course->id,
        'date' => '2026-12-02',
        'time_slot' => TimeSlot::Morning->value,
        'contact_name' => 'Peter Novák',
        'email' => 'peter@example.com',
        'phone' => '0900 123 456',
        'address' => 'Hlavná 1, Bratislava',
        'participants' => 3,
        'note' => 'Zvoniť dvakrát',
    ]);
}

it('blocks the time of a new booking without any personal data', function () {
    fakeGoogle(Http::response(['id' => 'x']));

    $booking = createCalendarBooking();

    Http::assertSent(function (Request $request): bool {
        if (! str_contains($request->url(), '/events')) {
            return false;
        }

        expect($request->method())->toBe('POST')
            ->and($request->hasHeader('Authorization', 'Bearer test-token'))->toBeTrue()
            ->and($request->url())->toContain('/workshops%40group.calendar.google.com/events')
            ->and($request['id'])->toMatch('/^[0-9a-v]{5,1024}$/')
            ->and(collect($request->data())->except('id')->all())->toBe([
                'status' => 'confirmed',
                'summary' => 'Workshop: Prvá pomoc doma',
                'start' => ['dateTime' => '2026-12-02T09:00:00+01:00', 'timeZone' => 'Europe/Bratislava'],
                'end' => ['dateTime' => '2026-12-02T11:00:00+01:00', 'timeZone' => 'Europe/Bratislava'],
                'visibility' => 'private',
                'transparency' => 'opaque',
            ]);

        return true;
    });
    expect($booking->refresh()->calendar_synced_at)->not->toBeNull();
});

it('frees the time after a cancellation, even when the event is already gone', function (int $status) {
    fakeGoogle(Http::response(status: $status));
    $booking = Booking::factory()->for($this->course)->create(['date' => '2026-12-02', 'calendar_synced_at' => now()]);

    app(CancelBooking::class)->handle($booking);

    Http::assertSent(fn (Request $request): bool => $request->method() === 'DELETE');
    expect($booking->refresh()->calendar_synced_at)->toBeNull();
})->with([204, 404, 410]);

it('restores an event that already exists instead of adding a second one', function () {
    fakeGoogle(Http::response(status: 409), Http::response(['id' => 'x']));

    $booking = createCalendarBooking();

    Http::assertSent(fn (Request $request): bool => $request->method() === 'PUT' && str_ends_with($request->url(), '/events/'.$request['id']));
    expect($booking->refresh()->calendar_synced_at)->not->toBeNull();
});

it('keeps the booking when Google fails and lets the admin repeat it', function () {
    fakeGoogle(Http::response(['error' => ['status' => 'PERMISSION_DENIED']], 403), Http::response(['id' => 'x']));
    $booking = createCalendarBooking();
    expect($booking->refresh()->calendar_synced_at)->toBeNull();

    actingAsAdmin();
    Livewire::test(ListBookings::class)->assertSee(__('admin.fields.calendar_mismatch'));
    Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
        ->assertSee(__('admin.fields.calendar_no'))
        ->callAction('sync_calendar')
        ->assertNotified(__('admin.actions.calendar_updated'))
        ->assertActionHidden('sync_calendar');

    expect($booking->refresh()->calendar_synced_at)->not->toBeNull();
});

it('tells the admin when the repeated attempt fails too', function () {
    Http::fake(['oauth2.googleapis.com/*' => fn () => throw new ConnectionException('offline')]);
    $booking = Booking::factory()->create(['date' => '2026-12-02']);
    actingAsAdmin();

    Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
        ->callAction('sync_calendar')
        ->assertNotified(__('admin.actions.calendar_failed'));
});

it('does nothing and shows nothing when the calendar is not set up', function () {
    config(['services.google_calendar.id' => null]);

    $booking = createCalendarBooking();

    Http::assertNothingSent();
    actingAsAdmin();
    Livewire::test(ViewBooking::class, ['record' => $booking->getRouteKey()])
        ->assertActionHidden('sync_calendar')
        ->assertDontSee(__('admin.fields.calendar'));
    $this->artisan('app:sync-calendar')->assertFailed();
});

it('adds only missing upcoming bookings with the command', function () {
    fakeGoogle(Http::response(['items' => []]), Http::response(['id' => 'x']));
    $missing = Booking::factory()->create(['date' => '2026-12-02']);
    $past = Booking::factory()->create(['date' => '2026-11-20']);
    Booking::factory()->create(['date' => '2026-12-03', 'calendar_synced_at' => now()]);
    Booking::factory()->cancelled()->create(['date' => '2026-12-04']);

    $this->artisan('app:sync-calendar')->expectsOutputToContain('Počet doplnených zmien: 1.')->assertSuccessful();

    expect($missing->refresh()->calendar_synced_at)->not->toBeNull()
        ->and($past->refresh()->calendar_synced_at)->toBeNull();
});

it('reports a wrong key or missing access without revealing it', function () {
    fakeGoogle(Http::response(['error' => ['errors' => [['reason' => 'notFound']]]], 404));
    $this->artisan('app:sync-calendar')->expectsOutputToContain('HTTP 404 (notFound)')->assertFailed();

    config(['services.google_calendar.credentials' => 'nonsense']);
    $this->artisan('app:sync-calendar')->expectsOutputToContain('service account key is not valid')->assertFailed();
});
