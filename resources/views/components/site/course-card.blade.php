@props (['course', 'headingLevel' => 'h3'])

{{-- Six rows (photo, title, text, details, bundle box, button) of the parent grid via subgrid, so the same blocks
     of neighbouring cards have the same height and line up. The parent grid needs no row template. --}}
<article
    class="card row-span-6 grid grid-rows-subgrid gap-y-0 overflow-hidden transition-all duration-300 hover:-translate-y-1 hover:shadow-2xl max-lg:not-last:mb-8"
    data-testid="course-card"
>
    {{-- The photo links to the workshop page too; hidden from screen readers and Tab (the title is the same link). --}}
    <a
        href="{{ route('workshops.show', $course) }}"
        class="bg-surface-container-high relative block h-56 w-full overflow-hidden"
        tabindex="-1"
        aria-hidden="true"
        data-testid="course-photo-link"
    >
        @if ($course->imageUrl())
            <img
                src="{{ $course->imageUrl() }}"
                alt="{{ $course->name }}"
                width="1376"
                height="768"
                loading="lazy"
                decoding="async"
                class="size-full object-cover transition-transform duration-500 hover:scale-105"
            />
        @else
            <div
                class="from-surface-container via-surface-container-low to-surface-container-highest flex size-full flex-col items-center justify-center bg-gradient-to-br p-6 text-center"
            >
                <span
                    class="bg-surface-container-lowest text-primary mb-3 flex size-16 items-center justify-center rounded-2xl shadow-sm"
                >
                    <x-site.icon name="medical_services" class="size-9" />
                </span>
            </div>
        @endif

        @if ($course->badge)
            {{-- Quiet frosted label like "Živý nácvik" in the hero: red stays reserved for the booking buttons. --}}
            <span
                class="font-heading text-label-badge text-on-surface absolute top-4 left-4 rounded-full bg-white/70 px-2.5 py-1 font-bold uppercase shadow-sm backdrop-blur-md"
                data-testid="course-badge"
            >
                {{ $course->badge }}
            </span>
        @endif
    </a>

    <{{ $headingLevel }} class="text-on-surface px-6 pt-6 pb-2 text-[20px] leading-[26px] font-bold">
        <a href="{{ route('workshops.show', $course) }}" class="hover:text-primary">{{ $course->name }}</a>
    </{{ $headingLevel }}>
    {{-- One subgrid row: the text and, at its bottom (aligned across the cards), the link to the workshop page. --}}
    <div class="flex flex-col px-6 pb-4">
        <p class="text-body-sm text-on-surface-variant text-justify hyphens-auto">{{ $course->short_description }}</p>
        <a
            href="{{ route('workshops.show', $course) }}"
            class="text-body-sm text-primary group mt-auto inline-flex items-center gap-1 self-start pt-2 font-semibold hover:underline"
            data-testid="course-detail-link"
        >
            {{ __('site.common.detail') }}
            <x-site.icon name="arrow_forward" class="size-4 transition-transform group-hover:translate-x-0.5" />
            <span class="sr-only">– {{ $course->name }}</span>
        </a>
    </div>

    <dl class="border-surface-container text-body-sm mx-6 space-y-2 self-start border-y py-4">
        <div class="flex items-center justify-between gap-4">
            <dt class="text-on-surface-variant flex items-center gap-1.5">
                <x-site.icon name="group" class="size-[18px]" />
                {{ __('site.common.group') }}:
            </dt>
            <dd class="text-on-surface text-right font-semibold">{{ __('site.common.group_value') }}</dd>
        </div>
        <div class="flex items-center justify-between gap-4" data-testid="course-duration">
            <dt class="text-on-surface-variant flex items-center gap-1.5">
                <x-site.icon name="schedule" class="size-[18px]" />
                {{ __('site.common.duration') }}:
            </dt>
            <dd class="text-on-surface text-right font-semibold">{{ $course->duration_label }}</dd>
        </div>
        <div class="flex items-center justify-between gap-4">
            <dt class="text-on-surface-variant flex items-center gap-1.5">
                <x-site.icon name="payments" class="size-[18px]" />
                {{ __('site.common.price') }}:
            </dt>
            <dd class="font-heading text-headline-sm text-primary text-right font-bold">
                {{ Number::currency((float) $course->price, 'EUR', 'sk', 0) }}
            </dd>
        </div>
    </dl>

    @if ($bundle->isBundled($course))
        {{-- Bundle of two workshops: the partner workshop, the joint price and the price of the second one. --}}
        <div
            class="border-primary/40 bg-primary/5 mx-6 mt-3 flex flex-col gap-1 self-start rounded-lg border border-dashed px-3 py-2.5 text-[12px] leading-[17px]"
            data-testid="course-bundle-note"
        >
            <p class="text-on-surface">
                {{-- Partner workshop on the first line, the prices always on the second (same wrapping on both cards). --}}
                <span
                    class="block"
                    >{{ __('site.bundle.card_with', ['course' => $bundle->partnerCourse($course)?->name]) }}</span
                >
                {{ __('site.bundle.card_together') }}
                <span class="whitespace-nowrap">
                    <span class="font-heading text-primary font-bold">
                        {{ Number::currency($bundle->bundlePrice(), 'EUR', 'sk', 0) }}
                    </span>
                    <s class="text-on-surface-variant">
                        {{ Number::currency($bundle->regularPrice(), 'EUR', 'sk', 0) }}
                    </s>
                </span>
            </p>
            <p class="text-on-surface-variant">
                {{ __('site.bundle.card_later', ['price' => Number::currency((float) $bundle->discountedPrice($course), 'EUR', 'sk', 0)]) }}
            </p>
        </div>
    @else
        <div></div>
    @endif

    <div class="self-end p-6">
        <a href="{{ route('booking.create', ['workshop' => $course->slug]) }}#rezervacia" class="btn-primary w-full">
            {{ __('site.common.book_course') }}
            <x-site.icon name="arrow_forward" class="size-[18px]" />
        </a>
    </div>
</article>
