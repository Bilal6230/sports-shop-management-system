<div class="card overflow-hidden">
    {{-- Toolbar --}}
    <div class="flex flex-col gap-3 border-b border-zinc-100 p-4 lg:flex-row lg:items-center dark:border-zinc-800">
        <div class="relative flex-1 lg:max-w-xs">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
            <input type="search" x-model.debounce.150ms="search" placeholder="Search party, bill, bilti no., product" class="field pl-9" aria-label="Search purchases">
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div class="relative">
                <select x-model="filterSupplier" class="field h-10 w-auto appearance-none py-0 pr-8" aria-label="Party">
                    <option value="">All parties</option>
                    <template x-for="s in suppliers" :key="s.id"><option x-bind:value="s.id" x-text="s.name"></option></template>
                </select>
                <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-zinc-400" />
            </div>
            <div class="flex h-10 items-center rounded-(--radius-control) bg-zinc-100 p-1 text-sm dark:bg-zinc-800" role="radiogroup" aria-label="Date range">
                @foreach (['30d' => '30 days', '90d' => '90 days', 'all' => 'All time'] as $value => $label)
                    <button type="button" role="radio" x-bind:aria-checked="range === '{{ $value }}'" x-on:click="range = '{{ $value }}'" x-bind:class="range === '{{ $value }}' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400'" class="h-full rounded-lg px-3 font-medium transition">{{ $label }}</button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- List (phones) --}}
    <ul class="divide-y divide-zinc-100 md:hidden dark:divide-zinc-800">
        <template x-for="p in rows" :key="p.id">
            <li>
                <button type="button" x-on:click="view(p)" class="flex w-full items-center gap-3 px-4 py-3 text-left" x-bind:class="p.cancelled && 'opacity-50'">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400"><x-icon name="truck" class="size-5" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium text-zinc-900 dark:text-white" x-text="p.supplier"></span>
                        <span class="tabular block truncate text-xs text-zinc-500"><span x-text="p.reference"></span> · <span x-text="day(p.date)"></span></span>
                    </span>
                    <span class="shrink-0 text-right">
                        <span class="tabular block text-sm font-semibold" x-text="rs(p.total)"></span>
                        <span class="tabular block text-xs text-zinc-500" x-text="p.cancelled ? 'Cancelled' : p.bilti ? 'with bilti ' + rs(p.bilti) : units(p) + ' units'"></span>
                    </span>
                </button>
            </li>
        </template>
    </ul>

    {{-- Table --}}
    <div class="scrollbar-thin hidden overflow-x-auto md:block">
        <table class="w-full min-w-[900px] text-sm whitespace-nowrap">
            <thead class="bg-zinc-50/95 text-left text-xs text-zinc-500 dark:bg-zinc-900/95 dark:text-zinc-400">
                <tr class="border-b border-zinc-100 dark:border-zinc-800">
                    <th class="py-3 pr-3 pl-4 font-medium">Purchase</th>
                    <th class="px-3 py-3 font-medium">Party</th>
                    <th class="px-3 py-3 font-medium">Products</th>
                    <th class="px-3 py-3 text-right font-medium">Units</th>
                    <th class="px-3 py-3 text-right font-medium">Goods</th>
                    <th class="px-3 py-3 text-right font-medium">Bilti</th>
                    <th class="px-3 py-3 text-right font-medium">Total cost</th>
                    <th class="px-3 py-3 font-medium">Payment</th>
                    <th class="py-3 pr-4 pl-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                <template x-for="p in rows" :key="p.id">
                    <tr class="group cursor-pointer transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30" x-bind:class="p.cancelled && 'opacity-50'" x-on:click="view(p)">
                        <td class="py-3 pr-3 pl-4">
                            <p class="tabular font-mono text-xs font-semibold text-zinc-900 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-400" x-text="p.reference"></p>
                            <p class="text-xs text-zinc-500" x-text="day(p.date)"></p>
                        </td>
                        <td class="px-3 py-3">
                            <p class="font-medium text-zinc-900 dark:text-white" x-text="p.supplier"></p>
                            <p class="tabular text-xs text-zinc-500" x-text="p.supplier_invoice ? 'Bill ' + p.supplier_invoice : 'No bill number'"></p>
                        </td>
                        <td class="max-w-[220px] px-3 py-3">
                            <p class="truncate text-zinc-700 dark:text-zinc-300" x-text="p.items[0].name"></p>
                            <p class="text-xs text-zinc-500" x-show="p.items.length > 1" x-text="'and ' + (p.items.length - 1) + ' more'"></p>
                        </td>
                        <td class="tabular px-3 py-3 text-right text-zinc-700 dark:text-zinc-300" x-text="units(p)"></td>
                        <td class="tabular px-3 py-3 text-right text-zinc-700 dark:text-zinc-300" x-text="rs(p.goods_total)"></td>
                        <td class="tabular px-3 py-3 text-right text-zinc-700 dark:text-zinc-300" x-text="p.bilti ? rs(p.bilti) : '–'"></td>
                        <td class="tabular px-3 py-3 text-right font-semibold text-zinc-900 dark:text-white" x-text="rs(p.total)"></td>
                        <td class="px-3 py-3">
                            <template x-if="p.cancelled"><x-ui.badge tone="red">Cancelled</x-ui.badge></template>
                            <template x-if="! p.cancelled && onKhata(p) === 0"><x-ui.badge tone="brand">Paid</x-ui.badge></template>
                            <template x-if="! p.cancelled && onKhata(p) > 0">
                                <span><x-ui.badge tone="amber"><span x-text="p.paid ? 'Part paid' : 'Udhar'"></span></x-ui.badge><span class="tabular mt-1 block text-xs text-zinc-500" x-text="rs(onKhata(p)) + ' on khata'"></span></span>
                            </template>
                        </td>
                        <td class="py-3 pr-4 pl-3 text-right" x-on:click.stop>
                            <x-ui.button variant="ghost" size="sm" icon="printer" x-on:click="print('purchase', p)">Print</x-ui.button>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <div x-show="! purchases.length" x-cloak>
        <x-ui.empty-state icon="truck" title="No purchases yet" description="Record the first one when goods arrive. The stock goes up when you save.">
            <x-ui.button icon="plus" x-on:click="openCreate()">New purchase</x-ui.button>
        </x-ui.empty-state>
    </div>
    <div x-show="purchases.length && ! filtered.length" x-cloak>
        <x-ui.empty-state icon="truck" title="No purchases found" description="Nothing matches these filters. Try another party or a longer date range.">
            <x-ui.button variant="secondary" x-on:click="resetFilters()">Show all purchases</x-ui.button>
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
