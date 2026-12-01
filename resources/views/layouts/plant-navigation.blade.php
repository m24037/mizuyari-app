@php
    $links = [
        ['plants.index', 'plants.*', '今日の水やり'],
        ['calendar.index', 'calendar.*', 'カレンダー'],
        ['summary.index', 'summary.*', '集計'],
        ['demo.index', 'demo.*', 'デモ'],
    ];
@endphp

<nav aria-label="メインメニュー" class="plant-content pt-3 sm:pt-5">
    <div class="plant-nav-shell grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-2 gap-y-0.5 px-3 py-1 md:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] md:gap-x-4 md:px-4">
        <a href="{{ route('dashboard') }}" lang="ja" class="inline-flex min-h-11 w-fit items-center gap-2 rounded-md px-1 font-bold">
            <svg aria-hidden="true" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.5" class="size-5 shrink-0 text-[color:var(--plant-action)]">
                <path d="M7 20h10m-5 0v-7c0-5.3 2.4-8 7-8v2c0 3.4-2.4 6-7 6m0 2C8 15 5 12.6 5 9v-2c4.2 0 7 2.9 7 7" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            水やり記録
        </a>

        <div class="col-span-2 row-start-2 flex flex-wrap items-center gap-1 pb-0.5 md:col-span-1 md:col-start-2 md:row-start-1 md:pb-0" lang="ja">
            @foreach ($links as [$route, $pattern, $label])
                @php($active = request()->routeIs($pattern) || ($route === 'plants.index' && request()->routeIs('dashboard')))
                <a
                    href="{{ route($route) }}"
                    @if ($active) aria-current="page" @endif
                    @class([
                        'inline-flex min-h-11 items-center rounded-full px-3 text-sm',
                        'plant-nav-active' => $active,
                    ])
                >{{ $label }}</a>
            @endforeach
        </div>

        <div class="col-start-2 row-start-1 flex min-w-0 items-center justify-self-end gap-1 md:col-start-3">
            <button
                type="button"
                lang="ja"
                role="switch"
                aria-label="ダークテーマ"
                aria-checked="false"
                x-bind:aria-checked="theme === 'dark'"
                x-on:click="toggleTheme"
                class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full px-2 text-sm"
            >
                <svg aria-hidden="true" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.5" class="size-4 shrink-0">
                    <path x-show="theme === 'dark'" style="display: none" d="M19.9 15.6A8.5 8.5 0 0 1 8.4 4.1a8.5 8.5 0 1 0 11.5 11.5Z" stroke-linecap="round" stroke-linejoin="round" />
                    <circle x-show="theme === 'light'" cx="12" cy="12" r="4" />
                    <path x-show="theme === 'light'" d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5" stroke-linecap="round" />
                </svg>
                <span x-text="theme === 'dark' ? 'ダーク' : 'ライト'">ライト</span>
            </button>

            <x-dropdown>
                <x-slot name="trigger">
                    <button type="button" aria-label="{{ __('Account menu') }}" aria-haspopup="true" x-bind:aria-expanded="open" class="inline-flex min-h-11 min-w-11 items-center justify-center gap-1.5 rounded-full px-2 text-sm">
                        <span class="hidden max-w-24 truncate lg:inline">{{ Auth::user()->name }}</span>
                        <svg aria-hidden="true" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.5" class="size-4 shrink-0">
                            <circle cx="12" cy="8" r="3" />
                            <path d="M5 20v-1a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v1" stroke-linecap="round" />
                        </svg>
                    </button>
                </x-slot>
                <x-slot name="content">
                    <div class="border-b border-[color:var(--plant-line,#e5e7eb)] px-4 py-2 text-sm">
                        <p class="break-words font-medium">{{ Auth::user()->name }}</p>
                        <p class="break-words text-xs text-gray-500">{{ Auth::user()->email }}</p>
                    </div>
                    <x-dropdown-link :href="route('profile.edit')">{{ __('Profile') }}</x-dropdown-link>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">
                            {{ __('Log Out') }}
                        </x-dropdown-link>
                    </form>
                </x-slot>
            </x-dropdown>
        </div>
    </div>
</nav>
