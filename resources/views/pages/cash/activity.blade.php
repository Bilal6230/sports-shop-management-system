<div class="card overflow-hidden">
    <div class="flex flex-col gap-3 border-b border-zinc-100 p-4 lg:flex-row lg:flex-wrap lg:items-center dark:border-zinc-800">
        <h2 class="text-base font-semibold text-zinc-950 lg:mr-2 dark:text-white">Activity</h2>
        <div class="relative flex-1 lg:max-w-xs">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
            <input type="search" x-model.debounce.150ms="search" placeholder="Reference or description" class="field pl-9" aria-label="Search transactions">
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div class="flex h-10 items-center rounded-(--radius-control) bg-zinc-100 p-1 text-sm dark:bg-zinc-800" role="radiogroup" aria-label="Date range">
                @foreach (['today' => 'Today', '7d' => '7 days', '14d' => '14 days', 'all' => 'All'] as $value => $label)
                    <button type="button" role="radio" x-bind:aria-checked="range === '{{ $value }}'" x-on:click="range = '{{ $value }}'" x-bind:class="range === '{{ $value }}' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400'" class="h-full rounded-lg px-3 font-medium transition">{{ $label }}</button>
                @endforeach
            </div>
            <div class="relative">
                <select x-model="type" class="field h-10 w-auto appearance-none py-0 pr-8" aria-label="Activity type">
                    <option value="">All activity</option>
                    <template x-for="(t, key) in types" :key="key"><option x-bind:value="key" x-text="t.label"></option></template>
                </select>
                <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-zinc-400" />
            </div>
            <div class="relative">
                <select x-model="account" class="field h-10 w-auto appearance-none py-0 pr-8" aria-label="Account">
                    <option value="">All accounts</option>
                    @foreach ($accounts as $key => $meta)
                        <option value="{{ $key }}">{{ $meta['label'] }}</option>
                    @endforeach
                </select>
                <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-zinc-400" />
            </div>
        </div>
    </div>

    {{-- In / out for the current filter --}}
    <div class="tabular grid grid-cols-3 divide-x divide-zinc-100 border-b border-zinc-100 text-center dark:divide-zinc-800 dark:border-zinc-800">
        <div class="px-3 py-3"><p class="text-xs text-zinc-500">Money in</p><p class="mt-0.5 font-semibold text-brand-700 dark:text-brand-400" x-text="rs(summary.in)"></p></div>
        <div class="px-3 py-3"><p class="text-xs text-zinc-500">Money out</p><p class="mt-0.5 font-semibold text-zinc-900 dark:text-white" x-text="rs(summary.out)"></p></div>
        <div class="px-3 py-3"><p class="text-xs text-zinc-500">Net</p><p class="mt-0.5 font-semibold" x-bind:class="summary.net >= 0 ? 'text-brand-700 dark:text-brand-400' : 'text-red-600 dark:text-red-400'" x-text="(summary.net >= 0 ? '+' : '') + rs(summary.net)"></p></div>
    </div>

    {{-- List (phones) --}}
    <ul x-show="! loading" x-cloak class="divide-y divide-zinc-100 md:hidden dark:divide-zinc-800">
        <template x-for="t in rows" :key="t.id">
            <li class="flex items-center gap-3 px-4 py-3">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-zinc-900 dark:text-white" x-text="t.description"></p>
                    <p class="mt-0.5 flex items-center gap-2 text-xs text-zinc-500"><span class="rounded-full px-1.5 py-px font-medium ring-1 ring-inset" x-bind:class="types[t.type].badge" x-text="types[t.type].label"></span><span x-text="when(t.created_at)"></span></p>
                </div>
                <div class="shrink-0 text-right">
                    <p class="tabular text-sm font-semibold" x-bind:class="t.amount > 0 ? 'text-brand-700 dark:text-brand-400' : 'text-zinc-900 dark:text-white'" x-text="signed(t.amount)"></p>
                    <p class="text-xs text-zinc-500" x-text="accounts[t.account].label"></p>
                </div>
            </li>
        </template>
    </ul>

    <div class="scrollbar-thin hidden overflow-x-auto md:block">
        <table class="w-full min-w-[860px] text-sm whitespace-nowrap">
            <thead class="bg-zinc-50/95 text-left text-xs text-zinc-500 dark:bg-zinc-900/95 dark:text-zinc-400">
                <tr class="border-b border-zinc-100 dark:border-zinc-800">
                    <th class="py-3 pr-3 pl-4 font-medium">Date</th>
                    <th class="px-3 py-3 font-medium">Activity</th>
                    <th class="px-3 py-3 font-medium">Details</th>
                    <th class="px-3 py-3 font-medium">Account</th>
                    <th class="px-3 py-3 text-right font-medium">Amount</th>
                    <th class="py-3 pr-4 pl-3 text-right font-medium">Balance after</th>
                </tr>
            </thead>
            <tbody x-show="loading" class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @for ($i = 0; $i < 8; $i++)
                    <tr><td class="px-4 py-4" colspan="6"><div class="flex items-center gap-6"><div class="skeleton h-3.5 w-28"></div><div class="skeleton h-5 w-16 rounded-full"></div><div class="skeleton h-3.5 w-1/4"></div><div class="skeleton ml-auto h-3.5 w-20"></div></div></td></tr>
                @endfor
            </tbody>
            <tbody x-show="! loading" x-cloak class="divide-y divide-zinc-100 dark:divide-zinc-800">
                <template x-for="t in rows" :key="t.id">
                    <tr class="transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                        <td class="tabular py-3 pr-3 pl-4 text-zinc-500 dark:text-zinc-400" x-text="when(t.created_at)"></td>
                        <td class="px-3 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset" x-bind:class="types[t.type].badge" x-text="types[t.type].label"></span></td>
                        <td class="max-w-[320px] px-3 py-3">
                            <p class="truncate text-zinc-800 dark:text-zinc-200" x-text="t.description"></p>
                            <a x-bind:href="link(t)" class="tabular font-mono text-xs text-zinc-500 hover:text-brand-700 hover:underline dark:hover:text-brand-400" x-text="t.reference"></a>
                        </td>
                        <td class="px-3 py-3 text-zinc-600 dark:text-zinc-300" x-text="accounts[t.account].label"></td>
                        <td class="tabular px-3 py-3 text-right font-semibold" x-bind:class="t.amount > 0 ? 'text-brand-700 dark:text-brand-400' : 'text-zinc-900 dark:text-white'" x-text="signed(t.amount)"></td>
                        <td class="tabular py-3 pr-4 pl-3 text-right text-zinc-500 dark:text-zinc-400" x-text="rs(t.balance_after)"></td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <div x-show="! loading && ! filtered.length" x-cloak>
        <x-ui.empty-state icon="banknote" title="No transactions" description="Nothing matches these filters. Try a longer date range.">
            <x-ui.button variant="secondary" x-on:click="resetFilters()">Show all activity</x-ui.button>
        </x-ui.empty-state>
    </div>

    <div class="flex items-center justify-between gap-3 border-t border-zinc-100 px-4 py-3 text-sm dark:border-zinc-800">
        <p class="tabular text-zinc-500 dark:text-zinc-400"><span x-text="rangeLabel"></span><span class="hidden sm:inline"> · records start <span x-text="longDate(since).split(',')[0]"></span></span></p>
        <div class="flex items-center gap-1">
            <x-ui.button variant="secondary" size="sm" icon="chevron-left" x-bind:disabled="page === 1" x-on:click="page--">Previous</x-ui.button>
            <x-ui.button variant="secondary" size="sm" icon-right="chevron-right" x-bind:disabled="page === pageCount" x-on:click="page++">Next</x-ui.button>
        </div>
    </div>
</div>
