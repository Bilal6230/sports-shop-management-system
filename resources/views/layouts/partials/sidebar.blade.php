@php
    $collapsedClass = 'lg:[.sidebar-collapsed_&]:hidden';
    $user = auth()->user();
    $navigation = collect(config('shop.navigation'))
        ->map(fn ($items) => array_filter($items, fn ($item) => $item['permission'] === null || $user->can($item['permission'])))
        ->filter();
@endphp

<aside
    x-bind:class="{
        'translate-x-0': $store.sidebar.mobileOpen,
        '-translate-x-full': ! $store.sidebar.mobileOpen,
        'lg:w-[76px] sidebar-collapsed': $store.sidebar.collapsed,
        'lg:w-64': ! $store.sidebar.collapsed,
    }"
    class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col border-r border-zinc-200/80 bg-white transition-[width,transform] duration-200 lg:translate-x-0 dark:border-zinc-800 dark:bg-zinc-900"
    aria-label="Main navigation"
>
    {{-- Brand --}}
    <div class="flex h-16 items-center gap-3 px-5">
        @include('layouts.partials.logo')
        <div class="min-w-0 leading-tight {{ $collapsedClass }}">
            <p data-shop-name class="truncate text-sm font-semibold text-zinc-950 dark:text-white">{{ setting('shop.name') }}</p>
            <p data-shop-tagline class="truncate text-xs text-zinc-500 dark:text-zinc-400">{{ setting('shop.tagline') ?: 'Management System' }}</p>
        </div>
        <button type="button" class="ml-auto grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-zinc-100 lg:hidden dark:hover:bg-zinc-800" x-on:click="$store.sidebar.mobileOpen = false" aria-label="Close menu">
            <x-icon name="x" />
        </button>
    </div>

    {{-- Navigation --}}
    <nav class="scrollbar-thin flex-1 space-y-6 overflow-y-auto px-3 py-4">
        @foreach ($navigation as $group => $items)
            <div>
                <p class="mb-1.5 px-3 text-[11px] font-semibold tracking-wider text-zinc-400 uppercase dark:text-zinc-500 {{ $collapsedClass }}">{{ $group }}</p>
                <div class="mx-auto mb-2 hidden h-px w-6 bg-zinc-200 lg:[.sidebar-collapsed_&]:block dark:bg-zinc-800"></div>
                <ul class="space-y-0.5">
                    @foreach ($items as $item)
                        @php $active = request()->routeIs($item['route']); @endphp
                        <li>
                            <a
                                href="{{ route($item['route']) }}"
                                @if ($active) aria-current="page" @endif
                                x-bind:title="$store.sidebar.collapsed ? @js($item['label']) : null"
                                @class([
                                    'group relative flex h-10 items-center gap-3 rounded-xl px-3 text-sm font-medium transition lg:[.sidebar-collapsed_&]:justify-center',
                                    'bg-brand-50 text-brand-800 dark:bg-brand-500/10 dark:text-brand-300' => $active,
                                    'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-950 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-white' => ! $active,
                                ])
                            >
                                @if ($active)
                                    <span class="absolute top-2 bottom-2 -left-3 w-1 rounded-r-full bg-brand-600 dark:bg-brand-400"></span>
                                @endif
                                <x-icon :name="$item['icon']" @class(['size-[18px]', 'text-brand-600 dark:text-brand-400' => $active, 'text-zinc-400 group-hover:text-zinc-600 dark:text-zinc-500 dark:group-hover:text-zinc-300' => ! $active]) />
                                <span class="truncate {{ $collapsedClass }}">{{ $item['label'] }}</span>
                                @isset($item['shortcut'])
                                    <x-ui.kbd class="ml-auto {{ $collapsedClass }}">{{ $item['shortcut'] }}</x-ui.kbd>
                                @endisset
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    {{-- Signed-in user --}}
    <div class="border-t border-zinc-200/80 p-3 dark:border-zinc-800">
        <div class="flex items-center gap-3 rounded-xl p-2 lg:[.sidebar-collapsed_&]:justify-center">
            <a href="{{ route('settings', ['section' => 'account']) }}" class="group flex min-w-0 flex-1 items-center gap-3 lg:[.sidebar-collapsed_&]:flex-none" title="My account">
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-gradient-to-br from-amber-300 to-orange-500 text-sm font-semibold text-white">{{ $user->initials() }}</span>
                <span class="min-w-0 flex-1 leading-tight {{ $collapsedClass }}">
                    <span class="block truncate text-sm font-semibold text-zinc-900 group-hover:underline dark:text-white">{{ $user->name }}</span>
                    <span class="block truncate text-xs text-zinc-500 dark:text-zinc-400">{{ $user->role->name }}</span>
                </span>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="{{ $collapsedClass }}">
                @csrf
                <button type="submit" class="grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200" aria-label="Sign out" title="Sign out">
                    <x-icon name="log-out" />
                </button>
            </form>
        </div>
    </div>
</aside>
