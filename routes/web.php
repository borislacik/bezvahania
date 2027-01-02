<?php

use App\Http\Controllers\Admin\MobileAppController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\WorkshopController;
use App\Support\HomeSections;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website (APP_DOMAIN)
|--------------------------------------------------------------------------
|
| All public routes are bound to the public domain, the admin lives on ADMIN_DOMAIN
| (app/Providers/Filament/AdminPanelProvider.php). Route names stay stable so a /{locale}
| prefix can be added later without breaking Slovak URLs.
|
| The website is a one-pager (home page sections, App\Support\HomeSections) plus the booking page,
| workshop detail pages and legal pages. Former separate pages redirect to their home page section.
|
*/

Route::domain(config('app.domain'))->group(function (): void {
    Route::get('/', [PageController::class, 'home'])->name('home');

    Route::get('/workshopy/{course:slug}', [WorkshopController::class, 'show'])->name('workshops.show');

    Route::get('/rezervacia', [BookingController::class, 'create'])->name('booking.create');
    Route::post('/rezervacia', [BookingController::class, 'store'])
        ->middleware('throttle:bookings')
        ->name('booking.store');
    Route::post('/rezervacia/cena', [BookingController::class, 'price'])
        ->middleware('throttle:booking-price')
        ->name('booking.price');
    Route::get('/rezervacia/{booking:reference}/kalendar.ics', [BookingController::class, 'calendar'])
        ->middleware('signed')
        ->name('booking.calendar');
    Route::get('/rezervacia/{booking:reference}', [BookingController::class, 'show'])
        ->middleware('signed')
        ->name('booking.show');

    Route::post('/kontakt', [ContactController::class, 'store'])
        ->middleware('throttle:contact')
        ->name('contact.store');

    Route::get('/ochrana-osobnych-udajov', [PageController::class, 'legal'])->defaults('key', 'privacy')->name('legal.privacy');
    Route::get('/obchodne-podmienky', [PageController::class, 'legal'])->defaults('key', 'terms')->name('legal.terms');
    Route::get('/storno-podmienky', [PageController::class, 'legal'])->defaults('key', 'cancellation')->name('legal.cancellation');
    Route::get('/odstupenie-od-zmluvy', [PageController::class, 'legal'])->defaults('key', 'withdrawal')->name('legal.withdrawal');

    Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
    Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

    // Former separate pages (until 24. 11. 2026) → sections of the home page. GET only: POST /kontakt
    // is the contact form (Route::redirect would register ANY and override it).
    foreach (HomeSections::FORMER_PAGES as $path => $section) {
        Route::get($path, fn () => redirect('/#'.$section, 301));
    }

    // Former legal pages (until 25. 11. 2026): terms renamed, cookies merged into the privacy page.
    Route::get('/podmienky-rezervacie', fn () => redirect()->route('legal.terms', status: 301));
    Route::get('/cookies', fn () => redirect()->route('legal.privacy', status: 301));
});

// Files of the installable phone admin; its pages are in app/Providers/Filament/MobilePanelProvider.php.
Route::domain(config('app.admin_domain'))->prefix('app')->name('mobile.')->group(function (): void {
    Route::get('/manifest', [MobileAppController::class, 'manifest'])->name('manifest');
    Route::get('/sw', [MobileAppController::class, 'serviceWorker'])->name('service-worker');
    Route::get('/offline', [MobileAppController::class, 'offline'])->name('offline');
});
