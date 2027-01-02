<?php

use App\Enums\TimeSlot;
use App\Filament\Mobile\Auth\Login;
use App\Filament\Mobile\MobilePanel;
use App\Filament\Mobile\Pages\Availability;
use App\Filament\Pages\Settings;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Resources\ContactMessages\Pages\ManageContactMessages;
use App\Filament\Widgets\UpcomingBookings;
use App\Models\BlockedDay;
use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\PushSubscription;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

const PHONE = 'http://admin.bezvahania.localhost/app';

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-23 10:00'));
});

function useMobilePanel(): void
{
    actingAsAdmin();
    Filament::setCurrentPanel(MobilePanel::ID);
}

it('requires a login and exists only on the admin domain', function () {
    $this->get(PHONE)->assertRedirect(PHONE.'/login');
    $this->get(PHONE.'/login')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('http://bezvahania.localhost/app')->assertNotFound();
});

it('shows the four sections and nothing from the rest of the administration', function () {
    actingAsAdmin();

    $response = $this->get(PHONE)->assertOk()->assertSee(route('mobile.manifest'));
    foreach (['dashboard', 'bookings', 'availability', 'messages'] as $section) {
        $response->assertSee(__("mobile.navigation.{$section}"));
    }

    foreach (['bookings', 'bookings/create', 'availability', 'contact-messages'] as $path) {
        $this->get(PHONE.'/'.$path)->assertOk();
    }
    foreach (['courses', 'pages', 'settings'] as $path) {
        $this->get(PHONE.'/'.$path)->assertNotFound();
    }
});

it('can be installed and has a page for a lost connection', function () {
    $manifest = $this->get(PHONE.'/manifest')->assertOk()->assertHeader('Content-Type', 'application/manifest+json')->json();

    expect($manifest)->toMatchArray(['start_url' => '/app', 'scope' => '/app', 'display' => 'standalone']);
    foreach ($manifest['icons'] as $icon) {
        [$width, $height] = (array) getimagesize(public_path((string) parse_url($icon['src'], PHP_URL_PATH)));
        expect("{$width}x{$height}")->toBe($icon['sizes']);
    }

    $this->get(PHONE.'/sw')->assertOk()->assertHeader('Service-Worker-Allowed', '/app')->assertSee('notificationclick', false);
    $this->get(PHONE.'/offline')->assertOk()->assertSee(__('mobile.offline.title'));
});

it('lists bookings as cards, the morning before the afternoon', function () {
    useMobilePanel();
    $afternoon = Booking::factory()->create(['date' => '2026-12-01', 'time_slot' => TimeSlot::Afternoon]);
    $morning = Booking::factory()->create(['date' => '2026-12-01', 'time_slot' => TimeSlot::Morning, 'contact_name' => 'Jana Nováková', 'participants' => 3]);

    Livewire::test(UpcomingBookings::class)->assertCanSeeTableRecords([$morning, $afternoon], inOrder: true);
    Livewire::test(ListBookings::class)
        ->assertCanSeeTableRecords([$morning, $afternoon])
        ->assertSee('Jana Nováková · 3 osoby')
        ->assertActionHidden('export');
});

it('offers calling and navigation on a booking next to the usual actions', function () {
    useMobilePanel();
    $booking = Booking::factory()->create(['date' => '2026-12-01', 'phone' => '+421 900 123 456', 'address' => 'Hlavná 1, Žilina']);

    Livewire::test(ViewBooking::class, ['record' => $booking->reference])
        ->assertActionHasUrl('call', 'tel:+421900123456')
        ->assertActionHasUrl('navigate', 'https://www.google.com/maps/dir/?api=1&destination=Hlavn%C3%A1%201%2C%20%C5%BDilina')
        ->assertActionVisible('cancel')
        ->assertActionVisible('remind');
});

it('shows messages as cards', function () {
    useMobilePanel();
    $message = ContactMessage::factory()->create(['phone' => '+421 900 123 456']);

    Livewire::test(ManageContactMessages::class)->assertCanSeeTableRecords([$message])->assertSee($message->name);
});

it('blocks a part of the day after tapping the day', function () {
    useMobilePanel();
    $booking = Booking::factory()->create(['date' => '2026-12-02', 'time_slot' => TimeSlot::Morning]);

    Livewire::test(Availability::class)
        ->assertSee('Pondelok 23. 11. 2026')
        ->call('select', '2026-11-30')
        ->assertSee('Pondelok 30. 11. 2026')
        ->call('toggleSlot', '2026-11-30', 'morning')
        ->assertSee(__('mobile.availability.unblock'))
        ->call('nextMonth')
        ->assertSet('selected', null)
        ->call('select', '2026-12-02')
        ->assertSee($booking->contact_name)
        ->assertDontSee(__('admin.availability.block_day'))
        ->call('previousMonth')
        ->assertSee('November 2026');

    expect(BlockedDay::query()->pluck('slot')->all())->toBe(['morning']);
});

it('always remembers the phone after the login', function () {
    Filament::setCurrentPanel(MobilePanel::ID);
    $user = User::factory()->create(['password' => 'tajne-heslo-123', 'remember_token' => null]);

    Livewire::test(Login::class)
        ->fillForm(['email' => $user->email, 'password' => 'tajne-heslo-123'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    $this->assertAuthenticatedAs($user);
    expect($user->refresh()->remember_token)->not->toBeNull();
});

/** The cookie a browser gets after a login with "remember me". */
function rememberCookie(User $user): array
{
    $guard = Filament::auth();

    return [$guard->getRecallerName() => $user->id.'|'.$user->getRememberToken().'|'.$guard->hashPasswordForCookie($user->getAuthPassword())];
}

it('renews the cookie, so the phone stays signed in', function () {
    Filament::setCurrentPanel(MobilePanel::ID);
    $cookie = rememberCookie(User::factory()->create());
    $name = (string) array_key_first($cookie);

    $response = $this->withCookies($cookie)->get(PHONE)->assertOk()->assertCookie($name, $cookie[$name]);

    expect($response->getCookie($name)?->getExpiresTime())->toBe(now()->addDays(400)->getTimestamp());
});

it('signs the phone out from the computer', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    Filament::setCurrentPanel('admin');
    $cookie = rememberCookie($user);
    PushSubscription::factory()->for($user)->create();
    DB::table('sessions')->insert(['id' => 'phone', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp]);

    Livewire::test(Settings::class)->callAction('sign_out_phone')->assertNotified(__('mobile.sign_out.done'));

    expect(DB::table('sessions')->where('id', 'phone')->exists())->toBeFalse()
        ->and(PushSubscription::query()->count())->toBe(0);

    auth()->forgetGuards();
    $this->flushSession();
    $this->withCookies($cookie)->get(PHONE)->assertRedirect(PHONE.'/login');
});

it('keeps the phone signed in after signing out on the computer', function () {
    $user = User::factory()->create();
    $token = $user->remember_token;

    $this->actingAs($user)->post('http://admin.bezvahania.localhost/logout')->assertRedirect();

    $this->assertGuest();
    expect($user->refresh()->remember_token)->toBe($token);
});
