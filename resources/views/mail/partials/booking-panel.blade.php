<x-mail::panel>
**{{ __('booking.summary.reference') }}:** {{ $booking->reference }}<br>
**{{ __('booking.summary.course') }}:** {{ $booking->course->name }}<br>
**{{ __('booking.summary.date') }}:** {{ $booking->date->translatedFormat('l j. n. Y') }}, {{ $booking->timeRange() }}<br>
**{{ __('booking.summary.address') }}:** {{ $booking->address }}<br>
@if ($booking->billing_address)
**{{ __('booking.summary.billing_address') }}:** {!! preg_replace('/\R/', '<br>', e($booking->billing_address)) !!}<br>
@endif
**{{ __('booking.summary.participants') }}:** {{ $booking->participants }}<br>
**{{ __('booking.summary.price') }}:** {{ \Illuminate\Support\Number::currency((float) $booking->price, 'EUR', 'sk') }}@if ($booking->bundle_booking_id) ({{ __('booking.summary.bundle_price') }})@endif

</x-mail::panel>
