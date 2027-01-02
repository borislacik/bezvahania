@auth
    <nav
        class="fixed inset-x-0 bottom-0 z-20 border-t border-gray-200 bg-white pb-[env(safe-area-inset-bottom)] dark:border-white/10 dark:bg-gray-900"
        aria-label="{{ __('mobile.navigation.label') }}"
    >
        <ul class="mx-auto grid max-w-xl grid-cols-4">
            @foreach ($items as $item)
                <li>
                    <a
                        href="{{ $item['url'] }}"
                        @if ($item['active']) aria-current="page" @endif
                        @class ([
                            'flex min-h-16 flex-col items-center justify-center gap-1 text-xs font-semibold',
                            'text-primary-600 dark:text-primary-400' => $item['active'],
                            'text-gray-500 dark:text-gray-400' => ! $item['active'],
                        ])
                    >
                        <span class="relative">
                            <x-filament::icon :icon="$item['icon']" class="size-6" />
                            @if ($item['badge'])
                                <span
                                    class="bg-primary-600 absolute -top-1.5 -right-2.5 min-w-4 rounded-full px-1 text-center text-[10px] leading-4 text-white"
                                >
                                    {{ $item['badge'] }}
                                </span>
                            @endif
                        </span>
                        {{ $item['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
@endauth
