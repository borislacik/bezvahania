<x-layouts.public :seo="$seo">
    {{--
        DRAFT (not live): full-width hero photo fading to white behind the text. Only outside production with ?navrh=hero,
        the current hero below stays the default until the draft is approved.
    --}}
    @if (! app()->isProduction() && request()->query('navrh') === 'hero')
        <section
            class="relative w-full overflow-hidden pt-8 pb-16 lg:flex lg:min-h-[640px] lg:items-center lg:pt-14 lg:pb-20"
            data-testid="hero-full"
        >
            {{-- Mirrored so the instructor is on the right; replaced by the photographer's picture later. --}}
            <img
                src="{{ Vite::asset('resources/images/hero-cpr.webp') }}"
                alt="{{ __('site.home.hero_image_alt') }}"
                width="1376"
                height="768"
                fetchpriority="high"
                class="absolute inset-0 size-full -scale-x-100 object-cover object-top lg:inset-y-0 lg:right-0 lg:left-auto lg:h-full lg:w-auto lg:max-w-none"
            />
            {{-- Fades to white on the text side so the text stays readable (phones: almost white). --}}
            <div
                class="from-surface via-surface/90 to-surface/60 lg:via-surface/70 pointer-events-none absolute inset-0 bg-gradient-to-b lg:bg-gradient-to-r lg:from-40% lg:via-55% lg:to-transparent lg:to-75%"
                aria-hidden="true"
            ></div>

            <div class="container-page relative">
                <ul class="hidden flex-wrap items-center gap-2 pb-6 md:flex">
                    <li class="eyebrow bg-surface-container-lowest text-primary shadow-sm">
                        <x-site.icon name="verified" class="size-4" />
                        {{ __('site.home.pills.practice') }}
                    </li>
                    <li class="eyebrow bg-surface-container-lowest text-on-surface-variant shadow-sm">
                        <x-site.icon name="home_pin" class="text-primary size-4" />
                        {{ __('site.home.pills.home') }}
                    </li>
                    <li class="eyebrow bg-surface-container-lowest text-on-surface-variant shadow-sm">
                        <x-site.icon name="groups" class="text-tertiary size-4" />
                        {{ __('site.home.pills.group') }}
                    </li>
                </ul>

                <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:items-start">
                    <div class="flex flex-col gap-6 lg:col-span-7">
                        <div class="flex flex-col gap-3">
                            <span
                                class="font-heading text-label-md text-primary font-bold tracking-widest uppercase"
                                >{{ __('site.home.eyebrow') }}</span
                            >
                            <h1 class="text-display-hero-mobile lg:text-display-hero text-on-surface font-bold">
                                {{ __('site.home.title_start') }}
                                <span class="text-primary relative inline-block">
                                    {{ __('site.home.title_highlight') }}
                                    <svg class="text-primary-container absolute -bottom-2 -left-1.5 h-3.5 w-[calc(100%+0.75rem)]" preserveAspectRatio="none" viewBox="0 0 200 24" aria-hidden="true">
                                        <path fill="currentColor" d="M2 16C20 11 45 8 80 6.5 115 5 150 4.6 190 5c4 .1 7.5.8 7.6 2.2.1 1.6-2.4 2.5-5.2 3.1-3 .7-6 .9-9 1.2 4 .6 6.6 1.6 5.2 2.6-1.6 1.1-6 1.2-10 1.3-28 .7-56 1.9-84 4.2-21 1.7-42 3.7-62 6.4-3.6.5-7.6.6-9.6-.7-1.8-1.2-.9-3.4 1.2-4.4-1.8-.5-1.4-1.6.5-2z" />
                                        <path fill="currentColor" opacity=".6" d="M10 22.4c24-3.2 52-5.4 80-6.6 20-.9 40-1.3 58-1.4 1.3 0 1.4 1 .1 1.2-26 1.4-54 2.6-82 4.6-17 1.2-35 2.6-52 4.3-2.4.2-6.2-1.7-4.1-2.1z" />
                                        <path fill="currentColor" opacity=".5" d="M138 3.6c14-.7 30-1 46-.8 1.2 0 1.3.9.1 1.1-15 .6-30 1.2-44 1.5-1.5 0-3.4-1.6-2.1-1.8z" />
                                        <path fill="#fff" opacity=".35" d="M40 12.6c30-2.6 64-4 96-4.6.8 0 .8.6 0 .7-31 1-64 2.4-95 4.6-1.4.1-2.3-.6-1-.7zm36 3.2c22-1.6 46-2.6 70-3 .6 0 .6.5 0 .5-23 .7-47 1.8-70 3.2-.9 0-1.2-.6 0-.7z" />
                                    </svg>
                                </span>
                                {{ __('site.home.title_end') }}
                            </h1>
                        </div>
                        <p class="text-body-lg text-on-surface-variant max-w-2xl">{{ __('site.home.lead') }}</p>

                        <div class="flex flex-col items-stretch gap-4 pt-2 sm:flex-row sm:items-center">
                            <a href="{{ route('booking.create') }}" class="btn-primary text-headline-sm px-7 py-4">
                                {{ __('site.home.cta_book') }}
                                <x-site.icon name="calendar_month" class="size-5" />
                            </a>
                        </div>
                    </div>

                    {{-- Same place as the photo card of the current hero: the "Živý nácvik" badge and the ERC card. --}}
                    <div class="relative hidden lg:col-span-5 lg:mt-7 lg:block lg:h-[420px]">
                        <span
                            class="font-heading text-label-badge text-on-surface absolute top-4 left-4 inline-flex items-center gap-1.5 rounded-full bg-white/70 px-2.5 py-1 font-bold uppercase shadow-sm backdrop-blur-md"
                        >
                            <span class="relative flex size-2" aria-hidden="true">
                                <span
                                    class="bg-primary-container absolute inline-flex size-full animate-ping rounded-full opacity-60 motion-reduce:hidden"
                                ></span>
                                <span class="bg-primary-container relative inline-flex size-2 rounded-full"></span>
                            </span>
                            {{ __('site.home.hero_badge') }}
                        </span>
                        <div
                            class="absolute -bottom-6 -left-6 flex items-center gap-3 rounded-xl bg-white/70 p-4 shadow-xl backdrop-blur-md"
                        >
                            <span
                                class="bg-surface-container text-primary flex size-12 items-center justify-center rounded-lg"
                            >
                                <x-site.icon name="ecg_heart-filled" class="size-7" />
                            </span>
                            <span class="flex flex-col">
                                <span
                                    class="font-heading text-label-lg text-on-surface font-bold"
                                    >{{ __('site.home.hero_card_title') }}</span
                                >
                                <span
                                    class="text-body-sm text-on-surface-variant"
                                    >{{ __('site.home.hero_card_text') }}</span
                                >
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @else
        {{-- HERO --}}
        <section
            class="from-surface-container-low via-surface to-surface-container-lowest relative w-full overflow-hidden bg-gradient-to-b pt-8 pb-16 lg:pt-14"
        >
            <div
                class="bg-primary/5 pointer-events-none absolute -top-20 -right-20 size-96 rounded-full blur-3xl"
            ></div>
            <div
                class="bg-secondary-container/40 pointer-events-none absolute top-1/2 left-1/4 size-80 rounded-full blur-3xl"
            ></div>

            <div class="container-page relative">
                {{-- Hidden on phones so the heading starts right away. --}}
                <ul class="hidden flex-wrap items-center gap-2 pb-6 md:flex" data-testid="hero-pills">
                    <li class="eyebrow bg-surface-container-lowest text-primary shadow-sm">
                        <x-site.icon name="verified" class="size-4" />
                        {{ __('site.home.pills.practice') }}
                    </li>
                    <li class="eyebrow bg-surface-container-lowest text-on-surface-variant shadow-sm">
                        <x-site.icon name="home_pin" class="text-primary size-4" />
                        {{ __('site.home.pills.home') }}
                    </li>
                    <li class="eyebrow bg-surface-container-lowest text-on-surface-variant shadow-sm">
                        <x-site.icon name="groups" class="text-tertiary size-4" />
                        {{ __('site.home.pills.group') }}
                    </li>
                </ul>

                {{-- Desktop: the top of the main heading lines up with the top of the image (lg:mt-7 = eyebrow + gap). --}}
                <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:items-start">
                    <div class="flex flex-col gap-6 lg:col-span-7">
                        <div class="flex flex-col gap-3">
                            <span
                                class="font-heading text-label-md text-primary font-bold tracking-widest uppercase"
                                >{{ __('site.home.eyebrow') }}</span
                            >
                            <h1 class="text-display-hero-mobile lg:text-display-hero text-on-surface font-bold">
                                {{ __('site.home.title_start') }}
                                <span class="text-primary relative inline-block">
                                    {{ __('site.home.title_highlight') }}
                                    {{-- Brush stroke like the logo: thick in the middle, tapered and frayed at the ends. --}}
                                    <svg class="text-primary-container absolute -bottom-2 -left-1.5 h-3.5 w-[calc(100%+0.75rem)]" preserveAspectRatio="none" viewBox="0 0 200 24" aria-hidden="true" data-testid="hero-brush">
                                        <path fill="currentColor" d="M2 16C20 11 45 8 80 6.5 115 5 150 4.6 190 5c4 .1 7.5.8 7.6 2.2.1 1.6-2.4 2.5-5.2 3.1-3 .7-6 .9-9 1.2 4 .6 6.6 1.6 5.2 2.6-1.6 1.1-6 1.2-10 1.3-28 .7-56 1.9-84 4.2-21 1.7-42 3.7-62 6.4-3.6.5-7.6.6-9.6-.7-1.8-1.2-.9-3.4 1.2-4.4-1.8-.5-1.4-1.6.5-2z" />
                                        <path fill="currentColor" opacity=".6" d="M10 22.4c24-3.2 52-5.4 80-6.6 20-.9 40-1.3 58-1.4 1.3 0 1.4 1 .1 1.2-26 1.4-54 2.6-82 4.6-17 1.2-35 2.6-52 4.3-2.4.2-6.2-1.7-4.1-2.1z" />
                                        <path fill="currentColor" opacity=".5" d="M138 3.6c14-.7 30-1 46-.8 1.2 0 1.3.9.1 1.1-15 .6-30 1.2-44 1.5-1.5 0-3.4-1.6-2.1-1.8z" />
                                        <path fill="#fff" opacity=".35" d="M40 12.6c30-2.6 64-4 96-4.6.8 0 .8.6 0 .7-31 1-64 2.4-95 4.6-1.4.1-2.3-.6-1-.7zm36 3.2c22-1.6 46-2.6 70-3 .6 0 .6.5 0 .5-23 .7-47 1.8-70 3.2-.9 0-1.2-.6 0-.7z" />
                                    </svg>
                                </span>
                                {{ __('site.home.title_end') }}
                            </h1>
                        </div>
                        <p class="text-body-lg text-on-surface-variant max-w-2xl">{{ __('site.home.lead') }}</p>

                        <div class="flex flex-col items-stretch gap-4 pt-2 sm:flex-row sm:items-center">
                            <a href="{{ route('booking.create') }}" class="btn-primary text-headline-sm px-7 py-4">
                                {{ __('site.home.cta_book') }}
                                <x-site.icon name="calendar_month" class="size-5" />
                            </a>
                        </div>
                    </div>

                    <div class="relative lg:col-span-5 lg:mt-7">
                        <div class="relative mx-auto max-w-md lg:max-w-none">
                            <div class="bg-surface-container-highest relative overflow-hidden rounded-2xl shadow-xl">
                                <img
                                    src="{{ Vite::asset('resources/images/hero-cpr.webp') }}"
                                    alt="{{ __('site.home.hero_image_alt') }}"
                                    width="1376"
                                    height="768"
                                    fetchpriority="high"
                                    class="h-80 w-full object-cover lg:h-[420px]"
                                />
                                {{-- Decorative, intentionally quiet: red is reserved for the booking calls to action. --}}
                                <span
                                    class="font-heading text-label-badge text-on-surface absolute top-4 left-4 inline-flex items-center gap-1.5 rounded-full bg-white/70 px-2.5 py-1 font-bold uppercase shadow-sm backdrop-blur-md"
                                    data-testid="hero-badge"
                                >
                                    <span class="relative flex size-2" aria-hidden="true">
                                        <span
                                            class="bg-primary-container absolute inline-flex size-full animate-ping rounded-full opacity-60 motion-reduce:hidden"
                                        ></span>
                                        <span
                                            class="bg-primary-container relative inline-flex size-2 rounded-full"
                                        ></span>
                                    </span>
                                    {{ __('site.home.hero_badge') }}
                                </span>
                            </div>
                            <div
                                class="absolute -bottom-6 -left-6 hidden items-center gap-3 rounded-xl bg-white/70 p-4 shadow-xl backdrop-blur-md sm:flex"
                                data-testid="hero-erc-card"
                            >
                                <span
                                    class="bg-surface-container text-primary flex size-12 items-center justify-center rounded-lg"
                                >
                                    <x-site.icon name="ecg_heart-filled" class="size-7" />
                                </span>
                                <span class="flex flex-col">
                                    <span
                                        class="font-heading text-label-lg text-on-surface font-bold"
                                        >{{ __('site.home.hero_card_title') }}</span
                                    >
                                    <span
                                        class="text-body-sm text-on-surface-variant"
                                        >{{ __('site.home.hero_card_text') }}</span
                                    >
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- FACT STRIP + PILLARS + WORKSHOPS: the pillars light up while scrolling (components/site/pillars-scrolly) --}}
    <x-site.pillars-scrolly>
        {{-- FACT STRIP --}}
        <x-slot:before>
            <section class="bg-inverse-surface text-inverse-on-surface w-full py-6">
                <div class="container-page flex flex-col items-center justify-between gap-4 md:flex-row">
                    <div class="flex items-center gap-3">
                        <span
                            class="bg-primary-container text-on-primary flex size-10 shrink-0 items-center justify-center rounded-full"
                        >
                            <x-site.icon name="timer" class="size-[22px]" />
                        </span>
                        <div>
                            <p class="font-heading text-headline-sm font-bold">{{ __('site.home.fact_title') }}</p>
                            <p class="text-body-sm text-inverse-on-surface/80">{{ __('site.home.fact_text') }}</p>
                            <p class="text-label-md text-inverse-on-surface/60 mt-1" data-testid="fact-source">{{ __('site.home.fact_source') }}</p>
                        </div>
                    </div>
                    <p class="ecg-badge relative flex h-14 w-64 shrink-0 items-center justify-center">
                        {{-- Animated ECG trace behind the text (static with prefers-reduced-motion). --}}
                        <svg
                            class="ecg-line pointer-events-none absolute inset-0 h-full w-full"
                            viewBox="0 0 240 40"
                            preserveAspectRatio="none"
                            aria-hidden="true"
                        >
                            <path
                                class="ecg-line__base"
                                d="M0 29.5 C5.7 28.0 8.2 26.5 10.7 26.5 C12.6 26.5 14.2 27.7 15.7 29.5 L23.2 29.5 L25.9 33.0 L28.5 3.8 L31.4 36.7 L34.0 29.5 L44.1 29.5 C46.8 27.6 49.3 25.1 51.8 25.1 C54.0 25.1 55.5 27.1 57.0 29.5 L183 29.5 C185.7 28.0 188.2 26.5 190.7 26.5 C192.6 26.5 194.2 27.7 195.7 29.5 L203.2 29.5 L205.9 33.0 L208.5 3.8 L211.4 36.7 L214.0 29.5 L224.1 29.5 C226.8 27.6 229.3 25.1 231.8 25.1 C234.0 25.1 235.5 27.1 237.0 29.5 L240 29.5"
                            />
                            <path
                                class="ecg-line__pulse"
                                pathLength="100"
                                d="M0 29.5 C5.7 28.0 8.2 26.5 10.7 26.5 C12.6 26.5 14.2 27.7 15.7 29.5 L23.2 29.5 L25.9 33.0 L28.5 3.8 L31.4 36.7 L34.0 29.5 L44.1 29.5 C46.8 27.6 49.3 25.1 51.8 25.1 C54.0 25.1 55.5 27.1 57.0 29.5 L183 29.5 C185.7 28.0 188.2 26.5 190.7 26.5 C192.6 26.5 194.2 27.7 195.7 29.5 L203.2 29.5 L205.9 33.0 L208.5 3.8 L211.4 36.7 L214.0 29.5 L224.1 29.5 C226.8 27.6 229.3 25.1 231.8 25.1 C234.0 25.1 235.5 27.1 237.0 29.5 L240 29.5"
                            />
                        </svg>
                        <span
                            class="font-heading text-label-badge text-inverse-on-surface bg-inverse-surface relative rounded px-1.5 font-bold tracking-wider whitespace-nowrap uppercase"
                            >{{ __('site.home.fact_badge') }}</span
                        >
                    </p>
                </div>
            </section>
        </x-slot:before>

        <section class="section bg-surface" id="{{ \App\Support\HomeSections::WORKSHOPS }}">
            <div class="container-page">
                <x-site.section-heading
                    icon="school"
                    :eyebrow="__('site.home.workshops_eyebrow')"
                    :title="__('site.home.workshops_title')"
                    :lead="__('site.home.workshops_lead')"
                />
                {{-- No row gap: a subgrid card would inherit it between its own rows (empty bundle row on phones). --}}
                <div class="grid grid-cols-1 gap-x-8 lg:grid-cols-3">
                    @foreach ($courses as $course)
                        <x-site.course-card :course="$course" />
                    @endforeach
                </div>
            </div>
        </section>
    </x-site.pillars-scrolly>

    {{-- INSTRUCTOR --}}
    @if ($instructor)
        <section class="section bg-surface-container-low" id="{{ \App\Support\HomeSections::INSTRUCTOR }}">
            <div class="container-page">
                <x-site.instructor :member="$instructor" />
            </div>
        </section>
    @endif

    {{--
        FAQ + TESTIMONIALS. Desktop: FAQ on the left (2/3), testimonials on the right (1/3, two at a time, rotating
        when there are more). Mobile: the FAQ first, then the testimonials.
    --}}
    @if ($faqs->isNotEmpty() || $testimonials->isNotEmpty())
        @php ($both = $faqs->isNotEmpty() && $testimonials->isNotEmpty())
        <section class="section bg-surface">
            <div @class (['container-page grid grid-cols-1 gap-x-12', 'lg:grid-cols-3' => $both])>
                @if ($testimonials->isNotEmpty())
                    <div id="skusenosti" @class (['order-3', 'lg:col-start-3 lg:row-start-1' => $both])>
                        <x-site.section-heading
                            icon="reviews"
                            :eyebrow="__('site.home.testimonials_eyebrow')"
                            :title="__('site.home.testimonials_title')"
                            :align="$both ? 'responsive' : 'center'"
                            :compact="$both"
                        />
                    </div>
                    <div @class (['order-4', 'lg:col-start-3 lg:row-start-2' => $both])>
                        <x-site.testimonials :testimonials="$testimonials" :stacked="$both" />
                    </div>
                @endif

                @if ($faqs->isNotEmpty())
                    <div
                        id="{{ \App\Support\HomeSections::FAQ }}"
                        @class (['order-1', 'lg:col-span-2 lg:col-start-1 lg:row-start-1 lg:self-end' => $both])
                    >
                        <x-site.section-heading
                            icon="help"
                            :eyebrow="__('site.home.faq_eyebrow')"
                            :title="__('site.home.faq_title')"
                            :align="$both ? 'responsive' : 'center'"
                        />
                    </div>
                    <div @class (['order-2', 'mb-16 lg:col-span-2 lg:col-start-1 lg:row-start-2 lg:mb-0' => $both])>
                        <x-site.faq-list :faqs="$faqs" @class(['lg:max-w-none' => $both]) />
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- CONTACT --}}
    <x-site.contact-cta :id="\App\Support\HomeSections::CONTACT" />
</x-layouts.public>
