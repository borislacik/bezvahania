<x-filament-panels::page>
    <x-filament::section>
        <div class="mb-3 flex items-center justify-between">
            <x-filament::icon-button
                icon="heroicon-m-chevron-left"
                color="gray"
                size="xl"
                wire:click="previousMonth"
                :label="__('admin.availability.previous')"
            />
            <h2 class="text-lg font-bold text-gray-950 dark:text-white" data-testid="availability-month">
                {{ $label }}
            </h2>
            <x-filament::icon-button
                icon="heroicon-m-chevron-right"
                color="gray"
                size="xl"
                wire:click="nextMonth"
                :label="__('admin.availability.next')"
            />
        </div>

        <div class="grid grid-cols-7 text-center text-xs font-bold text-gray-500">
            @foreach ($weekdays as $weekday)
                <div class="py-1">{{ $weekday }}</div>
            @endforeach
        </div>

        <div class="grid grid-cols-7 gap-1">
            @foreach ($days as $day)
                @if (! $day['in_month'])
                    <div></div>
                @else
                    <button
                        type="button"
                        wire:key="day-{{ $day['date'] }}"
                        wire:click="select('{{ $day['date'] }}')"
                        data-date="{{ $day['date'] }}"
                        @disabled ($day['past'])
                        @class ([
                            'flex h-12 flex-col items-center justify-center gap-1 rounded-lg text-base font-semibold',
                            'text-gray-300 dark:text-gray-600' => $day['past'],
                            'text-gray-950 dark:text-white' => ! $day['past'],
                            'ring-primary-600 ring-2' => $selectedDay && $selectedDay['date'] === $day['date'],
                            'bg-gray-100 dark:bg-white/10' => $day['today'],
                        ])
                    >
                        {{ $day['day'] }}
                        <span class="flex gap-0.5" aria-hidden="true">
                            @foreach ($day['slots'] as $state)
                                <span
                                    @class ([
                                        'h-1.5 w-3 rounded-full',
                                        'opacity-0' => $day['past'],
                                        'bg-primary-600' => $state['booking'],
                                        'bg-gray-500' => ! $state['booking'] && $state['blocked'],
                                        'bg-success-300 dark:bg-success-700' => ! $state['booking'] && ! $state['blocked'],
                                    ])
                                ></span>
                            @endforeach
                        </span>
                    </button>
                @endif
            @endforeach
        </div>

        <ul class="mt-4 flex flex-wrap justify-center gap-x-4 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
            @foreach (['free' => 'bg-success-300 dark:bg-success-700', 'booked' => 'bg-primary-600', 'blocked' => 'bg-gray-500'] as $key => $color)
                <li class="flex items-center gap-1.5">
                    <span class="{{ $color }} h-1.5 w-3 rounded-full"></span>
                    {{ __("admin.availability.{$key}") }}
                </li>
            @endforeach
        </ul>
    </x-filament::section>

    @if ($selectedDay)
        <x-filament::section wire:key="selected-{{ $selectedDay['date'] }}">
            <x-slot name="heading">
                {{ ucfirst(\Illuminate\Support\Carbon::parse($selectedDay['date'])->translatedFormat('l j. n. Y')) }}
            </x-slot>

            <div class="flex flex-col gap-3">
                @foreach ($selectedDay['slots'] as $slot => $state)
                    <div class="flex min-h-11 items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-medium text-gray-950 dark:text-white">{{ $slotLabels[$slot] }}</p>
                            <p class="truncate text-sm text-gray-500 dark:text-gray-400">
                                {{ $state['booking'] ? $state['booking']->contact_name : ($state['blocked'] ? __('admin.availability.blocked') : __('admin.availability.free')) }}
                            </p>
                        </div>
                        @if ($state['booking'])
                            <x-filament::button
                                tag="a"
                                color="gray"
                                :href="\App\Filament\Resources\Bookings\BookingResource::getUrl('view', ['record' => $state['booking']])"
                            >
                                {{ __('mobile.availability.open') }}
                            </x-filament::button>
                        @else
                            <x-filament::button
                                :color="$state['blocked'] ? 'success' : 'gray'"
                                wire:click="toggleSlot('{{ $selectedDay['date'] }}', '{{ $slot }}')"
                            >
                                {{ $state['blocked'] ? __('mobile.availability.unblock') : __('mobile.availability.block') }}
                            </x-filament::button>
                        @endif
                    </div>
                @endforeach

                @unless ($selectedDay['has_bookings'] && ! $selectedDay['blocked'])
                    <x-filament::button
                        size="lg"
                        :color="$selectedDay['blocked'] ? 'success' : 'primary'"
                        wire:click="toggleDay('{{ $selectedDay['date'] }}')"
                    >
                        {{ $selectedDay['blocked'] ? __('admin.availability.unblock_day') : __('admin.availability.block_day') }}
                    </x-filament::button>
                @endunless
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
