<?php

namespace App\Http\Controllers\Admin;

use Filament\Auth\Http\Controllers\LogoutController as FilamentLogoutController;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Filament\Facades\Filament;
use Illuminate\Auth\SessionGuard;

/**
 * Signs out only this device. Laravel's logout() also invalidates "remember me" everywhere, so signing out on the
 * computer would sign out the phone as well (App\Actions\Admin\SignOutOtherDevices does that on purpose).
 */
class LogoutController extends FilamentLogoutController
{
    public function __invoke(): LogoutResponse
    {
        /** @var SessionGuard $guard */
        $guard = Filament::auth();
        $guard->logoutCurrentDevice();

        session()->invalidate();
        session()->regenerateToken();

        return app(LogoutResponse::class);
    }
}
