{{-- Cart panel. Shared by the desktop side panel and the mobile drawer. --}}
<div class="flex h-full flex-col">
    <div class="flex items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
        <div>
            <p class="text-base font-semibold text-zinc-950 dark:text-white">New sale</p>
            <p class="text-xs text-zinc-500 dark:text-zinc-400" x-text="priceMode === 'wholesale' ? 'Wholesale prices' : 'Retail prices'"></p>
        </div>
        <div class="flex items-center gap-2">
            <template x-if="seller.canSeeMargin">
                <button type="button" x-on:click="toggleMargin()" x-bind:aria-pressed="showMargin" title="Show cost and margin (F6)"
                    class="inline-flex h-8 items-center gap-1.5 rounded-lg px-2.5 text-xs font-medium ring-1 transition"
                    x-bind:class="showMargin ? 'bg-brand-50 text-brand-800 ring-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300' : 'text-zinc-500 ring-zinc-200 hover:bg-zinc-50 hover:text-zinc-800 dark:ring-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200'">
                    <span x-show="! showMargin"><x-icon name="eye" class="size-3.5" /></span>
                    <span x-show="showMargin"><x-icon name="eye-off" class="size-3.5" /></span>
                    Margin
                </button>
            </template>
            <x-ui.badge tone="zinc"><span class="tabular" x-text="itemCount + (itemCount === 1 ? ' item' : ' items')"></span></x-ui.badge>
            <button type="button" x-on:click="clearOpen = true" x-bind:disabled="! cart.length" class="grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-red-50 hover:text-red-600 disabled:pointer-events-none disabled:opacity-40 dark:hover:bg-red-500/10" aria-label="Clear cart" title="Clear cart (Shift+Delete)">
                <x-icon name="trash-2" />
            </button>
        </div>
    </div>

    {{-- Lines --}}
    <div class="scrollbar-thin min-h-0 flex-1 overflow-y-auto">
        <template x-if="! cart.length">
            <x-ui.empty-state icon="shopping-cart" title="Cart is empty" description="Scan a barcode or tap a product to start the bill." class="h-full" />
        </template>

        <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
            <template x-for="line in cart" :key="line.id">
                <li class="group flex gap-3 px-5 py-3.5" x-transition:enter="transition duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-bind:class="flash === line.id && 'bg-brand-50/70 dark:bg-brand-500/5'">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-zinc-900 dark:text-white" x-text="line.name"></p>
                        <p class="tabular mt-0.5 flex flex-wrap items-center gap-x-1 text-xs text-zinc-500 dark:text-zinc-400">
                            <span x-text="line.code"></span> ·
                            <button type="button" x-on:click="openBargain(line)" class="group/price inline-flex items-center gap-1 rounded-md px-1 py-0.5 -mx-1 hover:bg-brand-50 hover:text-brand-800 dark:hover:bg-brand-500/10 dark:hover:text-brand-300" x-bind:title="'Bargain the price of ' + line.name">
                                <span x-show="line.bargained !== null" class="text-zinc-400 line-through" x-text="rs(price(line.product))"></span>
                                <span x-bind:class="line.bargained !== null && 'font-semibold text-brand-700 dark:text-brand-400'" x-text="rs(unitPrice(line))"></span> each
                                <x-icon name="tag" class="size-3 text-zinc-400 group-hover/price:text-brand-600" />
                            </button>
                        </p>
                        <template x-if="marginVisible">
                            <div class="mt-1.5 flex items-center gap-2 text-[11px]">
                                <span class="tabular text-zinc-500 dark:text-zinc-400">Cost <span class="font-medium text-zinc-700 dark:text-zinc-300" x-text="rs(cost(line))"></span></span>
                                <span class="tabular inline-flex items-center gap-1 rounded-full px-1.5 py-px font-medium ring-1 ring-inset"
                                    x-bind:class="{ brand: 'bg-brand-50 text-brand-800 ring-brand-600/20 dark:bg-brand-500/10 dark:text-brand-300', amber: 'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300', red: 'bg-red-50 text-red-700 ring-red-600/20 dark:bg-red-500/10 dark:text-red-300' }[marginTone(margin(line).percent)]">
                                    <span x-text="'Margin ' + rs(margin(line).amount)"></span>
                                    <span class="opacity-70" x-text="'· ' + Math.round(margin(line).percent) + '%'"></span>
                                </span>
                            </div>
                        </template>
                        <div class="mt-2 inline-flex items-center rounded-lg border border-zinc-200 dark:border-zinc-700">
                            <button type="button" x-on:click="setQty(line, line.qty - 1)" class="grid size-7 place-items-center rounded-l-lg text-zinc-500 hover:bg-zinc-100 dark:hover:bg-zinc-800" aria-label="Decrease quantity"><x-icon name="minus" class="size-3.5" /></button>
                            <input type="number" min="1" x-bind:value="line.qty" x-on:change="setQty(line, $event.target.value); $event.target.value = line.qty" class="tabular h-7 w-10 border-x border-zinc-200 bg-transparent text-center text-sm font-medium [appearance:textfield] focus:outline-none dark:border-zinc-700 [&::-webkit-inner-spin-button]:appearance-none" aria-label="Quantity">
                            <button type="button" x-on:click="setQty(line, line.qty + 1)" class="grid size-7 place-items-center rounded-r-lg text-zinc-500 hover:bg-zinc-100 dark:hover:bg-zinc-800" aria-label="Increase quantity"><x-icon name="plus" class="size-3.5" /></button>
                        </div>
                    </div>
                    <div class="flex flex-col items-end justify-between">
                        <button type="button" x-on:click="remove(line)" class="grid size-6 place-items-center rounded-md text-zinc-300 opacity-100 hover:bg-zinc-100 hover:text-zinc-600 lg:opacity-0 lg:group-hover:opacity-100 dark:text-zinc-600 dark:hover:bg-zinc-800" aria-label="Remove item"><x-icon name="x" class="size-3.5" /></button>
                        <p class="tabular text-sm font-semibold text-zinc-950 dark:text-white" x-text="rs(lineTotal(line))"></p>
                    </div>
                </li>
            </template>
        </ul>
    </div>

    {{-- Totals --}}
    <div class="border-t border-zinc-100 bg-zinc-50/60 px-5 pt-4 pb-5 dark:border-zinc-800 dark:bg-zinc-900/60">
        <dl class="space-y-2 text-sm">
            <div class="flex justify-between text-zinc-600 dark:text-zinc-400">
                <dt>Subtotal</dt><dd class="tabular" x-text="rs(subtotal)"></dd>
            </div>
            <div class="flex items-center justify-between text-zinc-600 dark:text-zinc-400">
                <dt>
                    <button type="button" x-on:click="openDiscount()" x-bind:disabled="! cart.length" class="inline-flex items-center gap-1.5 font-medium text-brand-700 hover:underline disabled:pointer-events-none disabled:opacity-50 dark:text-brand-400">
                        <x-icon name="badge-percent" class="size-4" />
                        <span x-text="discountAmount ? 'Discount' + (discount.type === 'percent' ? ' (' + discount.value + '%)' : '') : 'Add discount'"></span>
                        <x-ui.kbd class="ml-0.5">F4</x-ui.kbd>
                    </button>
                </dt>
                <dd class="tabular" x-text="discountAmount ? '− ' + rs(discountAmount) : rs(0)"></dd>
            </div>
            <template x-if="marginVisible && cart.length">
                <div class="flex items-center justify-between rounded-lg bg-white px-2.5 py-1.5 text-xs ring-1 ring-zinc-200 dark:bg-zinc-900 dark:ring-zinc-800">
                    <dt class="flex items-center gap-1.5 text-zinc-500 dark:text-zinc-400"><x-icon name="trending-up" class="size-3.5" /> Profit on this bill</dt>
                    <dd class="tabular font-semibold" x-bind:class="profit.amount <= 0 ? 'text-red-600 dark:text-red-400' : 'text-brand-700 dark:text-brand-400'">
                        <span x-text="rs(profit.amount)"></span>
                        <span class="font-normal text-zinc-500" x-text="'· ' + rs(Math.max(0, billRoom - discountAmount)) + ' room left'"></span>
                    </dd>
                </div>
            </template>
            <div class="flex items-end justify-between border-t border-dashed border-zinc-200 pt-3 dark:border-zinc-700">
                <dt class="text-sm font-medium text-zinc-900 dark:text-white">Total</dt>
                <dd class="tabular text-[28px] leading-8 font-semibold tracking-tight text-zinc-950 dark:text-white" x-text="rs(total)"></dd>
            </div>
        </dl>
        <x-ui.button size="lg" class="mt-4 w-full" x-on:click="openPay()" x-bind:disabled="! cart.length">
            <x-icon name="credit-card" class="size-5" /> Take payment
            <x-ui.kbd class="ml-1 max-lg:hidden border-white/30 bg-white/15 text-white shadow-none dark:border-brand-950/20 dark:bg-brand-950/10 dark:text-brand-950">F8</x-ui.kbd>
        </x-ui.button>
    </div>
</div>
