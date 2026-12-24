<x-layouts.app title="Dashboard">
    @php
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $statusBadge = ['completed' => ['brand', 'Completed'], 'returned' => ['red', 'Returned'], 'exchanged' => ['violet', 'Exchanged']];
        $maxBest = max(array_column($best_sellers, 'revenue'));
        $stockHealthy = $stock['products'] - $stock['low'] - $stock['out'];
    @endphp

    <div class="mx-auto max-w-[1440px] space-y-6">
        <x-ui.page-header :title="$greeting.', '.auth()->user()->name" description="Here is how the shop is doing today.">
            <x-slot:actions>
                <div class="flex h-10 items-center rounded-(--radius-control) bg-zinc-100 p-1 text-sm dark:bg-zinc-900" x-data="{ range: 'today' }">
                    @foreach (['today' => 'Today', 'week' => 'This week', 'month' => 'This month'] as $key => $label)
                        <button type="button" x-on:click="range = '{{ $key }}'; {{ $key === 'today' ? '' : "\$store.toasts.push('Other periods arrive with live data in the backend stage.', { type: 'warning' })" }}" x-bind:class="range === '{{ $key }}' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400'" class="h-full rounded-lg px-3 font-medium transition">{{ $label }}</button>
                    @endforeach
                </div>
                @can('pos.sell')<x-ui.button :href="route('pos')" icon="scan-barcode">New sale</x-ui.button>@endcan
            </x-slot:actions>
        </x-ui.page-header>

        {{-- KPIs --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat-card label="Today's sales" :value="rs($today['sales'])" icon="receipt-text" :change="$today['sales_change']" />
            <x-ui.stat-card label="Today's profit" :value="rs($today['profit'])" icon="trending-up" :change="$today['profit_change']" />
            <x-ui.stat-card label="Today's expenses" :value="rs($today['expenses'])" icon="wallet" :change="$today['expenses_change']" :invert="true" />
            @can('cash.view')<x-ui.stat-card label="Cash balance" :value="rs($cash['total'])" icon="banknote" hint="Across 4 payment accounts" />@endcan
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            {{-- Sales trend --}}
            <section class="card p-5 xl:col-span-2" x-data="{ table: false }" aria-labelledby="trend-title">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 id="trend-title" class="text-base font-semibold text-zinc-950 dark:text-white">Sales and profit</h2>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">Last 14 days, daily totals in rupees</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="flex items-center gap-4 text-xs font-medium text-zinc-600 dark:text-zinc-300">
                            <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-[3px] bg-brand-600 dark:bg-[#22b86f]"></span>Sales</span>
                            <span class="flex items-center gap-1.5"><span class="h-0.5 w-3.5 rounded-full bg-[#6366f1] dark:bg-[#818cf8]"></span>Profit</span>
                        </div>
                        <button type="button" x-on:click="table = ! table" class="text-xs font-medium text-brand-700 hover:underline dark:text-brand-400" x-text="table ? 'Show chart' : 'View as table'"></button>
                    </div>
                </div>

                <div x-show="! table" class="mt-5 h-72" x-data="salesTrendChart(@js($trend))">
                    <canvas x-ref="canvas" role="img" aria-label="Bar chart of daily sales with a profit line for the last 14 days"></canvas>
                </div>

                <div x-show="table" x-cloak class="scrollbar-thin mt-5 max-h-72 overflow-y-auto">
                    <table class="w-full text-sm">
                        <thead class="sticky top-0 bg-white text-left text-xs text-zinc-500 dark:bg-zinc-900"><tr><th class="py-2 font-medium">Day</th><th class="py-2 text-right font-medium">Sales</th><th class="py-2 text-right font-medium">Profit</th></tr></thead>
                        <tbody class="tabular divide-y divide-zinc-100 dark:divide-zinc-800">
                            @foreach (array_reverse($trend) as $point)
                                <tr><td class="py-2">{{ $point['label'] }}</td><td class="py-2 text-right">{{ rs($point['sales']) }}</td><td class="py-2 text-right">{{ rs($point['profit']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Stock overview --}}
            <section class="card flex flex-col p-5" aria-labelledby="stock-title">
                <div class="flex items-start justify-between">
                    <div>
                        <h2 id="stock-title" class="text-base font-semibold text-zinc-950 dark:text-white">Stock overview</h2>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">Valued at purchase cost</p>
                    </div>
                    @can('inventory.adjust')<a href="{{ route('inventory') }}" class="text-xs font-medium text-brand-700 hover:underline dark:text-brand-400">Inventory</a>@endcan
                </div>
                <div class="mt-5 grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Available units</p>
                        <p class="tabular mt-1 text-2xl font-semibold">{{ number_format($stock['units']) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">Stock value</p>
                        <p class="tabular mt-1 text-2xl font-semibold">{{ rs($stock['value']) }}</p>
                    </div>
                </div>

                <div class="mt-6">
                    <div class="flex h-2.5 gap-0.5 overflow-hidden rounded-full">
                        <div class="bg-brand-500" style="width: {{ $stockHealthy / $stock['products'] * 100 }}%"></div>
                        <div class="bg-amber-400" style="width: {{ $stock['low'] / $stock['products'] * 100 }}%"></div>
                        <div class="bg-red-500" style="width: {{ $stock['out'] / $stock['products'] * 100 }}%"></div>
                    </div>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        <li class="flex items-center justify-between"><span class="flex items-center gap-2 text-zinc-600 dark:text-zinc-300"><span class="size-2 rounded-full bg-brand-500"></span>In stock</span><span class="tabular font-medium">{{ $stockHealthy }} products</span></li>
                        <li class="flex items-center justify-between"><span class="flex items-center gap-2 text-zinc-600 dark:text-zinc-300"><span class="size-2 rounded-full bg-amber-400"></span>Low stock</span><span class="tabular font-medium">{{ $stock['low'] }} products</span></li>
                        <li class="flex items-center justify-between"><span class="flex items-center gap-2 text-zinc-600 dark:text-zinc-300"><span class="size-2 rounded-full bg-red-500"></span>Out of stock</span><span class="tabular font-medium">{{ $stock['out'] }} products</span></li>
                    </ul>
                </div>

                @can('cash.view')
                <div class="mt-auto pt-6">
                    <p class="mb-2 text-xs font-medium text-zinc-500 dark:text-zinc-400">Cash by account</p>
                    <ul class="grid grid-cols-2 gap-2">
                        @foreach ($cash['accounts'] as $account)
                            <li class="rounded-xl bg-zinc-50 px-3 py-2.5 dark:bg-zinc-800/60">
                                <p class="flex items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400"><x-icon :name="$account['icon']" class="size-3.5" />{{ $account['name'] }}</p>
                                <p class="tabular mt-0.5 text-sm font-semibold">{{ rs($account['amount']) }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>
                @endcan
            </section>
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            {{-- Recent sales --}}
            <section class="card overflow-hidden xl:col-span-2" aria-labelledby="recent-title">
                <div class="flex items-center justify-between px-5 pt-5 pb-3">
                    <div>
                        <h2 id="recent-title" class="text-base font-semibold text-zinc-950 dark:text-white">Recent sales</h2>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ $today['invoices'] }} invoices today</p>
                    </div>
                    <x-ui.button variant="secondary" size="sm" :href="route('sales')" icon-right="arrow-right">Sales history</x-ui.button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] text-sm whitespace-nowrap">
                        <thead class="border-y border-zinc-100 bg-zinc-50/70 text-left text-xs text-zinc-500 dark:border-zinc-800 dark:bg-zinc-800/30 dark:text-zinc-400">
                            <tr>
                                <th class="px-5 py-2.5 font-medium">Invoice</th>
                                <th class="px-3 py-2.5 font-medium">Time</th>
                                <th class="px-3 py-2.5 font-medium">Payment</th>
                                <th class="px-3 py-2.5 font-medium">Cashier</th>
                                <th class="px-3 py-2.5 font-medium">Status</th>
                                <th class="px-5 py-2.5 text-right font-medium">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            @foreach ($recent_sales as $sale)
                                <tr class="transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                                    <td class="px-5 py-3"><span class="tabular font-medium text-zinc-900 dark:text-white">{{ $sale['invoice'] }}</span><span class="block text-xs text-zinc-500">{{ $sale['items'] }} {{ Str::plural('item', $sale['items']) }}</span></td>
                                    <td class="tabular px-3 py-3 text-zinc-600 dark:text-zinc-400">{{ $sale['time'] }}</td>
                                    <td class="px-3 py-3 text-zinc-600 dark:text-zinc-400">{{ $sale['payment'] }}</td>
                                    <td class="px-3 py-3 text-zinc-600 dark:text-zinc-400">{{ $sale['cashier'] }}</td>
                                    <td class="px-3 py-3"><x-ui.badge :tone="$statusBadge[$sale['status']][0]" dot>{{ $statusBadge[$sale['status']][1] }}</x-ui.badge></td>
                                    <td class="tabular px-5 py-3 text-right font-semibold text-zinc-900 dark:text-white">{{ rs($sale['total']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Low stock --}}
            <section class="card p-5" aria-labelledby="low-title">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 id="low-title" class="text-base font-semibold text-zinc-950 dark:text-white">Low stock alerts</h2>
                        <p class="text-sm text-zinc-500 dark:text-zinc-400">At or below minimum stock</p>
                    </div>
                    <x-ui.badge tone="red">{{ $stock['low'] + $stock['out'] }}</x-ui.badge>
                </div>
                <ul class="mt-4 space-y-1">
                    @foreach ($low_stock as $product)
                        <li class="flex items-center gap-3 rounded-xl px-2 py-2 hover:bg-zinc-50 dark:hover:bg-zinc-800/40">
                            <span @class([
                                'grid size-9 shrink-0 place-items-center rounded-lg',
                                'bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400' => $product['stock'] === 0,
                                'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400' => $product['stock'] > 0,
                            ])><x-icon :name="$product['stock'] === 0 ? 'package-x' : 'triangle-alert'" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $product['name'] }}</p>
                                <p class="text-xs text-zinc-500 dark:text-zinc-400">Min {{ $product['min_stock'] }} · {{ $product['code'] }}</p>
                            </div>
                            <span @class(['tabular text-sm font-semibold', 'text-red-600 dark:text-red-400' => $product['stock'] === 0, 'text-amber-600 dark:text-amber-400' => $product['stock'] > 0])>
                                {{ $product['stock'] === 0 ? 'Out' : $product['stock'].' left' }}
                            </span>
                        </li>
                    @endforeach
                </ul>
                @can('purchases.manage')<x-ui.button variant="soft" class="mt-4 w-full" :href="route('purchases')" icon="truck">Record a purchase</x-ui.button>@endcan
            </section>
        </div>

        {{-- Best sellers --}}
        <section class="card p-5" aria-labelledby="best-title">
            <div class="flex items-center justify-between">
                <div>
                    <h2 id="best-title" class="text-base font-semibold text-zinc-950 dark:text-white">Best-selling products</h2>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">This month, by revenue</p>
                </div>
                <x-ui.button variant="ghost" size="sm" :href="route('reports')" icon-right="arrow-right">Reports</x-ui.button>
            </div>
            <ol class="mt-4 grid gap-x-10 gap-y-4 md:grid-cols-2">
                @foreach (collect($best_sellers)->sortByDesc('revenue')->values() as $i => $item)
                    <li class="flex items-center gap-4">
                        <span class="tabular grid size-7 shrink-0 place-items-center rounded-lg bg-zinc-100 text-xs font-semibold text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">{{ $i + 1 }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-baseline justify-between gap-3">
                                <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $item['name'] }}</p>
                                <p class="tabular shrink-0 text-sm font-semibold">{{ rs($item['revenue']) }}</p>
                            </div>
                            <div class="mt-1.5 flex items-center gap-3">
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                    <div class="h-full rounded-full bg-brand-500" style="width: {{ $item['revenue'] / $maxBest * 100 }}%"></div>
                                </div>
                                <p class="tabular shrink-0 text-right text-xs whitespace-nowrap text-zinc-500 dark:text-zinc-400">{{ $item['units'] }} sold · {{ $item['category'] }}</p>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
</x-layouts.app>
