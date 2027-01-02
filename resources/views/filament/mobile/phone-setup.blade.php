<x-filament-widgets::widget
    x-data="phoneSetup({{ Js::from($publicKey) }})"
    x-bind:style="done && 'order: 99'"
    x-show="ready"
    x-cloak
>
    <x-filament::section>
        <div class="flex flex-col gap-4">
            <div x-show="!installed" class="flex flex-col gap-3">
                <div>
                    <p class="font-semibold text-gray-950 dark:text-white">{{ __('mobile.setup.install') }}</p>
                    <p
                        class="text-sm text-gray-500 dark:text-gray-400"
                        x-show="canInstall"
                    >{{ __('mobile.setup.install_help') }}</p>
                    <p
                        class="text-sm text-gray-500 dark:text-gray-400"
                        x-show="!canInstall"
                    >{{ __('mobile.setup.install_menu') }}</p>
                </div>
                <x-filament::button x-show="canInstall" x-on:click="install" icon="heroicon-m-arrow-down-tray">
                    {{ __('mobile.setup.install_button') }}
                </x-filament::button>
            </div>

            <div x-show="state === 'off'" class="flex flex-col gap-3">
                <div>
                    <p class="font-semibold text-gray-950 dark:text-white">{{ __('mobile.setup.push') }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('mobile.setup.push_help') }}</p>
                </div>
                <x-filament::button x-on:click="enable" x-bind:disabled="busy" icon="heroicon-m-bell-alert">
                    {{ __('mobile.setup.push_button') }}
                </x-filament::button>
                <p
                    class="text-danger-600 dark:text-danger-400 text-sm"
                    x-show="failed"
                >{{ __('mobile.setup.push_failed') }}</p>
            </div>

            <p
                x-show="state === 'denied'"
                class="text-sm text-gray-500 dark:text-gray-400"
            >{{ __('mobile.setup.push_denied') }}</p>

            <div x-show="state === 'on'" class="flex flex-wrap items-center justify-between gap-3 text-sm">
                <span class="font-medium text-gray-700 dark:text-gray-300">{{ __('mobile.setup.push_on') }}</span>
                <span class="flex gap-4">
                    <x-filament::link tag="button" x-on:click="test">{{ __('mobile.setup.test') }}</x-filament::link>
                    <x-filament::link
                        tag="button"
                        color="gray"
                        x-on:click="disable"
                        >{{ __('mobile.setup.push_disable') }}</x-filament::link
                    >
                </span>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
