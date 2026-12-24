<div class="card overflow-hidden">
    <div class="flex flex-col gap-3 border-b border-zinc-100 p-4 lg:flex-row lg:items-center dark:border-zinc-800">
        <div class="relative flex-1 lg:max-w-xs">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
            <input type="search" x-model.debounce.150ms="search" placeholder="Invoice number, product or cashier" class="field pl-9" aria-label="Search sales">
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div class="flex h-10 items-center rounded-(--radius-control) bg-zinc-100 p-1 text-sm dark:bg-zinc-800" role="radiogroup" aria-label="Date range">
                @foreach (['today' => 'Today', '7d' => '7 days', '30d' => '30 days', 'all' => 'All'] as $value => $label)
                    <button type="button" role="radio" x-bind:aria-checked="range === '{{ $value }}'" x-on:click="range = '{{ $value }}'" x-bind:class="range === '{{ $value }}' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400'" class="h-full rounded-lg px-3 font-medium transition">{{ $label }}</button>
                @endforeach
            </div>
            <div class="relative">
                <select x-model="filterMethod" class="field h-10 w-auto appearance-none py-0 pr-8" aria-label="Payment method">
                    <option value="">All payments</option>
                    <template x-for="m in methods" :key="m"><option x-bind:value="m" x-text="m"></option></template>
                </select>
                <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-zinc-400" />
            </div>
            <div class="relative">
                <select x-model="filterStatus" class="field h-10 w-auto appearance-none py-0 pr-8" aria-label="Status">
                    <option value="">Any status</option>
                    @foreach ($statusBadges as $value => [$tone, $label])
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-zinc-400" />
            </div>
        </div>
    </div>

    {{-- List (phones) --}}
    <ul x-show="! loading" x-cloak class="divide-y divide-zinc-100 md:hidden dark:divide-zinc-800">
        <template x-for="s in rows" :key="s.id">
            <li>
                <button type="button" x-on:click="open(s.id)" class="flex w-full items-center gap-3 px-4 py-3 text-left">
                    <span class="min-w-0 flex-1">
                        <span class="tabular block font-mono text-sm font-semibold text-zinc-900 dark:text-white" x-text="s.invoice"></span>
                        <span class="block truncate text-xs text-zinc-500"><span x-text="when(s.created_at)"></span> · <span x-text="s.payment"></span></span>
                    </span>
                    <span class="shrink-0 text-right">
                        <span class="tabular block text-sm font-semibold" x-text="rs(s.total)"></span>
                        <span class="block text-xs" x-bind:class="{ 'text-zinc-500': s.status === 'completed', 'text-amber-600': s.status === 'partial', 'text-red-600': s.status === 'returned', 'text-violet-600': s.status === 'exchanged' }" x-text="statusLabel(s.status)"></span>
                    </span>
                </button>
            </li>
        </template>
    </ul>

    <div class="scrollbar-thin hidden overflow-x-auto md:block">
        <table class="w-full min-w-[900px] text-sm whitespace-nowrap">
            <thead class="bg-zinc-50/95 text-left text-xs text-zinc-500 dark:bg-zinc-900/95 dark:text-zinc-400">
                <tr class="border-b border-zinc-100 dark:border-zinc-800">
                    <th class="py-3 pr-3 pl-4 font-medium">Invoice</th>
                    <th class="px-3 py-3 font-medium">Items</th>
                    <th class="px-3 py-3 font-medium">Payment</th>
                    <th class="px-3 py-3 font-medium">Cashier</th>
                    <th class="px-3 py-3 text-right font-medium">Total</th>
                    <th class="px-3 py-3 font-medium">Status</th>
                    <th class="py-3 pr-4 pl-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody x-show="loading" class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @for ($i = 0; $i < 7; $i++)
                    <tr><td class="px-4 py-4" colspan="7"><div class="flex items-center gap-6"><div class="skeleton h-8 w-28"></div><div class="skeleton h-3.5 w-1/4"></div><div class="skeleton h-3.5 w-20"></div><div class="skeleton ml-auto h-5 w-20 rounded-full"></div></div></td></tr>
                @endfor
            </tbody>
            <tbody x-show="! loading" x-cloak class="divide-y divide-zinc-100 dark:divide-zinc-800">
                <template x-for="s in rows" :key="s.id">
                    <tr class="group cursor-pointer transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30" x-on:click="open(s.id)">
                        <td class="py-3 pr-3 pl-4">
                            <p class="tabular font-mono text-xs font-semibold text-zinc-900 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-400" x-text="s.invoice"></p>
                            <p class="text-xs text-zinc-500" x-text="when(s.created_at)"></p>
                        </td>
                        <td class="max-w-[300px] px-3 py-3">
                            <p class="truncate text-zinc-700 dark:text-zinc-300" x-text="s.items[0].name + (s.items[0].qty > 1 ? ' × ' + s.items[0].qty : '')"></p>
                            <p class="text-xs text-zinc-500" x-text="s.items.length > 1 ? 'and ' + (s.items.length - 1) + ' more · ' + units(s) + ' units' : (s.items[0].price_type === 'wholesale' ? 'Wholesale price' : 'Retail price')"></p>
                        </td>
                        <td class="px-3 py-3 text-zinc-700 dark:text-zinc-300" x-text="s.payment"></td>
                        <td class="px-3 py-3 text-zinc-700 dark:text-zinc-300" x-text="s.cashier"></td>
                        <td class="tabular px-3 py-3 text-right">
                            <p class="font-semibold text-zinc-900 dark:text-white" x-text="rs(s.total)"></p>
                            <p class="text-xs text-zinc-500" x-show="net(s) !== s.total" x-text="'net ' + rs(net(s))"></p>
                            <p class="text-xs text-zinc-500" x-show="s.discount && net(s) === s.total" x-text="rs(s.discount) + ' off'"></p>
                        </td>
                        <td class="px-3 py-3">
                            @foreach ($statusBadges as $value => [$tone, $label])
                                <span x-show="s.status === '{{ $value }}'"><x-ui.badge :tone="$tone" dot>{{ $label }}</x-ui.badge></span>
                            @endforeach
                        </td>
                        <td class="py-3 pr-4 pl-3 text-right" x-on:click.stop>
                            <div class="flex justify-end gap-1 opacity-70 transition group-hover:opacity-100">
                                <x-ui.button variant="ghost" size="sm" icon="printer" x-on:click="reprint(s)" aria-label="Reprint">Reprint</x-ui.button>
                                @can('sales.return')
                                    <x-ui.button variant="secondary" size="sm" icon="rotate-ccw" x-bind:disabled="! returnable(s)" x-on:click="openReturn(s)">Return</x-ui.button>
                                @endcan
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <div x-show="! loading && ! filtered.length" x-cloak>
        <x-ui.empty-state icon="receipt-text" title="No sales found" description="Nothing matches these filters. Try another date range or clear the search.">
            <x-ui.button variant="secondary" x-on:click="resetFilters()">Show all sales</x-ui.button>
        </x-ui.empty-state>
    </div>

    <div class="flex items-center justify-between gap-3 border-t border-zinc-100 px-4 py-3 text-sm dark:border-zinc-800">
        <p class="tabular text-zinc-500 dark:text-zinc-400" x-text="rangeLabel"></p>
        <div class="flex items-center gap-1">
            <x-ui.button variant="secondary" size="sm" icon="chevron-left" x-bind:disabled="page === 1" x-on:click="page--">Previous</x-ui.button>
            <span class="tabular hidden px-2 text-zinc-500 sm:block">Page <span x-text="page"></span> of <span x-text="pageCount"></span></span>
            <x-ui.button variant="secondary" size="sm" icon-right="chevron-right" x-bind:disabled="page === pageCount" x-on:click="page++">Next</x-ui.button>
        </div>
    </div>
</div>
