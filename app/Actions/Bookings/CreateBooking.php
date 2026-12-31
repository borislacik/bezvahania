<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Enums\TimeSlot;
use App\Exceptions\SlotUnavailableException;
use App\Jobs\UpdateGoogleCalendar;
use App\Mail\BookingConfirmedMail;
use App\Mail\NewBookingAdminMail;
use App\Models\Booking;
use App\Models\Course;
use App\Models\Setting;
use App\Support\Availability;
use App\Support\BundlePricing;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Creates a confirmed booking for a whole slot. Used by the public booking form and by the admin.
 *
 * A booking of the second bundled course by the same contact gets the bundle price (BundlePricing).
 *
 * Double booking is prevented by the unique `active_slot` index; the availability check before
 * the insert only produces a friendly error in the common case.
 */
final class CreateBooking
{
    public const CONSENT_VERSION = '2026-11-28';

    public function __construct(private readonly BundlePricing $bundlePricing) {}

    /**
     * @param  array{course_id: int, date: string, time_slot: string, contact_name: string, email: string, phone: string, address: string, billing_address?: string|null, participants: int, note?: string|null}  $data
     *
     * @throws SlotUnavailableException
     */
    public function handle(array $data, bool $checkWindow = true, bool $notify = true): Booking
    {
        $course = Course::query()->findOrFail($data['course_id']);
        $date = Carbon::parse($data['date'])->startOfDay();
        $slot = TimeSlot::from($data['time_slot']);

        if ($checkWindow && ! (new Availability)->isBookable($date, $slot)) {
            throw new SlotUnavailableException;
        }

        $bundlePartner = $this->bundlePricing->findPartnerBooking($course, $data['email'], $data['phone']);
        $price = $bundlePartner !== null ? $this->bundlePricing->discountedPrice($course) : (float) $course->price;

        try {
            $booking = DB::transaction(fn (): Booking => Booking::query()->create([
                'course_id' => $course->id,
                'date' => $date,
                'time_slot' => $slot,
                'status' => BookingStatus::Confirmed,
                'contact_name' => $data['contact_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'address' => $data['address'],
                'billing_address' => $data['billing_address'] ?? null,
                'participants' => $data['participants'],
                'note' => $data['note'] ?? null,
                'price' => $price,
                'bundle_booking_id' => $bundlePartner?->id,
                'consent_at' => now(),
                'consent_version' => self::CONSENT_VERSION,
            ]));
        } catch (UniqueConstraintViolationException) {
            throw new SlotUnavailableException;
        }

        if ($notify) {
            Mail::to($booking->email)->queue(new BookingConfirmedMail($booking));
            Mail::to(Setting::get('notification_email'))->queue(new NewBookingAdminMail($booking));
        }

        UpdateGoogleCalendar::dispatch($booking);

        return $booking;
    }
}
