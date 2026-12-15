<div class="card overflow-hidden">
    {{-- Toolbar --}}
    <div class="flex flex-col gap-3 border-b border-zinc-100 p-4 lg:flex-row lg:items-center dark:border-zinc-800">
        <div class="relative flex-1 lg:max-w-xs">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
            <input type="search" x-model.debounce.150ms="search" placeholder="Search name, code, barcode, brand" class="field pl-9" aria-label="Search products">
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <div class="relative">
                <select x-model="filterCategory" class="field h-10 w-auto appearance-none py-0 pr-8" aria-label="Category">
                    <option value="">All categories</option>
                    <template x-for="c in categories" :key="c.id"><option x-bind:value="c.id" x-text="c.name"></option></template>
                </select>
                <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-zinc-400" />
            </div>
            <div class="relative">
                <select x-model="filterBrand" class="field h-10 w-auto appearance-none py-0 pr-8" aria-label="Brand">
                    <option value="">All brands</option>
                    <template x-for="b in brands" :key="b.id"><option x-bind:value="b.name" x-text="b.name"></option></template>
                </select>
                <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-zinc-400" />
            </div>
            <div class="relative">
                <select x-model="filterStock" class="field h-10 w-auto appearance-none py-0 pr-8" aria-label="Stock level">
                    <option value="">Any stock level</option>
                    <option value="available">In stock</option>
                    <option value="low">Low stock</option>
                    <option value="out">Out of stock</option>
                </select>
                <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-zinc-400" />
            </div>

            <div class="flex h-10 items-center rounded-(--radius-control) bg-zinc-100 p-1 text-sm dark:bg-zinc-800" role="radiogroup" aria-label="Status">
                @foreach (['active' => 'Active', 'inactive' => 'Inactive', 'all' => 'All'] as $value => $label)
                    <button type="button" role="radio" x-bind:aria-checked="filterStatus === '{{ $value }}'" x-on:click="filterStatus = '{{ $value }}'" x-bind:class="filterStatus === '{{ $value }}' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400'" class="h-full rounded-lg px-3 font-medium transition">{{ $label }}</button>
                @endforeach
            </div>

            <button type="button" x-show="activeFilterCount || search" x-cloak x-on:click="resetFilters()" class="inline-flex h-10 items-center gap-1.5 rounded-lg px-2 text-sm font-medium text-zinc-500 hover:text-zinc-900 dark:hover:text-white">
                <x-icon name="x" /> Clear filters
            </button>
        </div>

        {{-- Column picker --}}
        <div class="relative hidden md:block lg:ml-auto" x-data="{ open: false }" x-on:click.outside="open = false">
            <x-ui.button variant="secondary" icon="columns-3" x-on:click="open = ! open">Columns</x-ui.button>
            <div x-show="open" x-cloak x-transition.origin.top.right class="absolute right-0 z-20 mt-2 w-52 rounded-xl bg-white p-1.5 shadow-(--shadow-pop) ring-1 ring-zinc-900/5 dark:bg-zinc-900 dark:ring-white/10">
                @foreach (['category' => 'Category', 'brand' => 'Brand', 'barcode' => 'Barcode', 'purchase' => 'Purchase price', 'wholesale' => 'Wholesale price', 'margin' => 'Margin', 'stock' => 'Stock'] as $key => $label)
                    <label class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800">
                        <input type="checkbox" x-model="columns.{{ $key }}" class="size-4 rounded accent-brand-600"> {{ $label }}
                    </label>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Bulk actions --}}
    <div x-show="selected.length" x-cloak x-transition class="flex items-center gap-3 border-b border-brand-100 bg-brand-50/70 px-4 py-2.5 text-sm dark:border-brand-500/20 dark:bg-brand-500/10">
        <span class="font-medium text-brand-900 dark:text-brand-200"><span class="tabular" x-text="selected.length"></span> selected</span>
        <div class="ml-auto flex gap-2">
            <x-ui.button variant="secondary" size="sm" icon="file-down" x-on:click="exportSelected()">Export CSV</x-ui.button>
            <x-ui.button variant="secondary" size="sm" icon="power" x-on:click="askStatus(selected, true)">Activate</x-ui.button>
            <x-ui.button variant="secondary" size="sm" icon="power-off" x-on:click="askStatus(selected, false)">Deactivate</x-ui.button>
            <x-ui.button variant="ghost" size="sm" x-on:click="selected = []">Cancel</x-ui.button>
        </div>
    </div>

    {{-- Card list (phones) --}}
    <ul x-show="! loading" x-cloak class="divide-y divide-zinc-100 md:hidden dark:divide-zinc-800">
        <template x-for="p in rows" :key="p.id">
            <li class="flex items-center gap-3 px-4 py-3" x-bind:class="! p.is_active && 'opacity-60'">
                <input type="checkbox" x-bind:checked="selected.includes(p.id)" x-on:change="toggle(p.id)" class="size-4 shrink-0 rounded accent-brand-600" x-bind:aria-label="'Select ' + p.name">
                <button type="button" x-on:click="openEdit(p)" class="flex min-w-0 flex-1 items-center gap-3 text-left">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl" x-bind:class="tone(p.tone)">
                        <x-ui.dynamic-icon expr="p.icon" :names="$categoryIcons" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium text-zinc-900 dark:text-white" x-text="p.name"></span>
                        <span class="tabular block truncate text-xs text-zinc-500 dark:text-zinc-400"><span x-text="p.code"></span> · <span x-text="p.brand"></span></span>
                    </span>
                    <span class="shrink-0 text-right">
                        <span class="tabular block text-sm font-semibold text-zinc-900 dark:text-white" x-text="rs(p.retail_price)"></span>
                        <span class="tabular block text-xs" x-bind:class="{ 'text-red-600 dark:text-red-400': stockStatus(p) === 'out', 'text-amber-600 dark:text-amber-400': stockStatus(p) === 'low', 'text-zinc-500': stockStatus(p) === 'available' }" x-text="p.is_active ? (p.stock === 0 ? 'Out of stock' : p.stock + ' in stock') : 'Inactive'"></span>
                    </span>
                </button>
            </li>
        </template>
    </ul>

    {{-- Table (tablet and desktop) --}}
    <div class="scrollbar-thin hidden overflow-x-auto md:block">
        <table class="w-full min-w-[920px] text-sm whitespace-nowrap">
            <thead class="sticky top-0 z-10 bg-zinc-50/95 text-left text-xs text-zinc-500 backdrop-blur dark:bg-zinc-900/95 dark:text-zinc-400">
                <tr class="border-b border-zinc-100 dark:border-zinc-800">
                    <th class="w-10 py-3 pl-4"><input type="checkbox" x-bind:checked="allOnPageSelected" x-on:change="toggleAll()" class="size-4 rounded accent-brand-600" aria-label="Select all on this page"></th>
                    @php
                        $sortable = fn ($key, $label, $align = 'left', $show = null) => compact('key', 'label', 'align', 'show');
                        $headers = [
                            $sortable('name', 'Product'),
                            $sortable('category', 'Category', 'left', 'columns.category'),
                            $sortable('brand', 'Brand', 'left', 'columns.brand'),
                            $sortable('barcode', 'Barcode', 'left', 'columns.barcode'),
                            $sortable('purchase_price', 'Purchase', 'right', 'columns.purchase'),
                            $sortable('retail_price', 'Retail', 'right'),
                            $sortable('wholesale_price', 'Wholesale', 'right', 'columns.wholesale'),
                            $sortable('margin', 'Margin', 'right', 'columns.margin'),
                            $sortable('stock', 'Stock', 'right', 'columns.stock'),
                        ];
                    @endphp
                    @foreach ($headers as $h)
                        <th class="px-3 py-3 font-medium {{ $h['align'] === 'right' ? 'text-right' : '' }}" @if ($h['show']) x-show="{{ $h['show'] }}" @endif x-bind:aria-sort="ariaSort('{{ $h['key'] }}')">
                            <button type="button" x-on:click="sortBy('{{ $h['key'] }}')" class="group inline-flex items-center gap-1 hover:text-zinc-900 dark:hover:text-white">
                                {{ $h['label'] }}
                                <span x-show="sortKey !== '{{ $h['key'] }}'" class="opacity-0 group-hover:opacity-60"><x-icon name="chevrons-up-down" class="size-3.5" /></span>
                                <span x-show="sortKey === '{{ $h['key'] }}' && sortDir === 'asc'" x-cloak><x-icon name="arrow-up" class="size-3.5 text-brand-600" /></span>
                                <span x-show="sortKey === '{{ $h['key'] }}' && sortDir === 'desc'" x-cloak><x-icon name="arrow-down" class="size-3.5 text-brand-600" /></span>
                            </button>
                        </th>
                    @endforeach
                    <th class="px-3 py-3 font-medium">Status</th>
                    <th class="w-12 py-3 pr-4"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>

            {{-- Loading skeleton --}}
            <tbody x-show="loading" class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @for ($i = 0; $i < 6; $i++)
                    <tr><td class="py-4 pl-4"><div class="skeleton size-4"></div></td><td class="px-3 py-3" colspan="11"><div class="flex items-center gap-3"><div class="skeleton size-10 rounded-xl"></div><div class="flex-1 space-y-2"><div class="skeleton h-3.5 w-1/3"></div><div class="skeleton h-3 w-1/5"></div></div><div class="skeleton h-4 w-24"></div><div class="skeleton h-4 w-20"></div></div></td></tr>
                @endfor
            </tbody>

            <tbody x-show="! loading" x-cloak class="divide-y divide-zinc-100 dark:divide-zinc-800">
                <template x-for="p in rows" :key="p.id">
                    <tr class="group transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30" x-bind:class="{ 'bg-brand-50/40 dark:bg-brand-500/5': selected.includes(p.id), 'opacity-60': ! p.is_active }">
                        <td class="py-3 pl-4"><input type="checkbox" x-bind:checked="selected.includes(p.id)" x-on:change="toggle(p.id)" class="size-4 rounded accent-brand-600" x-bind:aria-label="'Select ' + p.name"></td>
                        <td class="px-3 py-3">
                            <button type="button" x-on:click="openEdit(p)" class="flex items-center gap-3 text-left">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl" x-bind:class="tone(p.tone)">
                                    <x-ui.dynamic-icon expr="p.icon" :names="$categoryIcons" class="size-5" />
                                </span>
                                <span>
                                    <span class="block max-w-[260px] truncate font-medium text-zinc-900 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-400" x-text="p.name"></span>
                                    <span class="tabular block text-xs text-zinc-500 dark:text-zinc-400"><span x-text="p.code"></span> · updated <span x-text="ago(p.updated_at).toLowerCase()"></span></span>
                                </span>
                            </button>
                        </td>
                        <td class="px-3 py-3 text-zinc-600 dark:text-zinc-300" x-show="columns.category" x-text="categoryName(p.category_id)"></td>
                        <td class="px-3 py-3 text-zinc-600 dark:text-zinc-300" x-show="columns.brand" x-text="p.brand"></td>
                        <td class="tabular px-3 py-3 font-mono text-xs text-zinc-500" x-show="columns.barcode" x-text="p.barcode || '—'"></td>
                        <td class="tabular px-3 py-3 text-right text-zinc-600 dark:text-zinc-300" x-show="columns.purchase" x-text="rs(p.purchase_price)"></td>
                        <td class="tabular px-3 py-3 text-right font-semibold text-zinc-900 dark:text-white" x-text="rs(p.retail_price)"></td>
                        <td class="tabular px-3 py-3 text-right text-zinc-600 dark:text-zinc-300" x-show="columns.wholesale" x-text="rs(p.wholesale_price)"></td>
                        <td class="tabular px-3 py-3 text-right" x-show="columns.margin">
                            <span x-bind:class="margin(p) < 20 ? 'text-amber-600 dark:text-amber-400' : 'text-zinc-700 dark:text-zinc-300'" x-text="margin(p).toFixed(1) + '%'"></span>
                        </td>
                        <td class="px-3 py-3 text-right" x-show="columns.stock">
                            <span class="tabular font-medium" x-bind:class="{ 'text-red-600 dark:text-red-400': stockStatus(p) === 'out', 'text-amber-600 dark:text-amber-400': stockStatus(p) === 'low', 'text-zinc-900 dark:text-white': stockStatus(p) === 'available' }" x-text="p.stock"></span>
                            <span class="tabular text-xs text-zinc-400"> / min <span x-text="p.min_stock"></span></span>
                        </td>
                        <td class="px-3 py-3">
                            <span x-show="p.is_active"><x-ui.badge tone="brand" dot>Active</x-ui.badge></span>
                            <span x-show="! p.is_active"><x-ui.badge dot>Inactive</x-ui.badge></span>
                        </td>
                        <td class="py-3 pr-4 text-right">
                            <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                                <button type="button" x-on:click="open = ! open" class="grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200" x-bind:aria-label="'Actions for ' + p.name"><x-icon name="ellipsis" /></button>
                                <div x-show="open" x-cloak x-transition.origin.top.right class="absolute right-0 z-20 mt-1 w-44 rounded-xl bg-white p-1.5 text-left shadow-(--shadow-pop) ring-1 ring-zinc-900/5 dark:bg-zinc-900 dark:ring-white/10">
                                    <button type="button" x-on:click="open = false; openEdit(p)" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800"><x-icon name="square-pen" class="text-zinc-400" /> Edit</button>
                                    <button type="button" x-on:click="open = false; navigator.clipboard?.writeText(p.barcode); toast('Barcode copied.')" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800"><x-icon name="copy" class="text-zinc-400" /> Copy barcode</button>
                                    <div class="my-1 h-px bg-zinc-100 dark:bg-zinc-800"></div>
                                    <button type="button" x-show="p.is_active" x-on:click="open = false; askStatus([p.id], false)" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10"><x-icon name="power-off" /> Deactivate</button>
                                    <button type="button" x-show="! p.is_active" x-on:click="open = false; askStatus([p.id], true)" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800"><x-icon name="power" class="text-zinc-400" /> Activate</button>
                                </div>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>

    </div>

    <div x-show="! loading && ! filtered.length" x-cloak>
        <x-ui.empty-state icon="search" title="No products match" description="Try a different search or clear the filters to see the whole catalogue.">
            <x-ui.button variant="secondary" x-on:click="resetFilters()">Clear filters</x-ui.button>
            <x-ui.button icon="plus" x-on:click="openCreate()">Add product</x-ui.button>
        </x-ui.empty-state>
    </div>

    {{-- Pagination --}}
    <div class="flex items-center justify-between gap-3 border-t border-zinc-100 px-4 py-3 text-sm dark:border-zinc-800">
        <p class="tabular text-zinc-500 dark:text-zinc-400" x-text="rangeLabel"></p>
        <div class="flex items-center gap-1">
            <x-ui.button variant="secondary" size="sm" icon="chevron-left" x-bind:disabled="page === 1" x-on:click="page--">Previous</x-ui.button>
            <template x-for="n in pageCount" :key="n">
                <button type="button" x-on:click="page = n" x-bind:aria-current="page === n ? 'page' : null" x-bind:class="page === n ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-800'" class="tabular hidden size-8 rounded-lg text-sm font-medium sm:block" x-text="n"></button>
            </template>
            <x-ui.button variant="secondary" size="sm" icon-right="chevron-right" x-bind:disabled="page === pageCount" x-on:click="page++">Next</x-ui.button>
        </div>
    </div>
</div>
