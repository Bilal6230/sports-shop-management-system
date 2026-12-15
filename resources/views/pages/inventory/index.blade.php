<x-layouts.app title="Inventory">
    @php $categoryIcons = collect($categories)->pluck('icon')->push('tag')->unique()->values()->all(); @endphp

    <div
        class="mx-auto max-w-[1440px] space-y-6"
        x-data="inventoryPage(@js(compact('products', 'categories', 'movements', 'types', 'tab', 'stockFilter')))"
    >
        <x-ui.page-header title="Inventory" description="Live stock for every product, with a record of every unit in and out.">
            <x-slot:actions>
                <x-ui.button variant="secondary" icon="file-down" x-on:click="tab === 'stock' ? exportStock() : exportMovements()">Export</x-ui.button>
                <x-ui.button icon="sliders-horizontal" x-on:click="openAdjust()">Adjust stock</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        {{-- Summary --}}
        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Units in stock</p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="totals.units.toLocaleString('en-PK')"></p>
                <p class="mt-1 text-xs text-zinc-500">Across <span x-text="products.length"></span> products</p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Stock value</p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="rs(totals.cost)"></p>
                <p class="mt-1 truncate text-xs text-zinc-500">At cost · <span class="tabular" x-text="rs(totals.retail)"></span> at retail</p>
            </div>
            <button type="button" x-on:click="showStock('low')" class="card group p-4 text-left transition hover:border-amber-300 dark:hover:border-amber-500/40" x-bind:class="tab === 'stock' && filterStock === 'low' && 'border-amber-400 ring-4 ring-amber-500/15 dark:border-amber-500/60'">
                <p class="flex items-center justify-between text-sm text-zinc-500 dark:text-zinc-400">Low stock <x-icon name="triangle-alert" class="text-amber-500" /></p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl text-amber-600 dark:text-amber-400" x-text="totals.low"></p>
                <p class="mt-1 text-xs text-zinc-500 group-hover:text-zinc-800 dark:group-hover:text-zinc-200">At or below minimum · <span class="font-medium">View</span></p>
            </button>
            <button type="button" x-on:click="showStock('out')" class="card group p-4 text-left transition hover:border-red-300 dark:hover:border-red-500/40" x-bind:class="tab === 'stock' && filterStock === 'out' && 'border-red-400 ring-4 ring-red-500/15 dark:border-red-500/60'">
                <p class="flex items-center justify-between text-sm text-zinc-500 dark:text-zinc-400">Out of stock <x-icon name="package-x" class="text-red-500" /></p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl text-red-600 dark:text-red-400" x-text="totals.out"></p>
                <p class="mt-1 text-xs text-zinc-500 group-hover:text-zinc-800 dark:group-hover:text-zinc-200">Can't be sold · <span class="font-medium">View</span></p>
            </button>
        </div>

        {{-- Tabs --}}
        <div class="border-b border-zinc-200 dark:border-zinc-800" role="tablist" aria-label="Inventory sections">
            <nav class="-mb-px flex gap-6">
                @foreach (['stock' => ['Stock overview', 'products.length'], 'movements' => ['Movement history', 'movements.length']] as $key => [$label, $count])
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

        <div x-show="tab === 'stock'" role="tabpanel">@include('pages.inventory.stock')</div>
        <div x-show="tab === 'movements'" x-cloak role="tabpanel">@include('pages.inventory.movements')</div>

        @include('pages.inventory.drawer')
        @include('pages.inventory.adjust')
    </div>
</x-layouts.app>
