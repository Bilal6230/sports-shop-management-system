<x-layouts.app title="Purchases">
    <div class="mx-auto max-w-[1440px] space-y-6" x-data="purchasesPage(@js(compact('purchases', 'products', 'suppliers', 'tab')))">
        <x-ui.page-header title="Purchases" description="Record goods when they arrive, with the bilti, and keep every party's khata.">
            <x-slot:actions>
                <x-ui.button variant="secondary" icon="file-down" x-on:click="exportCsv()">Export</x-ui.button>
                <x-ui.button variant="secondary" icon="user-plus" x-show="tab === 'parties'" x-cloak x-on:click="openParty()">Add party</x-ui.button>
                <x-ui.button icon="plus" x-on:click="openCreate()">New purchase</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        {{-- Summary --}}
        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Goods bought this month</p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="rs(month.goods)"></p>
                <p class="tabular mt-1 text-xs text-zinc-500">Without bilti · <span x-text="month.count"></span> <span x-text="month.count === 1 ? 'purchase' : 'purchases'"></span></p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Bilti kharcha this month</p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="rs(month.bilti)"></p>
                <p class="tabular mt-1 text-xs text-zinc-500">Included in the cost of the goods</p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Units received this month</p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="month.units.toLocaleString('en-PK')"></p>
                <p class="tabular mt-1 text-xs text-zinc-500">Before any returns</p>
            </div>
            <button type="button" x-on:click="tab = 'parties'; partyFilter = 'owe'" class="card group p-4 text-left transition hover:border-amber-300 dark:hover:border-amber-500/40">
                <p class="flex items-center justify-between text-sm text-zinc-500 dark:text-zinc-400">To pay to parties <x-icon name="hand-coins" class="text-amber-500" /></p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="rs(owed.total)"></p>
                <p class="mt-1 text-xs text-zinc-500 group-hover:text-zinc-800 dark:group-hover:text-zinc-200"><span x-text="owed.count"></span> <span x-text="owed.count === 1 ? 'party' : 'parties'"></span> · <span class="font-medium">View</span></p>
            </button>
        </div>

        {{-- Tabs --}}
        <div class="border-b border-zinc-200 dark:border-zinc-800" role="tablist" aria-label="Purchases sections">
            <nav class="-mb-px flex gap-6">
                @foreach (['purchases' => ['Purchases', 'purchases.length'], 'parties' => ['Party khata', 'suppliers.length']] as $key => [$label, $count])
                    <button
                        type="button"
                        role="tab"
                        x-bind:aria-selected="tab === '{{ $key }}'"
                        x-on:click="tab = '{{ $key }}'"
                        x-bind:class="tab === '{{ $key }}' ? 'border-brand-600 text-zinc-950 dark:border-brand-400 dark:text-white' : 'border-transparent text-zinc-500 hover:border-zinc-300 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-zinc-200'"
                        class="flex items-center gap-2 border-b-2 pb-3 text-sm font-medium transition"
                    >
                        {{ $label }}
                        <span class="tabular rounded-full bg-zinc-100 px-2 py-0.5 text-xs text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300" x-text="{{ $count }}"></span>
                    </button>
                @endforeach
            </nav>
        </div>

        <div x-show="tab === 'purchases'" role="tabpanel">@include('pages.purchases.history')</div>
        <div x-show="tab === 'parties'" x-cloak role="tabpanel">@include('pages.purchases.parties')</div>

        @include('pages.purchases.form')
        @include('pages.purchases.view')
        @include('pages.purchases.return')
        @include('pages.purchases.khata')
        @include('pages.purchases.cancel')
        @include('pages.purchases.print')
    </div>
</x-layouts.app>
