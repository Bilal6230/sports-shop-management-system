<div class="card overflow-hidden">
    {{-- Toolbar --}}
    <div class="flex flex-col gap-3 border-b border-zinc-100 p-4 lg:flex-row lg:items-center dark:border-zinc-800">
        <div class="relative flex-1 lg:max-w-xs">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
            <input type="search" x-model.debounce.150ms="search" placeholder="Search reference, supplier, product" class="field pl-9" aria-label="Search purchases">
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div class="relative">
                <select x-model="filterSupplier" class="field h-10 w-auto appearance-none py-0 pr-8" aria-label="Supplier">
                    <option value="">All suppliers</option>
                    <template x-for="s in suppliers" :key="s"><option x-bind:value="s" x-text="s"></option></template>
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
    <ul x-show="! loading" x-cloak class="divide-y divide-zinc-100 md:hidden dark:divide-zinc-800">
        <template x-for="p in rows" :key="p.id">
            <li>
                <button type="button" x-on:click="view(p)" class="flex w-full items-center gap-3 px-4 py-3 text-left">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400"><x-icon name="truck" class="size-5" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium text-zinc-900 dark:text-white" x-text="p.supplier"></span>
                        <span class="tabular block truncate text-xs text-zinc-500"><span x-text="p.reference"></span> · <span x-text="when(p.created_at)"></span></span>
                    </span>
                    <span class="shrink-0 text-right">
                        <span class="tabular block text-sm font-semibold" x-text="rs(p.total)"></span>
                        <span class="tabular block text-xs text-zinc-500" x-text="units(p) + ' units'"></span>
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
                    <th class="px-3 py-3 font-medium">Supplier</th>
                    <th class="px-3 py-3 font-medium">Products</th>
                    <th class="px-3 py-3 text-right font-medium">Units</th>
                    <th class="px-3 py-3 font-medium">Paid from</th>
                    <th class="px-3 py-3 text-right font-medium">Total</th>
                    <th class="py-3 pr-4 pl-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody x-show="loading" class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @for ($i = 0; $i < 6; $i++)
                    <tr><td class="px-4 py-4" colspan="7"><div class="flex items-center gap-6"><div class="skeleton h-8 w-28"></div><div class="skeleton h-3.5 w-1/4"></div><div class="skeleton h-3.5 w-1/5"></div><div class="skeleton ml-auto h-3.5 w-20"></div></div></td></tr>
                @endfor
            </tbody>
            <tbody x-show="! loading" x-cloak class="divide-y divide-zinc-100 dark:divide-zinc-800">
                <template x-for="p in rows" :key="p.id">
                    <tr class="group cursor-pointer transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30" x-on:click="view(p)">
                        <td class="py-3 pr-3 pl-4">
                            <p class="tabular font-mono text-xs font-semibold text-zinc-900 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-400" x-text="p.reference"></p>
                            <p class="text-xs text-zinc-500" x-text="when(p.created_at)"></p>
                        </td>
                        <td class="px-3 py-3">
                            <p class="font-medium text-zinc-900 dark:text-white" x-text="p.supplier"></p>
                            <p class="tabular text-xs text-zinc-500" x-text="p.supplier_invoice ? 'Bill ' + p.supplier_invoice : 'No supplier bill'"></p>
                        </td>
                        <td class="max-w-[280px] px-3 py-3">
                            <p class="truncate text-zinc-700 dark:text-zinc-300" x-text="p.items[0].name"></p>
                            <p class="text-xs text-zinc-500" x-show="p.items.length > 1" x-text="'and ' + (p.items.length - 1) + ' more'"></p>
                        </td>
                        <td class="tabular px-3 py-3 text-right text-zinc-700 dark:text-zinc-300" x-text="units(p)"></td>
                        <td class="px-3 py-3">
                            <span class="inline-flex items-center gap-1.5 text-zinc-700 dark:text-zinc-300">
                                <span x-show="p.paid_from === 'Cash'"><x-icon name="banknote" class="text-zinc-400" /></span>
                                <span x-show="p.paid_from !== 'Cash'"><x-icon name="landmark" class="text-zinc-400" /></span>
                                <span x-text="p.paid_from"></span>
                            </span>
                        </td>
                        <td class="tabular px-3 py-3 text-right font-semibold text-zinc-900 dark:text-white" x-text="rs(p.total)"></td>
                        <td class="py-3 pr-4 pl-3 text-right" x-on:click.stop>
                            <x-ui.button variant="ghost" size="sm" icon="printer" x-on:click="print(p)">Print</x-ui.button>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <div x-show="! loading && ! filtered.length" x-cloak>
        <x-ui.empty-state icon="truck" title="No purchases found" description="Nothing matches these filters. Try another supplier or a longer date range.">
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
