{{-- Which size, for a product that comes in several --}}
<x-ui.modal show="sizing" title="Choose the size" title-text="sizing ? sizing.name : ''" description="Choose the size." width="max-w-md">
    <template x-if="sizing">
        <div class="grid grid-cols-3 gap-2 p-6 sm:grid-cols-4">
            <template x-for="size in sizing.sizes" :key="size.id">
                <button type="button" x-on:click="pick(sizing, size)" x-bind:disabled="size.stock === 0"
                    x-bind:class="sizeInCart(size) ? 'border-brand-500 ring-1 ring-brand-500' : 'border-zinc-200 hover:border-zinc-300 dark:border-zinc-700 dark:hover:border-zinc-600'"
                    class="flex h-20 flex-col items-center justify-center rounded-xl border transition hover:bg-zinc-50 disabled:pointer-events-none disabled:opacity-45 dark:hover:bg-zinc-800">
                    <span class="max-w-full truncate px-1 text-lg font-semibold text-zinc-950 dark:text-white" x-text="size.name || 'No size'"></span>
                    <span class="tabular text-xs" x-bind:class="size.stock === 0 ? 'text-red-600 dark:text-red-400' : 'text-zinc-500 dark:text-zinc-400'" x-text="size.stock === 0 ? 'Sold out' : size.stock + ' left' + (sizeInCart(size) ? ' · ' + sizeInCart(size) + ' in cart' : '')"></span>
                </button>
            </template>
        </div>
    </template>
</x-ui.modal>

