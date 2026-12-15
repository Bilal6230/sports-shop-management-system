<x-layouts.app title="Products">
    @php $categoryIcons = collect($categories)->pluck('icon')->push('tag')->unique()->values()->all(); @endphp

    <div
        class="mx-auto max-w-[1440px] space-y-6"
        x-data="productsPage(@js(compact('products', 'categories', 'brands', 'tab')))"
    >
        <x-ui.page-header title="Products" description="Your catalogue: prices, codes and minimum stock for every item.">
            <x-slot:actions>
                <x-ui.button variant="secondary" icon="folder-plus" x-show="tab === 'categories'" x-cloak x-on:click="openCategory()">Add category</x-ui.button>
                <x-ui.button variant="secondary" icon="plus" x-show="tab === 'brands'" x-cloak x-on:click="openBrand()">Add brand</x-ui.button>
                <x-ui.button icon="plus" x-on:click="openCreate()">Add product</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        {{-- Summary --}}
        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Active products</p>
                <p class="tabular mt-1 text-2xl font-semibold" x-text="products.filter(p => p.is_active).length"></p>
                <p class="mt-1 text-xs text-zinc-500" x-text="products.filter(p => ! p.is_active).length + ' inactive'"></p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Categories</p>
                <p class="tabular mt-1 text-2xl font-semibold" x-text="categories.length"></p>
                <p class="mt-1 text-xs text-zinc-500">Cricket, football, fitness…</p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Brands</p>
                <p class="tabular mt-1 text-2xl font-semibold" x-text="brands.length"></p>
                <p class="mt-1 text-xs text-zinc-500">Local and international</p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Average margin</p>
                <p class="tabular mt-1 text-2xl font-semibold" x-text="(products.reduce((s, p) => s + margin(p), 0) / products.length).toFixed(1) + '%'"></p>
                <p class="mt-1 text-xs text-zinc-500">On retail price</p>
            </div>
        </div>

        {{-- Tabs --}}
        <div class="border-b border-zinc-200 dark:border-zinc-800" role="tablist" aria-label="Products sections">
            <nav class="-mb-px flex gap-6">
                @foreach (['products' => ['All products', 'products.length'], 'categories' => ['Categories', 'categories.length'], 'brands' => ['Brands', 'brands.length']] as $key => [$label, $count])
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

        <div x-show="tab === 'products'" role="tabpanel">@include('pages.products.table')</div>
        <div x-show="tab === 'categories'" x-cloak role="tabpanel">@include('pages.products.categories')</div>
        <div x-show="tab === 'brands'" x-cloak role="tabpanel">@include('pages.products.brands')</div>

        @include('pages.products.modals')
    </div>
</x-layouts.app>
