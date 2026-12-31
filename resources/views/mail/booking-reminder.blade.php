<x-mail::message>
# {{ __('mail.booking_reminder.heading') }}

{{ __('mail.greeting', ['name' => $booking->contact_name]) }}

{{ __('mail.booking_reminder.intro') }}

@include('mail.partials.booking-panel')

{{ __('mail.booking_reminder.payment') }}

{{ __('mail.booking_reminder.contact', ['phone' => \App\Models\Setting::get('contact_phone'), 'email' => \App\Models\Setting::get('contact_email')]) }}

{{ __('mail.signature') }}<br>
{{ config('app.name') }}
</x-mail::message>
