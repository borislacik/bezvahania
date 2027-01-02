<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\CreateBooking;
use App\Enums\TimeSlot;
use App\Exceptions\SlotUnavailableException;
use App\Http\Requests\BookingPriceRequest;
use App\Http\Requests\StoreBookingRequest;
use App\Jobs\NotifyPhonesAboutBooking;
use App\Models\Booking;
use App\Models\Course;
use App\Models\Page;
use App\Support\Availability;
use App\Support\BookingCalendar;
use App\Support\BundlePricing;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Number;

class BookingController extends Controller
{
    public function create(Request $request): View
    {
        $courses = Course::query()->active()->get();
        $selectedCourse = $courses->firstWhere('slug', $request->query('workshop')) ?? $courses->firstWhere('is_featured', true) ?? $courses->first();

        $availability = new Availability;

        return view('pages.booking.create', [
            'seo' => Seo::forPage(Page::forKey('booking')),
            'months' => $availability->months(),
            'firstDay' => $availability->firstBookableDay(),
            'lastDay' => $availability->lastBookableDay(),
            'leadDays' => (int) today()->diffInDays($availability->firstBookableDay()),
            'courses' => $courses,
            'selectedCourse' => $selectedCourse,
            'slots' => TimeSlot::cases(),
        ]);
    }

    /**
     * Bundle prices for the contact typed in the booking form, so the customer sees them before sending.
     * Returns only formatted prices (no booking details); rate limited (AppServiceProvider).
     */
    public function price(BookingPriceRequest $request, BundlePricing $bundlePricing): JsonResponse
    {
        $discounts = $bundlePricing->discountsFor($request->contactEmail(), $request->contactPhone());

        return response()->json([
            'prices' => array_map(fn (float $price): string => Number::currency($price, 'EUR', 'sk', 0), $discounts),
        ]);
    }

    public function store(StoreBookingRequest $request, CreateBooking $createBooking): RedirectResponse
    {
        try {
            $booking = $createBooking->handle($request->bookingData());
        } catch (SlotUnavailableException $exception) {
            return back()->withInput()->withErrors(['date' => $exception->getMessage()]);
        }

        NotifyPhonesAboutBooking::dispatch($booking);

        return redirect()->to(URL::temporarySignedRoute('booking.show', now()->addDays(7), ['booking' => $booking->reference]));
    }

    /**
     * The booked workshop as an .ics calendar event (signed link from the confirmation page).
     */
    public function calendar(Booking $booking): Response
    {
        $booking->load('course');

        return response(BookingCalendar::ics($booking), 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.BookingCalendar::filename($booking).'"',
        ]);
    }

    public function show(Booking $booking): View
    {
        $booking->load('course');

        $seo = Seo::forPage(Page::forKey('booking'));
        $seo->noIndex = true;

        return view('pages.booking.show', ['seo' => $seo, 'booking' => $booking]);
    }
}
