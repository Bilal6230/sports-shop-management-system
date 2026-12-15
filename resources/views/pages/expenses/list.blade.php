<div class="grid gap-6 xl:grid-cols-[1fr_320px]">
    <div class="card min-w-0 overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-zinc-100 p-4 lg:flex-row lg:flex-wrap lg:items-center dark:border-zinc-800">
            <div class="relative flex-1 lg:max-w-xs">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
                <input type="search" x-model.debounce.150ms="search" placeholder="Search description or reference" class="field pl-9" aria-label="Search expenses">
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @foreach (['month' => ['Month', ['0' => 'This month', '1' => 'Last month', '2' => '2 months ago', 'all' => 'All time']], 'filterAccount' => ['Paid from', ['' => 'All accounts', 'Cash' => 'Cash', 'Bank' => 'Bank', 'JazzCash' => 'JazzCash', 'Easypaisa' => 'Easypaisa']]] as $model => [$aria, $options])
                    <div class="relative">
                        <select x-model="{{ $model }}" class="field h-10 w-auto appearance-none py-0 pr-8" aria-label="{{ $aria }}">
                            @foreach ($options as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-zinc-400" />
                    </div>
                @endforeach
                <div class="relative">
                    <select x-model="filterCategory" class="field h-10 w-auto appearance-none py-0 pr-8" aria-label="Category">
                        <option value="">All categories</option>
                        <template x-for="c in categories" :key="c.id"><option x-bind:value="c.id" x-text="c.name"></option></template>
                    </select>
                    <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-zinc-400" />
                </div>
            </div>
        </div>

        <ul x-show="loading" class="divide-y divide-zinc-100 dark:divide-zinc-800">
            @for ($i = 0; $i < 7; $i++)
                <li class="flex items-center gap-3 px-4 py-3.5"><div class="skeleton size-10 rounded-xl"></div><div class="flex-1 space-y-2"><div class="skeleton h-3.5 w-1/3"></div><div class="skeleton h-3 w-1/5"></div></div><div class="skeleton h-4 w-20"></div></li>
            @endfor
        </ul>

        <ul x-show="! loading" x-cloak class="divide-y divide-zinc-100 dark:divide-zinc-800">
            <template x-for="e in rows" :key="e.id">
                <li class="group flex items-center gap-3 px-4 py-3 transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl" x-bind:class="tone(category(e.category_id)?.tone)">
                        <x-ui.dynamic-icon expr="category(e.category_id)?.icon ?? 'tag'" :names="$categoryIcons" class="size-5" />
                    </span>
                    <button type="button" x-on:click="openEdit(e)" class="min-w-0 flex-1 text-left">
                        <span class="block truncate text-sm font-medium text-zinc-900 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-400" x-text="e.description"></span>
                        <span class="block truncate text-xs text-zinc-500"><span x-text="category(e.category_id)?.name ?? 'Uncategorised'"></span> · <span x-text="when(e.created_at)"></span><span class="hidden sm:inline"> · <span class="tabular font-mono" x-text="e.reference"></span></span></span>
                    </button>
                    <span class="hidden w-24 shrink-0 text-sm text-zinc-600 md:block dark:text-zinc-400" x-text="e.paid_from"></span>
                    <span class="tabular w-24 shrink-0 text-right text-sm font-semibold text-zinc-900 dark:text-white" x-text="rs(e.amount)"></span>
                    <div class="relative shrink-0" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                        <button type="button" x-on:click="open = ! open" class="grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800" x-bind:aria-label="'Actions for ' + e.description"><x-icon name="ellipsis" /></button>
                        <div x-show="open" x-cloak x-transition.origin.top.right class="absolute right-0 z-20 mt-1 w-40 rounded-xl bg-white p-1.5 shadow-(--shadow-pop) ring-1 ring-zinc-900/5 dark:bg-zinc-900 dark:ring-white/10">
                            <button type="button" x-on:click="open = false; openEdit(e)" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800"><x-icon name="square-pen" class="text-zinc-400" /> Edit</button>
                            <button type="button" x-on:click="open = false; deleteTarget = e" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10"><x-icon name="trash-2" /> Delete</button>
                        </div>
                    </div>
                </li>
            </template>
        </ul>

        <div x-show="! loading && ! filtered.length" x-cloak>
            <x-ui.empty-state icon="wallet" title="No expenses found" description="Nothing matches these filters. Try another month or category.">
                <x-ui.button variant="secondary" x-on:click="resetFilters()">Show all expenses</x-ui.button>
                <x-ui.button icon="plus" x-on:click="openCreate()">Add expense</x-ui.button>
            </x-ui.empty-state>
        </div>

        <div class="flex items-center justify-between gap-3 border-t border-zinc-100 px-4 py-3 text-sm dark:border-zinc-800">
            <p class="tabular text-zinc-500 dark:text-zinc-400" x-text="rangeLabel"></p>
            <div class="flex items-center gap-1">
                <x-ui.button variant="secondary" size="sm" icon="chevron-left" x-bind:disabled="page === 1" x-on:click="page--">Previous</x-ui.button>
                <x-ui.button variant="secondary" size="sm" icon-right="chevron-right" x-bind:disabled="page === pageCount" x-on:click="page++">Next</x-ui.button>
            </div>
        </div>
    </div>

    {{-- Where the money went --}}
    <aside class="card h-fit p-5">
        <h2 class="text-base font-semibold text-zinc-950 dark:text-white">Where the money went</h2>
        <p class="text-sm text-zinc-500 dark:text-zinc-400" x-text="month === 'all' ? 'All time' : monthLabel(Number(month))"></p>
        <ul class="mt-5 space-y-4">
            <template x-for="c in byCategory" :key="c.id">
                <li>
                    <button type="button" x-on:click="filterCategory = String(filterCategory) === String(c.id) ? '' : String(c.id)" class="w-full text-left">
                        <div class="flex items-baseline justify-between gap-3 text-sm">
                            <span class="truncate font-medium text-zinc-800 dark:text-zinc-200" x-text="c.name"></span>
                            <span class="tabular shrink-0 text-zinc-600 dark:text-zinc-400"><span class="font-semibold text-zinc-900 dark:text-white" x-text="rs(c.amount)"></span> · <span x-text="c.share.toFixed(0) + '%'"></span></span>
                        </div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                            <div class="h-full rounded-full transition-all" x-bind:class="String(filterCategory) === String(c.id) ? 'bg-brand-700 dark:bg-brand-300' : 'bg-brand-500'" x-bind:style="`width: ${Math.max(2, c.share)}%`"></div>
                        </div>
                    </button>
                </li>
            </template>
        </ul>
        <p x-show="! byCategory.length" class="mt-5 text-sm text-zinc-500">No expenses in this period.</p>
        <p class="mt-5 border-t border-zinc-100 pt-4 text-xs text-zinc-500 dark:border-zinc-800">Tap a category to filter the list.</p>
    </aside>
</div>
