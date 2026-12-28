<header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-zinc-200/80 bg-white/80 px-4 backdrop-blur-md sm:px-6 dark:border-zinc-800 dark:bg-zinc-950/70">
    <button type="button" class="grid size-9 place-items-center rounded-lg text-zinc-500 hover:bg-zinc-100 lg:hidden dark:hover:bg-zinc-800" x-on:click="$store.sidebar.mobileOpen = true" aria-label="Open menu">
        <x-icon name="menu" class="size-5" />
    </button>
    <button type="button" class="hidden size-9 place-items-center rounded-lg text-zinc-500 hover:bg-zinc-100 lg:grid dark:hover:bg-zinc-800" x-on:click="$store.sidebar.toggle()" aria-label="Collapse sidebar">
        <x-icon name="panel-left" class="size-[18px]" />
    </button>

    {{-- Command palette trigger --}}
    <button
        type="button"
        x-on:click="$store.palette.show()"
        class="group flex h-10 w-full max-w-md items-center gap-2.5 rounded-xl border border-zinc-200 bg-zinc-50 px-3 text-sm text-zinc-500 transition hover:border-zinc-300 hover:bg-white dark:border-zinc-800 dark:bg-zinc-900 dark:hover:border-zinc-700"
    >
        <x-icon name="search" class="text-zinc-400" />
        <span class="truncate">Search pages and products…</span>
        <span class="ml-auto hidden items-center gap-1 sm:flex"><x-ui.kbd>Ctrl</x-ui.kbd><x-ui.kbd>K</x-ui.kbd></span>
    </button>

    <div class="ml-auto flex items-center gap-1.5">
        <span class="mr-2 hidden items-center gap-2 text-sm text-zinc-500 xl:flex dark:text-zinc-400">
            <x-icon name="calendar" class="size-4" /> {{ now()->format('l, j F Y') }}
        </span>

        <button type="button" x-on:click="$store.theme.toggle()" class="grid size-9 place-items-center rounded-lg text-zinc-500 hover:bg-zinc-100 hover:text-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100" aria-label="Toggle dark mode">
            <x-icon name="moon" class="size-[18px] dark:hidden" />
            <x-icon name="sun" class="hidden size-[18px] dark:block" />
        </button>

        @can('inventory.adjust')
        @php
            ['out' => $out, 'low' => $low] = App\Models\ProductSize::shortages();
            $names = fn ($sizes) => $sizes->take(2)->map->fullName()->join(', ').($sizes->count() > 2 ? ' and '.($sizes->count() - 2).' more' : '');
        @endphp
        <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false">
            <button type="button" x-on:click="open = ! open" class="relative grid size-9 place-items-center rounded-lg text-zinc-500 hover:bg-zinc-100 hover:text-zinc-800 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100" aria-label="Notifications">
                <x-icon name="bell" class="size-[18px]" />
                @if ($out->isNotEmpty() || $low->isNotEmpty())
                    <span class="absolute top-2 right-2 size-2 rounded-full bg-red-500 ring-2 ring-white dark:ring-zinc-950"></span>
                @endif
            </button>
            <div x-show="open" x-cloak x-transition.origin.top.right class="absolute right-0 mt-2 w-80 rounded-2xl bg-white p-2 shadow-(--shadow-pop) ring-1 ring-zinc-900/5 dark:bg-zinc-900 dark:ring-white/10">
                <p class="px-3 pt-2 pb-1 text-xs font-semibold tracking-wide text-zinc-400 uppercase">Alerts</p>
                @if ($out->isNotEmpty())
                    <a href="{{ route('inventory', ['stock' => 'out']) }}" class="flex gap-3 rounded-xl p-3 hover:bg-zinc-50 dark:hover:bg-zinc-800">
                        <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400"><x-icon name="package-x" /></span>
                        <span class="text-sm"><span class="font-medium text-zinc-900 dark:text-white">{{ $out->count() }} {{ Str::plural('item', $out->count()) }} out of stock</span><span class="block text-zinc-500 dark:text-zinc-400">{{ $names($out) }}</span></span>
                    </a>
                @endif
                @if ($low->isNotEmpty())
                    <a href="{{ route('inventory', ['stock' => 'low']) }}" class="flex gap-3 rounded-xl p-3 hover:bg-zinc-50 dark:hover:bg-zinc-800">
                        <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400"><x-icon name="triangle-alert" /></span>
                        <span class="text-sm"><span class="font-medium text-zinc-900 dark:text-white">{{ $low->count() }} {{ Str::plural('item', $low->count()) }} running low</span><span class="block text-zinc-500 dark:text-zinc-400">{{ $names($low) }}</span></span>
                    </a>
                @endif
                @if ($out->isEmpty() && $low->isEmpty())
                    <p class="p-3 text-sm text-zinc-500 dark:text-zinc-400">Nothing needs reordering.</p>
                @endif
            </div>
        </div>
        @endcan
    </div>
</header>
