<x-layouts.app title="Expenses">
    @php
        $iconChoices = ['store', 'users', 'zap', 'truck', 'smartphone', 'construction', 'coins', 'receipt-text', 'wallet', 'tag'];
        $categoryIcons = collect($categories)->pluck('icon')->merge($iconChoices)->unique()->values()->all();
    @endphp

    <div class="mx-auto max-w-[1440px] space-y-6" x-data="expensesPage(@js(compact('expenses', 'categories', 'balances', 'tab')))">
        <x-ui.page-header title="Expenses" description="Rent, bills, salaries and everyday costs. Each expense is taken from the account it was paid from.">
            <x-slot:actions>
                <x-ui.button variant="secondary" icon="file-down" x-on:click="exportCsv()">Export</x-ui.button>
                <x-ui.button variant="secondary" icon="folder-plus" x-show="tab === 'categories'" x-cloak x-on:click="openCategory()">Add category</x-ui.button>
                <x-ui.button icon="plus" x-on:click="openCreate()">Add expense</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        {{-- Summary --}}
        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">This month</p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="rs(summary.thisMonth)"></p>
                <p class="mt-1 text-xs text-zinc-500"><span class="tabular" x-text="summary.monthCount"></span> expenses</p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Compared with last month</p>
                <p class="tabular mt-1 flex items-center gap-1.5 text-xl font-semibold sm:text-2xl" x-bind:class="summary.change > 0 ? 'text-red-600 dark:text-red-400' : 'text-brand-700 dark:text-brand-400'">
                    <span x-show="summary.change > 0"><x-icon name="trending-up" class="size-5" /></span>
                    <span x-show="summary.change <= 0"><x-icon name="trending-down" class="size-5" /></span>
                    <span x-text="summary.change === null ? '—' : Math.abs(summary.change).toFixed(0) + '%'"></span>
                </p>
                <p class="mt-1 text-xs text-zinc-500" x-text="(summary.change > 0 ? 'More' : 'Less') + ' than the same days last month'"></p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Last month</p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="rs(summary.lastMonth)"></p>
                <p class="mt-1 text-xs text-zinc-500" x-text="monthLabel(1)"></p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Today</p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="rs(summary.today)"></p>
                <p class="mt-1 text-xs text-zinc-500"><span class="tabular" x-text="summary.todayCount"></span> recorded today</p>
            </div>
        </div>

        {{-- Tabs --}}
        <div class="border-b border-zinc-200 dark:border-zinc-800" role="tablist" aria-label="Expenses sections">
            <nav class="-mb-px flex gap-6">
                @foreach (['expenses' => ['Expenses', 'expenses.length'], 'categories' => ['Categories', 'categories.length']] as $key => [$label, $count])
                    <button type="button" role="tab" x-bind:aria-selected="tab === '{{ $key }}'" x-on:click="tab = '{{ $key }}'"
                        x-bind:class="tab === '{{ $key }}' ? 'border-brand-600 text-zinc-950 dark:border-brand-400 dark:text-white' : 'border-transparent text-zinc-500 hover:border-zinc-300 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-zinc-200'"
                        class="flex items-center gap-2 border-b-2 pb-3 text-sm font-medium transition">
                        {{ $label }}
                        <span class="tabular rounded-full bg-zinc-100 px-2 py-0.5 text-xs text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300" x-text="{{ $count }}"></span>
                    </button>
                @endforeach
            </nav>
        </div>

        <div x-show="tab === 'expenses'" role="tabpanel">@include('pages.expenses.list')</div>
        <div x-show="tab === 'categories'" x-cloak role="tabpanel">@include('pages.expenses.categories')</div>

        @include('pages.expenses.modals')
    </div>
</x-layouts.app>
