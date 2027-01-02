<?php

use App\Enums\TimeSlot;
use App\Models\BlockedDay;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Carbon;

it('lets the admin use the phone app', function () {
    $this->travelTo(Carbon::parse('2026-11-23 10:00'));
    User::factory()->create(['email' => 'admin@example.com', 'password' => 'tajne-heslo-123']);
    Booking::factory()->create(['date' => '2026-12-01', 'time_slot' => TimeSlot::Morning, 'contact_name' => 'Jana Nováková']);

    visit('/app/login')
        ->withHost('admin.bezvahania.localhost')
        ->on()->mobile()
        ->type('[type="email"]', 'admin@example.com')
        ->type('[type="password"]', 'tajne-heslo-123')
        ->press(__('filament-panels::auth/pages/login.form.actions.authenticate.label'))
        ->assertSee('Jana Nováková')
        ->assertSee(__('mobile.setup.install'))
        ->assertNoJavaScriptErrors()
        ->click('nav a[href$="/app/availability"]')
        ->assertSee('Pondelok 23. 11. 2026')
        ->wait(1)
        ->click('[data-date="2026-11-30"]')
        ->assertSee('Pondelok 30. 11. 2026')
        ->press(__('admin.availability.block_day'))
        ->assertSee(__('admin.availability.unblock_day'))
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
        ->assertNoJavaScriptErrors();

    expect(BlockedDay::query()->whereDate('date', '2026-11-30')->exists())->toBeTrue();
});
