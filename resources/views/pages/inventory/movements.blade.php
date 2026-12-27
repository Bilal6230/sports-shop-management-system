<div class="card overflow-hidden">
    {{-- Toolbar --}}
    <div class="flex flex-col gap-3 border-b border-zinc-100 p-4 lg:flex-row lg:items-center dark:border-zinc-800">
        <div class="relative flex-1 lg:max-w-xs">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
            <input type="search" x-model.debounce.150ms="mSearch" placeholder="Search product, reference, note" class="field pl-9" aria-label="Search movements">
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div class="relative">
                <select x-model="mType" class="field h-10 w-auto appearance-none py-0 pr-8" aria-label="Movement type">
                    <option value="">All types</option>
                    @foreach ($types as $key => $type)
                        <option value="{{ $key }}">{{ $type['label'] }}</option>
                    @endforeach
                </select>
                <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-zinc-400" />
            </div>
            <div class="flex h-10 items-center rounded-(--radius-control) bg-zinc-100 p-1 text-sm dark:bg-zinc-800" role="radiogroup" aria-label="Date range">
                @foreach (['today' => 'Today', '7d' => '7 days', '30d' => '30 days', '90d' => '90 days'] as $value => $label)
                    <button type="button" role="radio" x-bind:aria-checked="mRange === '{{ $value }}'" x-on:click="mRange = '{{ $value }}'" x-bind:class="mRange === '{{ $value }}' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400'" class="h-full rounded-lg px-3 font-medium transition">{{ $label }}</button>
                @endforeach
            </div>
        </div>
        <div class="tabular flex items-center gap-4 text-sm lg:ml-auto">
            <span class="text-zinc-500 dark:text-zinc-400"><span class="font-semibold text-brand-700 dark:text-brand-400" x-text="'+' + movementSummary.in"></span> in</span>
            <span class="text-zinc-500 dark:text-zinc-400"><span class="font-semibold text-zinc-900 dark:text-white" x-text="'−' + movementSummary.out"></span> out</span>
        </div>
    </div>

    {{-- Damaged and lost this month --}}
    <div x-show="totals.lossUnits" class="flex items-center gap-2 border-b border-zinc-100 bg-zinc-50/60 px-4 py-2.5 text-sm text-zinc-600 dark:border-zinc-800 dark:bg-zinc-800/20 dark:text-zinc-400">
        <x-icon name="package-x" class="text-red-500" />
        <span><span class="tabular font-semibold text-zinc-900 dark:text-white" x-text="totals.lossUnits"></span> units damaged or lost in the last 30 days, worth <span class="tabular font-semibold text-zinc-900 dark:text-white" x-text="rs(totals.lossValue)"></span> at cost.</span>
        <button type="button" x-on:click="mType = 'damaged'; mRange = '30d'" class="ml-auto hidden font-medium text-brand-700 hover:underline sm:block dark:text-brand-400">See damaged</button>
    </div>

    {{-- List (phones) --}}
    <ul x-show="! loading" x-cloak class="divide-y divide-zinc-100 md:hidden dark:divide-zinc-800">
        <template x-for="m in movementRows" :key="m.id">
            <li class="flex items-start gap-3 px-4 py-3">
                <div class="min-w-0 flex-1">
                    <p class="flex items-center text-sm font-medium text-zinc-900 dark:text-white"><span class="truncate" x-text="m.name"></span><span x-show="m.size" class="tabular ml-1.5 shrink-0 rounded-md bg-zinc-100 px-1.5 py-px text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200" x-text="m.size"></span></p>
                    <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-zinc-500">
                        <span class="inline-flex items-center rounded-full px-2 py-0.5 font-medium ring-1 ring-inset" x-bind:class="badge(m.type)" x-text="typeLabel(m.type)"></span>
                        <span class="tabular" x-text="m.reference"></span>
                        <span x-text="when(m.created_at)"></span>
                    </p>
                </div>
                <div class="shrink-0 text-right">
                    <p class="tabular text-sm font-semibold" x-bind:class="m.quantity > 0 ? 'text-brand-700 dark:text-brand-400' : 'text-zinc-900 dark:text-white'" x-text="signed(m.quantity)"></p>
                    <p class="tabular text-xs text-zinc-400">→ <span x-text="m.balance_after"></span></p>
                </div>
            </li>
        </template>
    </ul>

    {{-- Table --}}
    <div class="scrollbar-thin hidden overflow-x-auto md:block">
        <table class="w-full min-w-[960px] text-sm whitespace-nowrap">
            <thead class="bg-zinc-50/95 text-left text-xs text-zinc-500 dark:bg-zinc-900/95 dark:text-zinc-400">
                <tr class="border-b border-zinc-100 dark:border-zinc-800">
                    <th class="py-3 pr-3 pl-4 font-medium">Date</th>
                    <th class="px-3 py-3 font-medium">Product</th>
                    <th class="px-3 py-3 font-medium">Type</th>
                    <th class="px-3 py-3 font-medium">Reference</th>
                    <th class="px-3 py-3 text-right font-medium">Change</th>
                    <th class="px-3 py-3 text-right font-medium">Balance</th>
                    <th class="px-3 py-3 font-medium">By</th>
                    <th class="py-3 pr-4 pl-3 font-medium">Note</th>
                </tr>
            </thead>
            <tbody x-show="loading" class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @for ($i = 0; $i < 6; $i++)
                    <tr><td class="px-4 py-4" colspan="8"><div class="flex items-center gap-6"><div class="skeleton h-3.5 w-28"></div><div class="skeleton h-3.5 w-1/4"></div><div class="skeleton h-5 w-20 rounded-full"></div><div class="skeleton h-3.5 w-20"></div><div class="skeleton ml-auto h-3.5 w-12"></div></div></td></tr>
                @endfor
            </tbody>
            <tbody x-show="! loading" x-cloak class="divide-y divide-zinc-100 dark:divide-zinc-800">
                <template x-for="m in movementRows" :key="m.id">
                    <tr class="transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                        <td class="tabular py-3 pr-3 pl-4 text-zinc-500 dark:text-zinc-400" x-text="when(m.created_at)"></td>
                        <td class="px-3 py-3">
                            <button type="button" x-on:click="openDrawer(item(m.item_id))" class="text-left hover:text-brand-700 dark:hover:text-brand-400">
                                <span class="flex max-w-[280px] items-center font-medium text-zinc-900 dark:text-white"><span class="truncate" x-text="m.name"></span><span x-show="m.size" class="tabular ml-1.5 shrink-0 rounded-md bg-zinc-100 px-1.5 py-px text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200" x-text="m.size"></span></span>
                                <span class="tabular block text-xs text-zinc-500" x-text="m.code"></span>
                            </button>
                        </td>
                        <td class="px-3 py-3"><span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset" x-bind:class="badge(m.type)" x-text="typeLabel(m.type)"></span></td>
                        <td class="tabular px-3 py-3 font-mono text-xs text-zinc-600 dark:text-zinc-300" x-text="m.reference"></td>
                        <td class="tabular px-3 py-3 text-right font-semibold" x-bind:class="m.quantity > 0 ? 'text-brand-700 dark:text-brand-400' : 'text-zinc-900 dark:text-white'" x-text="signed(m.quantity)"></td>
                        <td class="tabular px-3 py-3 text-right text-zinc-600 dark:text-zinc-300" x-text="m.balance_after"></td>
                        <td class="px-3 py-3 text-zinc-600 dark:text-zinc-300" x-text="m.user"></td>
                        <td class="max-w-[260px] truncate py-3 pr-4 pl-3 text-zinc-500 dark:text-zinc-400" x-bind:title="m.note" x-text="m.note || '—'"></td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <div x-show="! loading && ! filteredMovements.length" x-cloak>
        <x-ui.empty-state icon="history" title="No movements found" description="Nothing matches these filters. Try a longer date range or another type.">
            <x-ui.button variant="secondary" x-on:click="resetMovementFilters()">Show the last 90 days</x-ui.button>
        </x-ui.empty-state>
    </div>

    <div class="flex items-center justify-between gap-3 border-t border-zinc-100 px-4 py-3 text-sm dark:border-zinc-800">
        <p class="tabular text-zinc-500 dark:text-zinc-400" x-text="rangeLabel(filteredMovements.length, mPage)"></p>
        <div class="flex items-center gap-1">
            <x-ui.button variant="secondary" size="sm" icon="chevron-left" x-bind:disabled="mPage === 1" x-on:click="mPage--">Previous</x-ui.button>
            <span class="tabular hidden px-2 text-zinc-500 sm:block">Page <span x-text="mPage"></span> of <span x-text="movementPageCount"></span></span>
            <x-ui.button variant="secondary" size="sm" icon-right="chevron-right" x-bind:disabled="mPage === movementPageCount" x-on:click="mPage++">Next</x-ui.button>
        </div>
    </div>
</div>
