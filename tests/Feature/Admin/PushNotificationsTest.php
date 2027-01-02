<?php

use App\Enums\TimeSlot;
use App\Filament\Mobile\MobilePanel;
use App\Filament\Mobile\Widgets\PhoneSetup;
use App\Jobs\NotifyPhonesAboutBooking;
use App\Jobs\NotifyPhonesAboutMessage;
use App\Models\Booking;
use App\Models\Course;
use App\Models\PushSubscription;
use App\Support\PushNotifications;
use Filament\Facades\Filament;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Minishlink\WebPush\VAPID;

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-23 10:00'));
});

/**
 * Turns notifications on with the given answers of the push service; returns the requests it received.
 */
function fakePushService(Response ...$responses): ArrayObject
{
    $keys = VAPID::createVapidKeys();
    config(['services.web_push' => ['public_key' => $keys['publicKey'], 'private_key' => $keys['privateKey']]]);

    $requests = new ArrayObject;
    $stack = HandlerStack::create(new MockHandler($responses));
    $stack->push(Middleware::history($requests));
    app()->instance(PushNotifications::class, new PushNotifications(new Client(['handler' => $stack])));

    return $requests;
}

it('notifies the phones about a booking from the website', function () {
    Queue::fake([NotifyPhonesAboutBooking::class]);
    $course = Course::factory()->create();

    $this->post(route('booking.store'), [
        'course_id' => $course->id,
        'date' => '2026-12-01',
        'time_slot' => 'morning',
        'contact_name' => 'Jana Nováková',
        'email' => 'jana@example.com',
        'phone' => '+421 900 123 456',
        'street' => 'Hlavná 1',
        'postal_code' => '811 01',
        'city' => 'Bratislava',
        'address' => 'Hlavná 1, 811 01 Bratislava',
        'consent' => '1',
        'participants' => 3,
    ])->assertSessionHasNoErrors();

    Queue::assertPushed(NotifyPhonesAboutBooking::class, 1);
});

it('notifies the phones about a message from the website without its content', function () {
    Mail::fake();
    $push = Mockery::mock(PushNotifications::class);
    $push->expects('send')->withArgs(fn ($phones, string $title, string $body, string $url): bool => [$title, $body, $url] === [
        'Nová správa z webu',
        'Ťuknite a prečítajte si ju.',
        'http://admin.bezvahania.localhost/app/contact-messages',
    ]);
    $this->app->instance(PushNotifications::class, $push);

    $this->post(route('contact.store'), [
        'name' => 'Jana Kováčová',
        'email' => 'jana@example.com',
        'message' => 'Dobrý deň, chceli by sme workshop pre firmu.',
    ])->assertSessionHas('status', __('contact.sent'));
});

it('sends an encrypted notification to every phone', function () {
    $requests = fakePushService(new Response(201), new Response(201));
    $phones = PushSubscription::factory()->count(2)->create();

    NotifyPhonesAboutBooking::dispatchSync(Booking::factory()->create());

    expect($requests)->toHaveCount(2);
    $request = $requests[0]['request'];
    expect((string) $request->getUri())->toBe($phones[0]->endpoint)
        ->and($request->getHeaderLine('Authorization'))->toStartWith('vapid t=')
        ->and($request->getHeaderLine('Content-Encoding'))->toBe('aes128gcm');
});

it('puts the date and the workshop into the notification, never personal data', function () {
    $booking = Booking::factory()->for(Course::factory()->state(['name' => 'KPR a AED', 'duration_minutes' => 120]))->create([
        'date' => '2026-12-01',
        'time_slot' => TimeSlot::Morning,
    ]);
    $push = Mockery::mock(PushNotifications::class);
    $push->expects('send')->withArgs(function ($phones, string $title, string $body, string $url) use ($booking): bool {
        expect($title)->toBe('Nová rezervácia')
            ->and($body)->toContain('1. 12.', '9:00 – 11:00', 'KPR a AED')
            ->not->toContain($booking->contact_name, $booking->phone, $booking->email, $booking->address)
            ->and($url)->toBe('http://admin.bezvahania.localhost/app/bookings/'.$booking->reference);

        return true;
    });

    (new NotifyPhonesAboutBooking($booking))->handle($push);
});

it('forgets phones that turned notifications off and logs other failures without the address', function () {
    Log::spy();
    fakePushService(new Response(410), new Response(500));
    [$gone, $failing] = PushSubscription::factory()->count(2)->create();

    NotifyPhonesAboutBooking::dispatchSync(Booking::factory()->create());

    expect(PushSubscription::query()->pluck('id')->all())->toBe([$failing->id]);
    Log::shouldHaveReceived('warning')->once()->with('Push notification was not accepted.', ['status' => 500]);
});

it('never fails the booking or the message when notifications break', function () {
    Exceptions::fake();
    $push = Mockery::mock(PushNotifications::class);
    $push->expects('send')->twice()->andThrow(new RuntimeException('broken'));

    (new NotifyPhonesAboutBooking(Booking::factory()->create()))->handle($push);
    (new NotifyPhonesAboutMessage)->handle($push);

    Exceptions::assertReportedCount(2);
});

it('sends nothing without the keys', function () {
    PushSubscription::factory()->create();

    expect(app(PushNotifications::class)->send(PushSubscription::all(), 'a', 'b', 'c'))->toBe(0);
});

it('turns notifications on and off for the phone', function () {
    actingAsAdmin();
    Filament::setCurrentPanel(MobilePanel::ID);
    $requests = fakePushService(new Response(201));
    $phone = PushSubscription::factory()->make();
    $subscription = ['endpoint' => $phone->endpoint, 'keys' => ['p256dh' => $phone->public_key, 'auth' => $phone->auth_token]];

    $widget = Livewire::test(PhoneSetup::class)
        ->call('subscribe', $subscription)
        ->call('subscribe', $subscription)
        ->assertHasNoErrors();
    expect(PushSubscription::query()->pluck('user_id')->all())->toBe([auth()->id()]);

    $widget->call('sendTest', $phone->endpoint)->assertNotNotified();
    expect($requests)->toHaveCount(1);

    $widget->call('unsubscribe', $phone->endpoint)->call('sendTest', $phone->endpoint)->assertNotified(__('mobile.setup.test_failed'));
    expect(PushSubscription::query()->count())->toBe(0);
});

it('accepts only a complete subscription with a secure address', function () {
    actingAsAdmin();
    Filament::setCurrentPanel(MobilePanel::ID);

    Livewire::test(PhoneSetup::class)
        ->call('subscribe', ['endpoint' => 'http://push.example.com/1', 'keys' => []])
        ->assertHasErrors(['endpoint', 'keys.p256dh', 'keys.auth']);

    expect(PushSubscription::query()->count())->toBe(0);
});
