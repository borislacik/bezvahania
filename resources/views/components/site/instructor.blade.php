@props (['member', 'headingLevel' => 'h2'])

<div class="grid grid-cols-1 items-center gap-12 lg:grid-cols-12">
    <div class="relative order-2 lg:order-1 lg:col-span-5">
        <div class="relative mx-auto max-w-md">
            {{-- Photos change every few seconds, always starting with the first one when they come into view (paused on hover/focus, not with reduced motion); dots switch them. --}}
            @php ($photos = $member->photoUrls() ?: [Vite::asset('resources/images/instructor.webp')])
            <div
                class="bg-surface relative h-[460px] touch-pan-y overflow-hidden rounded-2xl shadow-xl"
                data-testid="instructor-photos"
                @if (count($photos) > 1)
                    x-data="{
                        current: 0,
                        count: {{ count($photos) }},
                        paused: false,
                        touchX: null,
                        init() {
                            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                            // The timer runs only while the photos are on screen; out of sight they go back to the first one.
                            let timer = null;
                            new IntersectionObserver(
                                ([entry]) => {
                                    if (! entry.isIntersecting) {
                                        clearInterval(timer);
                                        timer = null;
                                        this.current = 0;
                                    } else if (entry.intersectionRatio >= 0.5 && ! timer) {
                                        timer = setInterval(() => { if (! this.paused) this.show(1); }, 5000);
                                    }
                                },
                                { threshold: [0, 0.5] },
                            ).observe(this.$el);
                        },
                        show(step) {
                            this.current = (this.current + step + this.count) % this.count;
                        },
                        swipe(endX) {
                            // A horizontal swipe of at least 40 px: left = next photo, right = previous one.
                            if (this.touchX !== null && Math.abs(endX - this.touchX) >= 40) {
                                this.show(endX < this.touchX ? 1 : -1);
                            }
                            this.touchX = null;
                            this.paused = false;
                        },
                    }"
                    @mouseenter="paused = true"
                    @mouseleave="paused = false"
                    @focusin="paused = true"
                    @focusout="paused = false"
                    @touchstart.passive="
                        touchX = $event.touches[0].clientX;
                        paused = true;
                    "
                    @touchend="swipe($event.changedTouches[0].clientX)"
                    @touchcancel="
                        touchX = null;
                        paused = false;
                    "
                    data-swipe
                @endif
            >
                @foreach ($photos as $photo)
                    <img
                        src="{{ $photo }}"
                        alt="{{ $loop->first ? $member->name : __('site.home.instructor_photo_alt', ['name' => $member->name, 'number' => $loop->iteration]) }}"
                        width="1024"
                        height="1024"
                        loading="lazy"
                        decoding="async"
                        data-photo="{{ $loop->index }}"
                        @class ([
                            'absolute inset-0 size-full object-cover transition-opacity duration-700 motion-reduce:transition-none',
                            'opacity-0' => ! $loop->first,
                        ])
                        @if (count($photos) > 1)
                            :class="current === {{ $loop->index }} ? 'opacity-100' : 'opacity-0'"
                            :aria-hidden="current !== {{ $loop->index }}"
                        @endif
                    />
                @endforeach

                @if (count($photos) > 1)
                    <div
                        class="absolute bottom-4 left-4 flex gap-1.5 rounded-full bg-white/70 px-2.5 py-2 shadow-sm backdrop-blur-md"
                    >
                        @foreach ($photos as $photo)
                            <button
                                type="button"
                                class="h-2 rounded-full transition-all duration-300"
                                :class="current === {{ $loop->index }} ? 'bg-primary-container w-5' : 'w-2 bg-slate-400 hover:bg-slate-500'"
                                @click="current = {{ $loop->index }}"
                                :aria-current="current === {{ $loop->index }}"
                                aria-label="{{ __('site.home.instructor_photo_show', ['number' => $loop->iteration]) }}"
                            ></button>
                        @endforeach
                    </div>
                @endif
            </div>
            <div
                class="text-inverse-surface absolute -right-2 -bottom-6 flex items-center gap-3 rounded-xl bg-white/70 p-4 shadow-xl backdrop-blur-md sm:right-6"
                data-testid="instructor-badge"
            >
                <span class="bg-primary text-on-primary flex size-10 items-center justify-center rounded-lg">
                    <x-site.icon name="ambulance" class="size-6" />
                </span>
                <span class="flex flex-col">
                    <span class="font-heading text-label-badge text-primary font-bold uppercase">
                        {{ __('site.home.instructor_badge_label') }}
                    </span>
                    <span
                        class="font-heading text-headline-sm font-semibold"
                        >{{ __('site.home.instructor_badge_value') }}</span
                    >
                </span>
            </div>
        </div>
    </div>

    <div class="order-1 flex flex-col gap-6 lg:order-2 lg:col-span-7">
        <div class="flex flex-col gap-2">
            <span class="eyebrow bg-surface-container text-primary max-lg:hidden">
                <x-site.icon name="badge" class="size-4" />
                {{ __('site.home.instructor_eyebrow') }}
            </span>
            {{-- Phones and tablets: heading "Váš lektor" (no badge there), the name moves to the line with the role. --}}
            <{{ $headingLevel }} class="text-headline-xl-mobile lg:text-headline-xl text-on-surface font-bold">
                <span class="lg:hidden">{{ __('site.home.instructor_eyebrow') }}</span>
                <span class="max-lg:hidden">{{ $member->name }}</span>
            </{{ $headingLevel }}>
            <p class="font-heading text-headline-sm font-semibold" data-testid="instructor-role">
                <span class="text-on-surface lg:hidden">{{ $member->name }} –</span>
                <span class="text-primary">{{ $member->role }}</span>
            </p>
        </div>

        @if ($member->quote)
            <blockquote
                class="bg-surface-container-lowest text-body-lg text-on-surface relative rounded-xl p-6 italic shadow-sm"
            >
                <x-site.icon
                    name="format_quote"
                    class="text-primary/30 pointer-events-none absolute -top-6 right-5 size-12"
                />
                „{{ $member->quote }}“
            </blockquote>
        @endif

        @if ($member->bio)
            {{-- Each line of the bio (admin textarea) is one paragraph. --}}
            <div class="text-body-md text-on-surface-variant space-y-3" data-testid="instructor-bio">
                @foreach (preg_split('/\R+/', trim($member->bio)) ?: [] as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
            </div>
        @endif
    </div>
</div>
