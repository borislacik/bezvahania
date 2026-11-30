{{--
    Pillars that light up while scrolling (no slowed or pinned scrolling): the first one as soon as it enters the
    screen, the next ones one after another as the visitor scrolls on. The panel icons add up with them (desktop).
    Wraps the section above ($before, the dark fact strip) and the following section ($slot) only for the layout.
    Without JS or with prefers-reduced-motion: everything static and visible.
--}}
@php ($pillars = __('site.home.pillars'))

<div
    class="pillars-scrolly relative"
    x-data="{
        active: -1,
        init() {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                this.active = {{ count($pillars) - 1 }};
                return;
            }
            this.$root.classList.add('pillars-js');
            const update = () => this.update();
            window.addEventListener('scroll', update, { passive: true });
            window.addEventListener('resize', update);
            update();
        },
        update() {
            // The first pillar lights up when its top enters the lower part of the screen (85 %), each next one
            // a bit later (65 %), so they follow one after another; scrolling back up dims them again.
            const height = window.innerHeight;
            let lit = -1;
            this.$root.querySelectorAll('[data-pillar]').forEach((item, index) => {
                const threshold = height * (index === 0 ? 0.85 : 0.65);
                if (lit === index - 1 && item.getBoundingClientRect().top < threshold) lit = index;
            });
            this.active = lit;
        },
    }"
    data-testid="pillars"
>
    <div>
        {{ $before ?? '' }}
        <section x-ref="pillars" class="bg-surface-container-low py-14 lg:py-16" id="preco">
            <div class="container-page grid grid-cols-1 gap-10 lg:grid-cols-12 lg:items-center lg:gap-16">
                {{-- Left: heading and compact panel --}}
                <div class="flex flex-col gap-4 lg:col-span-5">
                    <span class="eyebrow bg-surface-container-lowest text-primary max-lg:hidden">
                        <x-site.icon name="shield" class="size-4" />
                        {{ __('site.home.pillars_eyebrow') }}
                    </span>
                    <h2 class="text-headline-xl-mobile lg:text-headline-xl text-on-surface font-bold">
                        {{ __('site.home.pillars_title') }}
                    </h2>
                    <p class="text-body-lg text-on-surface-variant">{{ __('site.home.pillars_lead') }}</p>

                    {{-- Progress panel: each pillar adds its icon above its part of the line. --}}
                    <div
                        class="bg-inverse-surface relative mt-2 hidden overflow-hidden rounded-xl px-5 pt-3 pb-4 shadow-lg lg:block"
                        aria-hidden="true"
                    >
                        <div class="grid grid-cols-3 gap-2">
                            @foreach ($pillars as $pillar)
                                <div class="flex flex-col items-center gap-2.5">
                                    <span
                                        class="pillar-add bg-primary-container text-on-primary flex size-9 items-center justify-center rounded-lg shadow-md"
                                        :class="active >= {{ $loop->index }} && 'is-added'"
                                    >
                                        <x-site.icon :name="$pillar['icon']" class="size-5" />
                                    </span>
                                    <span class="h-1 w-full overflow-hidden rounded-full bg-white/15">
                                        <span
                                            class="bg-primary-container block h-full origin-left transition-transform duration-500 ease-out motion-reduce:transition-none"
                                            :class="active >= {{ $loop->index }} ? 'scale-x-100' : 'scale-x-0'"
                                        ></span>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Right: pillars close together --}}
                <ol class="flex flex-col gap-7 lg:col-span-7">
                    @foreach ($pillars as $pillar)
                        <li
                            data-pillar="{{ $loop->index }}"
                            class="pillar-item flex flex-col gap-2"
                            :class="active >= {{ $loop->index }} ? 'is-added' : 'is-future'"
                        >
                            <h3 class="text-headline-md text-on-surface flex items-center gap-3 font-bold">
                                <span
                                    class="bg-primary-container text-on-primary flex size-10 shrink-0 items-center justify-center rounded-lg lg:hidden"
                                >
                                    <x-site.icon :name="$pillar['icon']" class="size-6" />
                                </span>
                                {{ $pillar['title'] }}
                            </h3>
                            <p class="text-body-md text-on-surface-variant max-w-xl">{{ $pillar['text'] }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- The following section (workshops) --}}
        {{ $slot }}
    </div>
</div>
