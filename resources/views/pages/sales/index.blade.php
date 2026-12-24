<x-layouts.app title="Sales History">
    @php
        $statusBadges = ['completed' => ['brand', 'Completed'], 'partial' => ['amber', 'Part returned'], 'returned' => ['red', 'Returned'], 'exchanged' => ['violet', 'Exchanged']];
    @endphp

    <div class="mx-auto max-w-[1440px] space-y-6" x-data="salesPage(@js(compact('sales', 'returns', 'exchanges', 'products', 'methods', 'tab')))">
        <x-ui.page-header title="Sales History" description="Find any sale by invoice or date, reprint it, and handle returns and exchanges against the original bill.">
            <x-slot:actions>
                <x-ui.button variant="secondary" icon="file-down" x-on:click="exportCsv()">Export</x-ui.button>
                @can('pos.sell')<x-ui.button :href="route('pos')" icon="scan-barcode">New sale</x-ui.button>@endcan
            </x-slot:actions>
        </x-ui.page-header>

        {{-- Summary --}}
        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Sales today</p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="rs(totals.today)"></p>
                <p class="mt-1 text-xs text-zinc-500"><span class="tabular" x-text="totals.todayCount"></span> invoices, after returns</p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Last 7 days</p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="rs(totals.week)"></p>
                <p class="mt-1 text-xs text-zinc-500"><span class="tabular" x-text="totals.weekCount"></span> invoices</p>
            </div>
            <button type="button" x-on:click="tab = 'returns'" class="card group p-4 text-left transition hover:border-zinc-300 dark:hover:border-zinc-700">
                <p class="flex items-center justify-between text-sm text-zinc-500 dark:text-zinc-400">Refunds, 30 days <x-icon name="rotate-ccw" class="text-zinc-400" /></p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="rs(totals.refunds)"></p>
                <p class="mt-1 text-xs text-zinc-500"><span class="tabular" x-text="totals.returnsCount"></span> returns · <span class="font-medium group-hover:text-zinc-800 dark:group-hover:text-zinc-200">View</span></p>
            </button>
            <button type="button" x-on:click="tab = 'exchanges'" class="card group p-4 text-left transition hover:border-zinc-300 dark:hover:border-zinc-700">
                <p class="flex items-center justify-between text-sm text-zinc-500 dark:text-zinc-400">Exchanges, 30 days <x-icon name="arrow-left-right" class="text-zinc-400" /></p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="totals.exchangesCount"></p>
                <p class="mt-1 text-xs text-zinc-500">Swapped items · <span class="font-medium group-hover:text-zinc-800 dark:group-hover:text-zinc-200">View</span></p>
            </button>
        </div>

        {{-- Tabs --}}
        <div class="border-b border-zinc-200 dark:border-zinc-800" role="tablist" aria-label="Sales sections">
            <nav class="-mb-px flex gap-6">
                @foreach (['sales' => ['Sales', 'sales.length'], 'returns' => ['Returns', 'returns.length'], 'exchanges' => ['Exchanges', 'exchanges.length']] as $key => [$label, $count])
                    <button type="button" role="tab" x-bind:aria-selected="tab === '{{ $key }}'" x-on:click="tab = '{{ $key }}'"
                        x-bind:class="tab === '{{ $key }}' ? 'border-brand-600 text-zinc-950 dark:border-brand-400 dark:text-white' : 'border-transparent text-zinc-500 hover:border-zinc-300 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-zinc-200'"
                        class="flex items-center gap-2 border-b-2 pb-3 text-sm font-medium transition">
                        {{ $label }}
                        <span class="tabular rounded-full bg-zinc-100 px-2 py-0.5 text-xs text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300" x-text="{{ $count }}"></span>
                    </button>
                @endforeach
            </nav>
        </div>

        <div x-show="tab === 'sales'" role="tabpanel">@include('pages.sales.list')</div>
        <div x-show="tab !== 'sales'" x-cloak role="tabpanel">@include('pages.sales.adjustments')</div>

        @include('pages.sales.detail')
        @include('pages.sales.return')
        @include('pages.sales.exchange')
        @include('pages.sales.receipt')
    </div>
</x-layouts.app>
