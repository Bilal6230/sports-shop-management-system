{{-- Product stock history: slides in from the right --}}
<template x-teleport="body">
    <div x-show="drawerId" x-cloak class="fixed inset-0 z-40" role="dialog" aria-modal="true" aria-labelledby="drawer-title" x-on:keydown.escape.window="drawerId = null">
        <div x-show="drawerId" x-transition.opacity.duration.150ms x-on:click="drawerId = null" class="absolute inset-0 bg-zinc-950/40 backdrop-blur-[2px]"></div>
        <aside
            x-show="drawerId"
            x-trap.noscroll.noautofocus="drawerId && ! adjustOpen"
            x-transition:enter="transition duration-250 ease-out"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition duration-200 ease-in"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-white shadow-(--shadow-pop) ring-1 ring-zinc-900/5 dark:bg-zinc-900 dark:ring-white/10"
        >
            <template x-if="drawerProduct">
                <div class="flex min-h-0 flex-1 flex-col">
                    <header class="flex items-start gap-3 border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl" x-bind:class="tone(drawerProduct.tone)">
                            <x-ui.dynamic-icon expr="drawerProduct.icon" :names="$categoryIcons" class="size-5" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <h2 id="drawer-title" class="flex items-center text-base font-semibold text-zinc-950 dark:text-white"><span class="truncate" x-text="drawerProduct.name"></span><span x-show="drawerProduct.size" class="tabular ml-1.5 shrink-0 rounded-md bg-zinc-100 px-1.5 py-px text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200" x-text="drawerProduct.size"></span></h2>
                            <p class="tabular text-sm text-zinc-500 dark:text-zinc-400"><span x-text="drawerProduct.code"></span> · <span x-text="drawerProduct.category"></span><span x-show="drawerProduct.brand" x-text="' · ' + drawerProduct.brand"></span></p>
                        </div>
                        <button type="button" x-on:click="drawerId = null" class="-mr-1.5 grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200" aria-label="Close"><x-icon name="x" /></button>
                    </header>

                    <div class="scrollbar-thin min-h-0 flex-1 overflow-y-auto">
                        {{-- Current stock --}}
                        <div class="p-5">
                            <div class="flex items-end justify-between gap-4">
                                <div>
                                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Available now</p>
                                    <p class="tabular mt-1 text-4xl font-semibold tracking-tight" x-bind:class="{ 'text-red-600 dark:text-red-400': status(drawerProduct) === 'out', 'text-amber-600 dark:text-amber-400': status(drawerProduct) === 'low', 'text-zinc-950 dark:text-white': status(drawerProduct) === 'available' }" x-text="drawerProduct.stock"></p>
                                </div>
                                <div class="pb-1 text-right">
                                    <span x-show="status(drawerProduct) === 'available'"><x-ui.badge tone="brand" dot>Available</x-ui.badge></span>
                                    <span x-show="status(drawerProduct) === 'low'"><x-ui.badge tone="amber" dot>Low stock</x-ui.badge></span>
                                    <span x-show="status(drawerProduct) === 'out'"><x-ui.badge tone="red" dot>Out of stock</x-ui.badge></span>
                                    <p class="tabular mt-1.5 text-xs text-zinc-500">Minimum <span x-text="drawerProduct.min_stock"></span> · worth <span x-text="rs(drawerProduct.stock * drawerProduct.purchase_price)"></span></p>
                                </div>
                            </div>
                            <div class="mt-5 grid grid-cols-3 divide-x divide-zinc-100 rounded-xl bg-zinc-50 py-3 text-center dark:divide-zinc-800 dark:bg-zinc-800/40">
                                <div><p class="tabular text-lg font-semibold" x-text="drawerStats.sold"></p><p class="text-xs text-zinc-500">Sold</p></div>
                                <div><p class="tabular text-lg font-semibold" x-text="drawerStats.received"></p><p class="text-xs text-zinc-500">Received</p></div>
                                <div><p class="tabular text-lg font-semibold" x-bind:class="drawerStats.lost && 'text-red-600 dark:text-red-400'" x-text="drawerStats.lost"></p><p class="text-xs text-zinc-500">Damaged or lost</p></div>
                            </div>
                            <p class="mt-2 text-center text-xs text-zinc-400">Last 30 days</p>
                        </div>

                        {{-- Timeline --}}
                        <div class="border-t border-zinc-100 px-5 pt-4 pb-6 dark:border-zinc-800">
                            <h3 class="text-xs font-semibold tracking-wide text-zinc-400 uppercase">Stock movement</h3>
                            <ol class="relative mt-4 space-y-5 before:absolute before:top-2 before:bottom-2 before:left-[5px] before:w-px before:bg-zinc-200 dark:before:bg-zinc-800">
                                <template x-for="m in drawerMovements" :key="m.id">
                                    <li class="relative flex gap-4 pl-6">
                                        <span class="absolute top-1.5 left-0 size-[11px] rounded-full ring-4 ring-white dark:ring-zinc-900" x-bind:class="{ 'bg-brand-500': m.quantity > 0, 'bg-zinc-400': m.quantity < 0 && ! ['damaged', 'lost'].includes(m.type), 'bg-red-500': ['damaged', 'lost'].includes(m.type) }"></span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-medium text-zinc-900 dark:text-white"><span x-text="typeLabel(m.type)"></span> <span class="tabular font-mono text-xs font-normal text-zinc-400" x-text="m.reference"></span></p>
                                            <p class="text-xs text-zinc-500"><span x-text="when(m.created_at)"></span> · <span x-text="m.user"></span></p>
                                            <p x-show="m.note" class="mt-1 text-xs text-zinc-600 dark:text-zinc-400" x-text="m.note"></p>
                                        </div>
                                        <div class="shrink-0 text-right">
                                            <p class="tabular text-sm font-semibold" x-bind:class="m.quantity > 0 ? 'text-brand-700 dark:text-brand-400' : 'text-zinc-900 dark:text-white'" x-text="signed(m.quantity)"></p>
                                            <p class="tabular text-xs text-zinc-400">→ <span x-text="m.balance_after"></span></p>
                                        </div>
                                    </li>
                                </template>
                            </ol>
                        </div>
                    </div>

                    <footer class="flex gap-2 border-t border-zinc-100 p-4 dark:border-zinc-800">
                        @can('products.manage')
                            <x-ui.button variant="secondary" class="flex-1" :href="route('products')" x-bind:href="'{{ route('products') }}?edit=' + drawerProduct.product_id" icon="square-pen">Edit product</x-ui.button>
                        @endcan
                        <x-ui.button class="flex-1" icon="sliders-horizontal" x-on:click="openAdjust(drawerProduct)">Adjust stock</x-ui.button>
                    </footer>
                </div>
            </template>
        </aside>
    </div>
</template>
