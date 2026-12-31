<x-mail::message>
# {{ __('mail.booking_confirmed.heading') }}

{{ __('mail.greeting', ['name' => $booking->contact_name]) }}

{{ __('mail.booking_confirmed.intro') }}

@include('mail.partials.booking-panel')

{{ __('mail.booking_confirmed.payment') }}

{{ __('mail.booking_confirmed.calendar') }}

{{ __('mail.booking_confirmed.change', ['email' => \App\Models\Setting::get('contact_email')]) }}

{{ __('mail.booking_confirmed.cancellation_terms', ['url' => route('legal.cancellation'), 'phone' => \App\Models\Setting::get('contact_phone')]) }}

@php($bundleOfferCourse = $booking->bundleCounterpart() === null ? $bundle->partnerCourse($booking->course) : null)
@if ($bundleOfferCourse)
{{ __('mail.booking_confirmed.bundle_offer', [
    'course' => $bundleOfferCourse->name,
    'price' => \Illuminate\Support\Number::currency((float) $bundle->discountedPrice($bundleOfferCourse), 'EUR', 'sk', 0),
    'total' => \Illuminate\Support\Number::currency($bundle->bundlePrice(), 'EUR', 'sk', 0),
    'url' => route('booking.create', ['workshop' => $bundleOfferCourse->slug]),
]) }}
@endif

{{ __('mail.signature') }}<br>
{{ config('app.name') }}
</x-mail::message>
