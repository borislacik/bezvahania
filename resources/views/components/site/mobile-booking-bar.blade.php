{{--
    Phones and tablets: a booking button fixed at the bottom of the screen, shown once the visitor has scrolled past
    the top of the page (the hero has its own button). Not on the booking pages. A spacer keeps the end of the page
    (footer) from hiding behind it.
--}}
@unless (request()->routeIs('booking.*'))
    @php ($bookingUrl = route('booking.create', request()->route('course') instanceof \App\Models\Course ? ['workshop' => request()->route('course')->slug] : []))
    <div
        class="fixed inset-x-0 bottom-0 z-50 p-3 transition-transform duration-300 lg:hidden"
        x-data="{ shown: false }"
        x-init="
            const update = () => (shown = window.scrollY > 500);
            window.addEventListener('scroll', update, { passive: true });
            update();
        "
        :class="shown ? 'translate-y-0' : 'translate-y-full'"
        x-cloak
        data-testid="mobile-booking-bar"
    >
        <a href="{{ $bookingUrl }}#rezervacia" class="btn-primary w-full py-3.5 shadow-xl" :tabindex="shown ? 0 : -1">
            <x-site.icon name="calendar_month" class="size-5" />
            {{ __('site.nav.book') }}
        </a>
    </div>
    <div class="h-20 lg:hidden" aria-hidden="true"></div>
@endunless