{{-- Bargain one line's price --}}
<x-ui.modal show="bargainLine" title="Bargain price" width="max-w-md">
    <template x-if="bargainLine">
        <form x-on:submit.prevent="applyBargain()" class="space-y-5 p-6">
            <div>
                <p class="font-medium text-zinc-900 dark:text-white" x-text="bargainLine.name"></p>
                <p class="tabular text-xs text-zinc-500"><span x-text="bargainLine.code"></span> · <span x-text="bargainLine.qty"></span> in cart · <span class="capitalize" x-text="priceMode"></span> price <span x-text="rs(price(bargainLine.product))"></span></p>
            </div>

            {{-- Price range: cost on the left, list price on the right --}}
            <template x-if="marginVisible">
                <div>
                    <div class="grid grid-cols-3 gap-2 text-xs">
                        <div class="rounded-xl bg-zinc-50 p-2.5 dark:bg-zinc-800/60"><p class="text-zinc-500">Cost</p><p class="tabular mt-0.5 text-sm font-semibold" x-text="rs(cost(bargainLine))"></p></div>
                        <div class="rounded-xl bg-zinc-50 p-2.5 dark:bg-zinc-800/60"><p class="text-zinc-500">Price</p><p class="tabular mt-0.5 text-sm font-semibold" x-text="rs(price(bargainLine.product))"></p></div>
                        <div class="rounded-xl bg-brand-50 p-2.5 dark:bg-brand-500/10"><p class="text-brand-800 dark:text-brand-300">Room to bargain</p><p class="tabular mt-0.5 text-sm font-semibold text-brand-800 dark:text-brand-300" x-text="rs(price(bargainLine.product) - floorPrice(bargainLine))"></p></div>
                    </div>
                    <div class="mt-4">
                        <div class="relative h-2 rounded-full bg-gradient-to-r from-red-400 via-amber-400 to-brand-500">
                            <span class="absolute top-1/2 size-4 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-zinc-900 shadow transition-all dark:border-zinc-900 dark:bg-white"
                                x-bind:style="`left: ${Math.min(100, Math.max(0, (bargainPrice - cost(bargainLine)) / Math.max(1, price(bargainLine.product) - cost(bargainLine)) * 100))}%`"></span>
                        </div>
                        <div class="tabular mt-1.5 flex justify-between text-[11px] text-zinc-500"><span>Cost</span><span>Price</span></div>
                    </div>
                </div>
            </template>

            <div>
                <label for="bargain-price" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Agreed price per item</label>
                <div class="relative mt-1.5">
                    <span class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-lg font-medium text-zinc-400">Rs.</span>
                    <input id="bargain-price" type="number" min="0" step="10" inputmode="numeric" x-model="bargainInput" data-autofocus x-on:focus="$el.select()" class="field tabular h-14 pl-14 text-2xl font-semibold" x-bind:class="bargainError && 'border-red-400 focus:border-red-500 focus:ring-red-500/15'">
                </div>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ([5 => '−5%', 10 => '−10%'] as $off => $label)
                        <button type="button" x-on:click="bargainPreset({{ $off }})" class="h-8 rounded-lg border border-zinc-200 px-3 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">{{ $label }}</button>
                    @endforeach
                    <button type="button" x-on:click="bargainPreset('floor')" class="h-8 rounded-lg border border-zinc-200 px-3 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">Lowest</button>
                    <button type="button" x-on:click="bargainInput = price(bargainLine.product)" class="h-8 rounded-lg px-3 text-sm font-medium text-zinc-500 hover:bg-zinc-50 dark:hover:bg-zinc-800">Full price</button>
                </div>
                <p x-show="bargainError" x-text="bargainError" class="mt-2 text-xs font-medium text-red-600 dark:text-red-400"></p>
                <template x-if="! bargainError">
                    <p class="mt-2 text-xs text-zinc-500">
                        <span x-show="marginVisible">Profit <span class="tabular font-medium" x-bind:class="margin(bargainLine, bargainPrice).percent < 15 ? 'text-amber-700 dark:text-amber-400' : 'text-brand-700 dark:text-brand-400'" x-text="rs(margin(bargainLine, bargainPrice).amount) + ' each (' + Math.round(margin(bargainLine, bargainPrice).percent) + '%)'"></span> · </span>
                        Customer saves <span class="tabular font-medium text-zinc-700 dark:text-zinc-300" x-text="rs((price(bargainLine.product) - bargainPrice) * bargainLine.qty)"></span><span x-show="! marginVisible"> · lowest you can go is <span class="tabular font-medium text-zinc-700 dark:text-zinc-300" x-text="rs(floorPrice(bargainLine))"></span></span>
                    </p>
                </template>
            </div>

            <div class="flex justify-end gap-2 border-t border-zinc-100 pt-5 dark:border-zinc-800">
                <x-ui.button variant="secondary" x-on:click="bargainLine = null">Cancel</x-ui.button>
                <x-ui.button type="submit" icon="check" x-bind:disabled="!! bargainError">Use this price</x-ui.button>
            </div>
        </form>
    </template>
</x-ui.modal>

{{-- Discount --}}
<x-ui.modal show="discountOpen" title="Bill discount" description="Applies to the whole bill." width="max-w-md">
    <form x-on:submit.prevent="applyDiscount()" class="space-y-5 p-6">
        <div class="grid grid-cols-2 rounded-xl bg-zinc-100 p-1 dark:bg-zinc-800">
            <button type="button" x-on:click="discountType = 'percent'" x-bind:class="discountType === 'percent' ? 'bg-white shadow-sm dark:bg-zinc-700' : 'text-zinc-500'" class="h-9 rounded-lg text-sm font-medium">Percentage (%)</button>
            <button type="button" x-on:click="discountType = 'amount'" x-bind:class="discountType === 'amount' ? 'bg-white shadow-sm dark:bg-zinc-700' : 'text-zinc-500'" class="h-9 rounded-lg text-sm font-medium">Amount (Rs.)</button>
        </div>
        <div>
            <label for="discount-value" class="text-sm font-medium text-zinc-700 dark:text-zinc-300" x-text="discountType === 'percent' ? 'Discount %' : 'Discount amount'"></label>
            <input id="discount-value" type="number" min="0" step="1" x-model="discountInput" class="field tabular mt-1.5 h-12 text-lg" x-bind:class="discountError && 'border-red-400 focus:border-red-500 focus:ring-red-500/15'" placeholder="0">
            <div class="mt-2 flex flex-wrap gap-2" x-show="discountType === 'percent'">
                @foreach ([2, 5, 10] as $preset)
                    <button type="button" x-on:click="discountInput = {{ $preset }}" class="h-8 rounded-lg border border-zinc-200 px-3 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800">{{ $preset }}%</button>
                @endforeach
            </div>
            <p x-show="discountError" x-text="discountError" class="mt-2 text-xs font-medium text-red-600 dark:text-red-400"></p>
            <p x-show="! discountError" class="mt-2 text-xs text-zinc-500">You can take off up to <span class="tabular font-medium text-zinc-700 dark:text-zinc-300" x-text="rs(billRoom)"></span> on this bill.</p>
            <template x-if="marginVisible">
                <div class="mt-3 grid grid-cols-3 gap-2 rounded-xl bg-zinc-50 p-3 text-xs dark:bg-zinc-800/60">
                    <div><p class="text-zinc-500">Cost of items</p><p class="tabular mt-0.5 font-semibold" x-text="rs(costTotal)"></p></div>
                    <div><p class="text-zinc-500">Bill after discount</p><p class="tabular mt-0.5 font-semibold" x-text="rs(Math.max(0, subtotal - discountPreview))"></p></div>
                    <div><p class="text-zinc-500">Profit left</p><p class="tabular mt-0.5 font-semibold" x-bind:class="subtotal - discountPreview - costTotal <= 0 ? 'text-red-600 dark:text-red-400' : 'text-brand-700 dark:text-brand-400'" x-text="rs(subtotal - discountPreview - costTotal)"></p></div>
                </div>
            </template>
        </div>
        <div class="flex justify-end gap-2 border-t border-zinc-100 pt-5 dark:border-zinc-800">
            <x-ui.button variant="ghost" x-on:click="discountInput = 0; applyDiscount()">Remove</x-ui.button>
            <x-ui.button type="submit" x-bind:disabled="!! discountError">Apply discount</x-ui.button>
        </div>
    </form>
</x-ui.modal>

{{-- Payment --}}
<x-ui.modal show="payOpen" title="Take payment" width="max-w-xl">
    <form x-on:submit.prevent="complete()" class="p-6">
        <div class="flex items-center justify-between rounded-2xl bg-zinc-950 px-5 py-4 text-white dark:bg-zinc-800">
            <div>
                <p class="text-xs text-zinc-400">Amount due</p>
                <p class="tabular text-3xl font-semibold tracking-tight" x-text="rs(total)"></p>
            </div>
            <div class="text-right text-xs text-zinc-400">
                <p><span x-text="itemCount"></span> items · <span class="capitalize" x-text="priceMode"></span> price</p>
                <p x-show="discountAmount" class="tabular mt-0.5 text-brand-300">Saved <span x-text="rs(discountAmount)"></span></p>
            </div>
        </div>

        <fieldset class="mt-5">
            <legend class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Payment method</legend>
            <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                @foreach (['Cash' => 'banknote', 'Bank' => 'landmark', 'JazzCash' => 'smartphone', 'Easypaisa' => 'smartphone'] as $name => $icon)
                    <button type="button" x-show="accounts.includes('{{ $name }}')" x-on:click="account = '{{ $name }}'; $nextTick(() => account === 'Cash' && $refs.received?.focus())" x-bind:aria-pressed="account === '{{ $name }}'"
                        x-bind:class="account === '{{ $name }}' ? 'border-brand-500 bg-brand-50 text-brand-800 ring-1 ring-brand-500 dark:bg-brand-500/10 dark:text-brand-200' : 'border-zinc-200 text-zinc-600 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800'"
                        class="flex h-16 flex-col items-center justify-center gap-1 rounded-xl border text-sm font-medium transition">
                        <x-icon :name="$icon" class="size-5" /> {{ $name }}
                    </button>
                @endforeach
            </div>
        </fieldset>

        <div x-show="account === 'Cash'" class="mt-5">
            <label for="received" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Cash received</label>
            <input id="received" x-ref="received" type="number" min="0" x-model="received" class="field tabular mt-1.5 h-14 text-2xl font-semibold" placeholder="0">
            <div class="mt-2 flex flex-wrap gap-2">
                <template x-for="amount in quickCash" :key="amount">
                    <button type="button" x-on:click="received = amount" class="tabular h-9 rounded-lg border border-zinc-200 px-3 text-sm font-medium hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800" x-text="amount === total ? 'Exact' : rs(amount)"></button>
                </template>
            </div>
        </div>

        <p x-show="account !== 'Cash'" class="mt-5 flex items-center gap-2 rounded-xl bg-sky-50 px-4 py-3 text-sm text-sky-800 dark:bg-sky-500/10 dark:text-sky-200">
            <x-icon name="info" /> Confirm the transfer of the full amount before completing the sale.
        </p>

        <div class="mt-5 flex items-center justify-between rounded-xl border border-dashed px-4 py-3" x-bind:class="received !== '' && receivedAmount < total ? 'border-red-300 bg-red-50/50 dark:border-red-500/40 dark:bg-red-500/5' : 'border-zinc-300 dark:border-zinc-700'">
            <span class="text-sm font-medium text-zinc-600 dark:text-zinc-400" x-text="received !== '' && receivedAmount < total ? 'Still due' : 'Change to return'"></span>
            <span class="tabular text-2xl font-semibold" x-bind:class="received !== '' && receivedAmount < total ? 'text-red-600 dark:text-red-400' : 'text-brand-700 dark:text-brand-400'" x-text="received !== '' && receivedAmount < total ? rs(total - receivedAmount) : rs(change)"></span>
        </div>

        <p x-show="payError" x-cloak role="alert" class="mt-5 flex items-start gap-2 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800 dark:bg-red-500/10 dark:text-red-200">
            <x-icon name="circle-alert" class="mt-0.5 shrink-0" /> <span x-text="payError"></span>
        </p>

        <div class="mt-6 flex gap-2">
            <x-ui.button variant="secondary" size="lg" x-on:click="payOpen = false">Back</x-ui.button>
            <x-ui.button type="submit" size="lg" class="flex-1" x-bind:disabled="! canComplete">
                <span x-show="! processing" class="flex items-center gap-2"><x-icon name="check" class="size-5" /> Complete sale <x-ui.kbd class="border-white/30 bg-white/15 text-white shadow-none">F8</x-ui.kbd></span>
                <span x-show="processing" x-cloak class="flex items-center gap-2">
                    <svg class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                    Saving sale…
                </span>
            </x-ui.button>
        </div>
    </form>
</x-ui.modal>

{{-- Clear cart --}}
<x-ui.modal show="clearOpen" title="Clear this bill?" width="max-w-sm">
    <div class="p-6">
        <p class="text-sm text-zinc-600 dark:text-zinc-400">All <span x-text="itemCount"></span> items and the discount will be removed. This can't be undone.</p>
        <div class="mt-6 flex justify-end gap-2">
            <x-ui.button variant="secondary" x-on:click="clearOpen = false">Keep bill</x-ui.button>
            <x-ui.button variant="danger" icon="trash-2" x-on:click="clearCart()">Clear cart</x-ui.button>
        </div>
    </div>
</x-ui.modal>

{{-- Sale complete --}}
<x-ui.modal show="doneOpen" title="Sale complete" width="max-w-md">
    <template x-if="lastSale">
        <div class="p-6 text-center">
            <div class="mx-auto grid size-16 place-items-center rounded-full bg-brand-50 text-brand-600 ring-8 ring-brand-50/50 dark:bg-brand-500/10 dark:text-brand-400 dark:ring-brand-500/5">
                <x-icon name="circle-check" class="size-8" />
            </div>
            <p class="mt-4 text-sm text-zinc-500 dark:text-zinc-400"><span x-text="lastSale.invoice"></span> · <span x-text="lastSale.account"></span></p>
            <p class="tabular mt-1 text-3xl font-semibold tracking-tight" x-text="rs(lastSale.total)"></p>
            <p x-show="lastSale.change" class="mt-3 inline-flex items-center gap-2 rounded-full bg-amber-50 px-3 py-1 text-sm font-medium text-amber-800 dark:bg-amber-500/10 dark:text-amber-300">
                <x-icon name="hand-coins" /> Give change: <span class="tabular" x-text="rs(lastSale.change)"></span>
            </p>
            <p class="mt-4 text-xs text-zinc-500">The sale is saved and the stock is updated.</p>

            <div class="mt-6 grid grid-cols-2 gap-2">
                <x-ui.button variant="secondary" icon="printer" x-on:click="print('80mm')">Receipt (80 mm)</x-ui.button>
                <x-ui.button variant="secondary" icon="printer" x-on:click="print('a4')">Invoice (A4)</x-ui.button>
            </div>
            <x-ui.button size="lg" class="mt-2 w-full" x-on:click="newSale()" icon-right="arrow-right">Start new sale</x-ui.button>
        </div>
    </template>
</x-ui.modal>

{{-- Printable receipt: hidden on screen, the only thing shown when printing. --}}
<div id="print-area" class="hidden print:block" aria-hidden="true">
    <template x-if="lastSale">
        <div x-bind:class="printSize === '80mm' ? 'w-[72mm] text-[11px]' : 'w-[180mm] text-[13px]'" class="bg-white p-2 font-sans text-black">
            <div class="text-center">
                <img src="{{ asset(config('shop.logo_receipt')) }}" alt="" width="900" height="806" class="mx-auto mb-1 h-auto w-[28mm]">
                <p class="text-[1.4em] font-bold">{{ config('shop.name') }}</p>
                <p>{{ config('shop.address') }}</p>
                <p>Tel: {{ config('shop.phone') }}</p>
            </div>
            <div class="my-2 border-t border-dashed border-black"></div>
            <div class="flex justify-between"><span>Invoice</span><span x-text="lastSale.invoice"></span></div>
            <div class="flex justify-between"><span>Date</span><span x-text="longDate(lastSale.date)"></span></div>
            <div class="flex justify-between"><span>Cashier</span><span x-text="lastSale.cashier"></span></div>
            <div class="my-2 border-t border-dashed border-black"></div>
            <table class="w-full">
                <thead><tr class="text-left"><th class="font-semibold">Item</th><th class="text-right font-semibold">Qty</th><th class="text-right font-semibold">Amount</th></tr></thead>
                <tbody>
                    <template x-for="line in lastSale.lines" :key="line.id">
                        <tr class="align-top"><td class="py-0.5 pr-1"><span x-text="line.name"></span><br><span class="text-[0.9em]" x-text="rs(line.price)"></span><span x-show="line.price < line.listPrice" class="text-[0.9em]" x-text="' (was ' + rs(line.listPrice) + ')'"></span></td><td class="text-right" x-text="line.qty"></td><td class="text-right" x-text="rs(line.total)"></td></tr>
                    </template>
                </tbody>
            </table>
            <div class="my-2 border-t border-dashed border-black"></div>
            <div class="flex justify-between"><span>Subtotal</span><span x-text="rs(lastSale.subtotal)"></span></div>
            <div class="flex justify-between" x-show="lastSale.discount"><span>Discount</span><span x-text="'− ' + rs(lastSale.discount)"></span></div>
            <div class="flex justify-between text-[1.25em] font-bold"><span>Total</span><span x-text="rs(lastSale.total)"></span></div>
            <div class="flex justify-between"><span x-text="lastSale.account"></span><span x-text="rs(lastSale.received)"></span></div>
            <div class="flex justify-between" x-show="lastSale.account === 'Cash'"><span>Change</span><span x-text="rs(lastSale.change)"></span></div>
            <div class="my-2 border-t border-dashed border-black"></div>
            <p class="text-center">{{ config('shop.invoice_footer') }}</p>
        </div>
    </template>
</div>
