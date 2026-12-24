<div class="space-y-4">
    {{-- Reorder callout --}}
    <div x-show="! loading && reorderList.length" x-cloak class="flex flex-col gap-3 rounded-(--radius-card) border border-amber-200 bg-amber-50/70 p-4 sm:flex-row sm:items-center dark:border-amber-500/20 dark:bg-amber-500/5">
        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300"><x-icon name="truck" class="size-5" /></span>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-amber-950 dark:text-amber-100"><span x-text="reorderList.length"></span> <span x-text="reorderList.length === 1 ? 'item needs' : 'items need'"></span> reordering</p>
            <p class="mt-0.5 truncate text-sm text-amber-800/80 dark:text-amber-200/70" x-text="reorderList.slice(0, 4).map(fullName).join(', ') + (reorderList.length > 4 ? ' and ' + (reorderList.length - 4) + ' more' : '')"></p>
        </div>
        @can('purchases.manage')
            <x-ui.button variant="secondary" size="sm" :href="route('purchases')" icon="plus">Record a purchase</x-ui.button>
        @endcan
    </div>

    <div class="card overflow-hidden">
        {{-- Toolbar --}}
        <div class="flex flex-col gap-3 border-b border-zinc-100 p-4 lg:flex-row lg:items-center dark:border-zinc-800">
            <div class="relative flex-1 lg:max-w-xs">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
                <input type="search" x-model.debounce.150ms="search" placeholder="Search product, size, barcode" class="field pl-9" aria-label="Search stock">
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <select x-model="filterCategory" class="field h-10 w-auto appearance-none py-0 pr-8" aria-label="Category">
                        <option value="">All categories</option>
                        <template x-for="c in categories" :key="c.id"><option x-bind:value="c.id" x-text="c.name"></option></template>
                    </select>
                    <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-zinc-400" />
                </div>
                <div class="flex h-10 items-center rounded-(--radius-control) bg-zinc-100 p-1 text-sm dark:bg-zinc-800" role="radiogroup" aria-label="Stock level">
                    @foreach (['' => 'All', 'available' => 'Available', 'low' => 'Low', 'out' => 'Out'] as $value => $label)
                        <button type="button" role="radio" x-bind:aria-checked="filterStock === '{{ $value }}'" x-on:click="filterStock = '{{ $value }}'" x-bind:class="filterStock === '{{ $value }}' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400'" class="h-full rounded-lg px-3 font-medium transition">{{ $label }}</button>
                    @endforeach
                </div>
                <button type="button" x-show="search || filterCategory || filterStock" x-cloak x-on:click="resetFilters()" class="inline-flex h-10 items-center gap-1.5 rounded-lg px-2 text-sm font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-white">
                    <x-icon name="x" /> Clear filters
                </button>
            </div>
        </div>

        {{-- Card list (phones) --}}
        <ul x-show="! loading" x-cloak class="divide-y divide-zinc-100 md:hidden dark:divide-zinc-800">
            <template x-for="p in rows" :key="p.id">
                <li>
                    <button type="button" x-on:click="openDrawer(p)" class="flex w-full items-center gap-3 px-4 py-3 text-left">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl" x-bind:class="tone(p.tone)">
                            <x-ui.dynamic-icon expr="p.icon" :names="$categoryIcons" class="size-5" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center text-sm font-medium text-zinc-900 dark:text-white"><span class="truncate" x-text="p.name"></span><span x-show="p.size" class="tabular ml-1.5 shrink-0 rounded-md bg-zinc-100 px-1.5 py-px text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200" x-text="p.size"></span></span>
                            <span class="tabular block truncate text-xs text-zinc-500 dark:text-zinc-400"><span x-text="p.code"></span> · min <span x-text="p.min_stock"></span></span>
                        </span>
                        <span class="shrink-0 text-right">
                            <span class="tabular block text-lg leading-tight font-semibold" x-bind:class="{ 'text-red-600 dark:text-red-400': status(p) === 'out', 'text-amber-600 dark:text-amber-400': status(p) === 'low', 'text-zinc-900 dark:text-white': status(p) === 'available' }" x-text="p.stock"></span>
                            <span class="block text-xs text-zinc-500" x-text="statusLabel(p)"></span>
                        </span>
                    </button>
                </li>
            </template>
        </ul>

        {{-- Table (tablet and desktop) --}}
        <div class="scrollbar-thin hidden overflow-x-auto md:block">
            <table class="w-full min-w-[880px] text-sm whitespace-nowrap">
                <thead class="bg-zinc-50/95 text-left text-xs text-zinc-500 dark:bg-zinc-900/95 dark:text-zinc-400">
                    <tr class="border-b border-zinc-100 dark:border-zinc-800">
                        @foreach ([['name', 'Product', 'left pl-4'], ['category', 'Category', 'left'], ['stock', 'Available', 'left'], ['value', 'Stock value', 'right'], ['moved', 'Last movement', 'left'], ['status', 'Status', 'left']] as [$key, $label, $align])
                            <th class="px-3 py-3 font-medium text-{{ $align }}" x-bind:aria-sort="ariaSort('{{ $key }}')">
                                <button type="button" x-on:click="sortBy('{{ $key }}')" class="group inline-flex items-center gap-1 hover:text-zinc-900 dark:hover:text-white">
                                    {{ $label }}
                                    <span x-show="sortKey !== '{{ $key }}'" class="opacity-0 group-hover:opacity-60"><x-icon name="chevrons-up-down" class="size-3.5" /></span>
                                    <span x-show="sortKey === '{{ $key }}' && sortDir === 'asc'" x-cloak><x-icon name="arrow-up" class="size-3.5 text-brand-600" /></span>
                                    <span x-show="sortKey === '{{ $key }}' && sortDir === 'desc'" x-cloak><x-icon name="arrow-down" class="size-3.5 text-brand-600" /></span>
                                </button>
                            </th>
                        @endforeach
                        <th class="py-3 pr-4"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>

                <tbody x-show="loading" class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @for ($i = 0; $i < 6; $i++)
                        <tr><td class="py-3 pr-4 pl-4" colspan="7"><div class="flex items-center gap-3"><div class="skeleton size-10 rounded-xl"></div><div class="flex-1 space-y-2"><div class="skeleton h-3.5 w-1/3"></div><div class="skeleton h-3 w-1/5"></div></div><div class="skeleton h-4 w-32"></div><div class="skeleton h-4 w-20"></div></div></td></tr>
                    @endfor
                </tbody>

                <tbody x-show="! loading" x-cloak class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    <template x-for="p in rows" :key="p.id">
                        <tr class="group transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                            <td class="py-3 pr-3 pl-4">
                                <button type="button" x-on:click="openDrawer(p)" class="flex items-center gap-3 text-left">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xl" x-bind:class="tone(p.tone)">
                                        <x-ui.dynamic-icon expr="p.icon" :names="$categoryIcons" class="size-5" />
                                    </span>
                                    <span>
                                        <span class="flex max-w-[300px] items-center font-medium text-zinc-900 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-400"><span class="truncate" x-text="p.name"></span><span x-show="p.size" class="tabular ml-1.5 shrink-0 rounded-md bg-zinc-100 px-1.5 py-px text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200" x-text="p.size"></span></span>
                                        <span class="tabular block text-xs text-zinc-500 dark:text-zinc-400"><span x-text="p.code"></span><span x-show="p.brand" x-text="' · ' + p.brand"></span><span x-show="! p.is_active" class="text-zinc-400"> · inactive</span></span>
                                    </span>
                                </button>
                            </td>
                            <td class="px-3 py-3 text-zinc-600 dark:text-zinc-300" x-text="p.category"></td>
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="tabular w-8 text-right text-base font-semibold" x-bind:class="{ 'text-red-600 dark:text-red-400': status(p) === 'out', 'text-amber-600 dark:text-amber-400': status(p) === 'low', 'text-zinc-900 dark:text-white': status(p) === 'available' }" x-text="p.stock"></span>
                                    <div class="w-24">
                                        <div class="h-1.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                            <div class="h-full rounded-full transition-all" x-bind:style="`width: ${meter(p)}%`" x-bind:class="{ 'bg-red-500': status(p) === 'out', 'bg-amber-500': status(p) === 'low', 'bg-brand-500': status(p) === 'available' }"></div>
                                        </div>
                                        <p class="tabular mt-1 text-[11px] text-zinc-400">min <span x-text="p.min_stock"></span></p>
                                    </div>
                                </div>
                            </td>
                            <td class="tabular px-3 py-3 text-right text-zinc-700 dark:text-zinc-300" x-text="rs(p.stock * p.purchase_price)"></td>
                            <td class="px-3 py-3">
                                <template x-if="p.last_movement">
                                    <div>
                                        <p class="text-zinc-700 dark:text-zinc-300"><span x-text="typeLabel(p.last_movement.type)"></span> <span class="tabular font-medium" x-bind:class="p.last_movement.quantity > 0 ? 'text-brand-700 dark:text-brand-400' : 'text-zinc-500'" x-text="signed(p.last_movement.quantity)"></span></p>
                                        <p class="text-xs text-zinc-400" x-text="ago(p.last_movement.created_at)"></p>
                                    </div>
                                </template>
                            </td>
                            <td class="px-3 py-3">
                                <span x-show="status(p) === 'available'"><x-ui.badge tone="brand" dot>Available</x-ui.badge></span>
                                <span x-show="status(p) === 'low'"><x-ui.badge tone="amber" dot>Low stock</x-ui.badge></span>
                                <span x-show="status(p) === 'out'"><x-ui.badge tone="red" dot>Out of stock</x-ui.badge></span>
                            </td>
                            <td class="py-3 pr-4 text-right">
                                <div class="flex justify-end gap-1">
                                    <x-ui.button variant="ghost" size="sm" icon="history" x-on:click="openDrawer(p)">History</x-ui.button>
                                    <x-ui.button variant="secondary" size="sm" icon="sliders-horizontal" x-on:click="openAdjust(p)">Adjust</x-ui.button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <div x-show="! items.length" x-cloak>
            <x-ui.empty-state icon="boxes" title="No stock yet" description="Stock appears here once you add products with their opening stock.">
                @can('products.manage')
                    <x-ui.button icon="plus" :href="route('products')">Go to Products</x-ui.button>
                @endcan
            </x-ui.empty-state>
        </div>

        <div x-show="items.length && ! filtered.length" x-cloak>
            <x-ui.empty-state icon="search" title="No products match" description="Try a different search or clear the filters to see all stock.">
                <x-ui.button variant="secondary" x-on:click="resetFilters()">Clear filters</x-ui.button>
            </x-ui.empty-state>
        </div>

        <div class="flex items-center justify-between gap-3 border-t border-zinc-100 px-4 py-3 text-sm dark:border-zinc-800">
            <p class="tabular text-zinc-500 dark:text-zinc-400" x-text="rangeLabel(filtered.length, page)"></p>
            <div class="flex items-center gap-1">
                <x-ui.button variant="secondary" size="sm" icon="chevron-left" x-bind:disabled="page === 1" x-on:click="page--">Previous</x-ui.button>
                <template x-for="n in pageCount" :key="n">
                    <button type="button" x-on:click="page = n" x-bind:aria-current="page === n ? 'page' : null" x-bind:class="page === n ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800'" class="tabular hidden size-8 rounded-lg text-sm font-medium sm:block" x-text="n"></button>
                </template>
                <x-ui.button variant="secondary" size="sm" icon-right="chevron-right" x-bind:disabled="page === pageCount" x-on:click="page++">Next</x-ui.button>
            </div>
        </div>
    </div>
</div>
