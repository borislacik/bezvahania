<?php

namespace App\Providers\Filament;

use App\Filament\Mobile\Auth\Login;
use App\Filament\Mobile\MobilePanel;
use App\Filament\Mobile\Pages\Availability;
use App\Filament\Mobile\Widgets\PhoneSetup;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Widgets\BookingStats;
use App\Filament\Widgets\UpcomingBookings;
use App\Http\Middleware\AddNoIndexHeader;
use App\Http\Middleware\KeepPhoneSignedIn;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * The phone version of the administration at ADMIN_DOMAIN/app, installable from Chrome (docs/adr/0010-mobile-admin-pwa.md).
 * It only leaves things out; it is not a security boundary, the same account opens the full administration.
 */
class MobilePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id(MobilePanel::ID)
            ->domain(config('app.admin_domain'))
            ->path('app')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login(Login::class)
            ->multiFactorAuthentication(
                [AppAuthentication::make()->recoverable()],
                isRequired: (bool) config('auth.admin_mfa_required'),
            )
            ->brandName(__('mobile.short_name'))
            ->favicon(asset('favicon.png'))
            ->colors([
                'primary' => Color::hex('#e52320'),
                'gray' => Color::Slate,
            ])
            ->font('Work Sans')
            ->databaseNotifications(false)
            ->globalSearch(false)
            ->breadcrumbs(false)
            ->navigation(false)
            ->resources([BookingResource::class, ContactMessageResource::class])
            ->pages([Dashboard::class, Availability::class])
            ->widgets([PhoneSetup::class, UpcomingBookings::class, BookingStats::class])
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('filament.mobile.head'))
            ->renderHook(PanelsRenderHook::TOPBAR_START, fn (): View => view('filament.mobile.logo'))
            ->renderHook(PanelsRenderHook::LAYOUT_END, fn (): View => view('filament.mobile.navigation', ['items' => MobilePanel::navigation()]))
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            // See AdminPanelProvider: only the noindex header may be persistent.
            ->middleware([AddNoIndexHeader::class], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
                KeepPhoneSignedIn::class,
            ]);
    }
}
