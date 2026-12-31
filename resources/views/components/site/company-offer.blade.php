{{--
    Offer for companies: one workshop without a price or online booking. The button leads to the contact form and fills
    in an outline of the enquiry (contact-cta listens for "company-enquiry"); without JavaScript it is a plain link.
--}}
@php
    $facts = [
        'groups' => __('site.home.company.group'),
        'schedule' => __('site.home.company.duration'),
        'calendar_month' => __('site.home.company.terms'),
    ];
@endphp

<div
    id="{{ \App\Support\HomeSections::COMPANIES }}"
    class="bg-inverse-surface text-inverse-on-surface mt-8 grid scroll-mt-28 gap-8 rounded-2xl p-8 shadow-xl lg:mt-10 lg:grid-cols-[3fr_2fr] lg:items-center lg:gap-12 lg:p-12"
    data-testid="company-offer"
>
    <div class="flex flex-col gap-4">
        <span class="eyebrow bg-surface-container text-primary" data-testid="company-offer-badge">
            <x-site.icon name="apartment" class="size-4" />
            {{ __('site.home.company.eyebrow') }}
        </span>
        <h3 class="text-headline-xl-mobile lg:text-headline-xl font-bold">{{ __('site.home.company.title') }}</h3>
        <p class="text-body-md text-inverse-on-surface/80">{{ __('site.home.company.text') }}</p>
        <p class="text-body-md text-inverse-on-surface/80">{{ __('site.home.company.long_term') }}</p>
        <p class="text-body-sm text-inverse-on-surface/60">{{ __('site.home.company.note') }}</p>
    </div>
    <div class="flex flex-col gap-6">
        <ul class="flex flex-col gap-4">
            @foreach ($facts as $icon => $fact)
                <li class="text-body-md flex items-center gap-3 font-semibold">
                    <x-site.icon :name="$icon" class="text-inverse-primary size-6 shrink-0" />
                    {{ $fact }}
                </li>
            @endforeach
        </ul>
        <a
            href="#{{ \App\Support\ContactRedirect::FRAGMENT }}"
            class="btn-primary w-full"
            x-data
            @click="$dispatch('company-enquiry')"
            data-testid="company-offer-cta"
        >
            {{ __('site.home.company.cta') }}
            <x-site.icon name="arrow_forward" class="size-5" />
        </a>
    </div>
</div>
