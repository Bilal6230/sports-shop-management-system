<x-layouts.app title="POS / New Sale" :full-bleed="true">
    @php
        $tones = [
            'emerald' => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400',
            'sky' => 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400',
            'violet' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400',
            'rose' => 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400',
            'amber' => 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400',
            'zinc' => 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300',
        ];
    @endphp

    <div
        x-data="pos(@js(['products' => $products, 'accounts' => $accounts, 'seller' => $seller, 'paper' => $paper, 'autoPrint' => $autoPrint]))"
        x-on:keydown.window="onKey($event)"
        class="flex h-[calc(100dvh-4rem)]"
    >
        {{-- Catalogue --}}
        <section class="flex min-w-0 flex-1 flex-col">
            <div class="space-y-4 border-b border-zinc-200/80 bg-white/60 px-4 py-4 sm:px-6 dark:border-zinc-800 dark:bg-zinc-950/40">
                <div class="flex flex-col gap-3 sm:flex-row">
                    <form class="relative flex-1" x-on:submit.prevent="submitSearch()">
                        <x-icon name="scan-barcode" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-zinc-400" />
                        <input
                            x-ref="search"
                            x-model="query"
                            type="search"
                            autocomplete="off"
                            placeholder="Scan barcode or search by name, code, brand"
                            class="field h-12 rounded-xl pr-16 pl-12 text-base"
                            aria-label="Scan barcode or search products"
                        >
                        <x-ui.kbd class="absolute top-1/2 right-4 -translate-y-1/2">F2</x-ui.kbd>
                    </form>

                    @if ($seller['canSellWholesale'])
                    {{-- Retail / wholesale --}}
                    <div x-show="seller.canSellWholesale" class="flex h-12 shrink-0 items-center rounded-xl bg-zinc-100 p-1 dark:bg-zinc-900" role="radiogroup" aria-label="Price list">
                        @foreach (['retail' => 'Retail', 'wholesale' => 'Wholesale'] as $mode => $label)
                            <button
                                type="button"
                                role="radio"
                                x-bind:aria-checked="priceMode === '{{ $mode }}'"
                                x-on:click="priceMode = '{{ $mode }}'"
                                x-bind:class="priceMode === '{{ $mode }}' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-zinc-200'"
                                class="h-full rounded-lg px-4 text-sm font-medium transition"
                            >{{ $label }}</button>
                        @endforeach
                        <x-ui.kbd class="mx-2 hidden sm:inline-flex">F9</x-ui.kbd>
                    </div>
                    @endif
                </div>

                {{-- Category chips --}}
                <div class="scrollbar-thin -mx-1 flex gap-2 overflow-x-auto px-1 pb-0.5">
                    <button type="button" x-on:click="category = 'all'" x-bind:class="category === 'all' ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'bg-white text-zinc-600 ring-1 ring-zinc-200 hover:bg-zinc-50 dark:bg-zinc-900 dark:text-zinc-300 dark:ring-zinc-800'" class="h-9 shrink-0 rounded-full px-4 text-sm font-medium transition">
                        All products
                    </button>
                    @foreach ($categories as $category)
                        <button type="button" x-on:click="category = {{ $category['id'] }}" x-bind:class="category === {{ $category['id'] }} ? 'bg-zinc-900 text-white dark:bg-white dark:text-zinc-900' : 'bg-white text-zinc-600 ring-1 ring-zinc-200 hover:bg-zinc-50 dark:bg-zinc-900 dark:text-zinc-300 dark:ring-zinc-800'" class="flex h-9 shrink-0 items-center gap-2 rounded-full px-4 text-sm font-medium transition">
                            <x-icon :name="$category['icon']" class="size-4 opacity-70" /> {{ $category['name'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Product grid --}}
            <div class="scrollbar-thin flex-1 overflow-y-auto p-4 pb-28 sm:p-6 lg:pb-6">
                <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5">
                    @foreach ($products as $p)
                        <li x-data="{ get p() { return product({{ $p['id'] }}) } }" x-show="matches(p)">
                            <button
                                type="button"
                                x-on:click="choose(p)"
                                x-bind:disabled="! p.sizes.some((size) => canSell(size))"
                                x-bind:class="inCart(p) ? 'ring-2 ring-brand-500 border-transparent' : 'hover:border-zinc-300 dark:hover:border-zinc-700'"
                                class="group relative flex h-full w-full flex-col rounded-2xl border border-zinc-200/80 bg-white p-3.5 text-left shadow-(--shadow-card) transition hover:-translate-y-0.5 hover:shadow-md active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-55 disabled:hover:translate-y-0 disabled:hover:shadow-(--shadow-card) dark:border-zinc-800 dark:bg-zinc-900"
                            >
                                <div class="flex items-start justify-between">
                                    <span class="grid size-10 place-items-center rounded-xl {{ $tones[$p['tone']] }}">
                                        <x-icon :name="$p['icon']" class="size-5" />
                                    </span>
                                    <span x-show="inCart(p)" x-cloak x-transition.scale class="tabular grid h-6 min-w-6 place-items-center rounded-full bg-brand-600 px-1.5 text-xs font-semibold text-white" x-text="inCart(p)"></span>
                                </div>
                                <p class="mt-3 line-clamp-2 text-sm leading-5 font-medium text-zinc-900 dark:text-white">{{ $p['name'] }}</p>
                                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">{{ $p['brand'] ? $p['brand'].' · ' : '' }}<span class="tabular">{{ $p['code'] }}</span></p>
                                <p x-show="p.sizes.length > 1" class="mt-1 truncate text-xs text-zinc-500 dark:text-zinc-400" x-text="'Sizes ' + p.sizes.filter((size) => canSell(size)).map((size) => size.name).join(', ')"></p>
                                <div class="mt-auto flex items-end justify-between gap-2 pt-3">
                                    <p class="tabular text-base font-semibold whitespace-nowrap text-zinc-950 dark:text-white" x-text="rs(price(p))">{{ rs($p['retail_price']) }}</p>
                                    <span
                                        class="tabular text-xs font-medium whitespace-nowrap"
                                        x-bind:class="{
                                            'text-red-600 dark:text-red-400': stock(p) <= 0,
                                            'text-amber-600 dark:text-amber-400': stock(p) > 0 && stock(p) <= p.min_stock * p.sizes.length,
                                            'text-zinc-500 dark:text-zinc-400': stock(p) > p.min_stock * p.sizes.length,
                                        }"
                                        x-text="stock(p) <= 0 ? 'Sold out' : stock(p) + ' left'"
                                    ></span>
                                </div>
                            </button>
                        </li>
                    @endforeach
                </ul>

                <div x-show="! filtered.length" x-cloak class="card mt-2">
                    @if ($products)
                        <x-ui.empty-state icon="search" title="No products found" description="Try another name or code, or check the barcode.">
                            <x-ui.button variant="secondary" x-on:click="query = ''; category = 'all'; $refs.search.focus()">Clear search</x-ui.button>
                        </x-ui.empty-state>
                    @else
                        <x-ui.empty-state icon="package" title="No products yet" description="Products show here once they’re added.">
                            @can('products.manage')<x-ui.button variant="secondary" :href="route('products')">Go to Products</x-ui.button>@endcan
                        </x-ui.empty-state>
                    @endif
                </div>
            </div>

            {{-- Shortcut bar (desktop) --}}
            <div class="hidden items-center gap-5 overflow-hidden border-t border-zinc-200/80 bg-white px-6 py-2.5 text-xs whitespace-nowrap text-zinc-500 lg:flex dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-400">
                <span class="flex items-center gap-1.5"><x-ui.kbd>F2</x-ui.kbd> Search</span>
                <span class="flex items-center gap-1.5"><x-ui.kbd>F4</x-ui.kbd> Discount</span>
                <span class="flex items-center gap-1.5"><x-ui.kbd>F8</x-ui.kbd> Pay</span>
                @if ($seller['canSellWholesale'])<span class="flex items-center gap-1.5"><x-ui.kbd>F9</x-ui.kbd> Price list</span>@endif
                @if ($seller['canSeeMargin'])<span class="flex items-center gap-1.5"><x-ui.kbd>F6</x-ui.kbd> Margin</span>@endif
                <span class="flex items-center gap-1.5"><x-ui.kbd>Shift</x-ui.kbd><x-ui.kbd>Del</x-ui.kbd> Clear</span>
                <span class="ml-auto hidden items-center gap-1.5 2xl:flex"><x-icon name="scan-barcode" class="size-4" /> Scanner ready: scan any barcode to add it</span>
            </div>
        </section>

        {{-- Cart (desktop) --}}
        <aside class="hidden w-[400px] shrink-0 border-l border-zinc-200/80 bg-white lg:block xl:w-[420px] dark:border-zinc-800 dark:bg-zinc-900" aria-label="Cart">
            @include('pages.pos.cart')
        </aside>

        {{-- Cart summary bar and drawer (mobile and tablet) --}}
        <div class="fixed inset-x-0 bottom-0 z-20 border-t border-zinc-200 bg-white/95 p-3 backdrop-blur lg:hidden dark:border-zinc-800 dark:bg-zinc-900/95">
            <div class="flex items-center gap-3">
                <button type="button" x-on:click="cartOpen = true" class="flex flex-1 items-center gap-3 rounded-xl px-2 py-1 text-left">
                    <span class="relative grid size-11 place-items-center rounded-xl bg-zinc-100 dark:bg-zinc-800">
                        <x-icon name="shopping-cart" class="size-5" />
                        <span x-show="itemCount" class="tabular absolute -top-1 -right-1 grid h-5 min-w-5 place-items-center rounded-full bg-brand-600 px-1 text-[11px] font-semibold text-white" x-text="itemCount"></span>
                    </span>
                    <span>
                        <span class="block text-xs text-zinc-500">View cart</span>
                        <span class="tabular block text-lg font-semibold" x-text="rs(total)"></span>
                    </span>
                </button>
                <x-ui.button size="lg" x-on:click="openPay()" x-bind:disabled="! cart.length">Pay</x-ui.button>
            </div>
        </div>

        <template x-teleport="body">
            <div x-show="cartOpen" x-cloak class="fixed inset-0 z-40 lg:hidden">
                <div x-show="cartOpen" x-transition.opacity class="absolute inset-0 bg-zinc-950/40" x-on:click="cartOpen = false"></div>
                <div x-show="cartOpen" x-trap.noscroll="cartOpen" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0" x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="translate-y-full" class="absolute inset-x-0 bottom-0 h-[85dvh] overflow-hidden rounded-t-3xl bg-white dark:bg-zinc-900">
                    <div class="mx-auto mt-2.5 h-1.5 w-10 rounded-full bg-zinc-300 dark:bg-zinc-700"></div>
                    <div class="h-[calc(100%-1rem)]">@include('pages.pos.cart')</div>
                </div>
            </div>
        </template>

        @include('pages.pos.modals')
    </div>
</x-layouts.app>
