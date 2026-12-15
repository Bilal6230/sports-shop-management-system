{{-- New purchase --}}
<x-ui.modal show="formOpen" title="New purchase" description="Add every product on the supplier's bill. Stock is added when you save." width="max-w-4xl">
    <template x-if="form">
        <form x-on:submit.prevent="save()" novalidate>
            <div class="scrollbar-thin max-h-[72dvh] space-y-6 overflow-y-auto p-6">
                {{-- Bill details --}}
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="space-y-1.5 sm:col-span-1">
                        <label for="pu-supplier" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Supplier</label>
                        <input id="pu-supplier" list="pu-suppliers" x-model="form.supplier" class="field" placeholder="e.g. Sialkot Sports Traders" x-bind:class="error('supplier') && 'border-red-400'">
                        <datalist id="pu-suppliers"><template x-for="s in suppliers" :key="s"><option x-bind:value="s"></option></template></datalist>
                        <p x-show="error('supplier')" x-text="error('supplier')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="pu-bill" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Supplier bill no. <span class="font-normal text-zinc-400">(optional)</span></label>
                        <input id="pu-bill" x-model="form.supplier_invoice" class="field tabular" placeholder="e.g. B-4821">
                    </div>
                    <div class="space-y-1.5">
                        <label for="pu-date" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Date received</label>
                        <input id="pu-date" type="date" x-model="form.date" class="field tabular">
                    </div>
                </div>

                {{-- Products --}}
                <section class="space-y-3">
                    <div class="relative">
                        <x-icon name="scan-barcode" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
                        <input x-ref="purchaseSearch" x-model="productQuery" autocomplete="off" class="field pl-9" placeholder="Add a product: search by name or code, or scan its barcode" aria-label="Add product"
                            x-on:keydown.enter.prevent="productMatches[0] && addProduct(productMatches[0])">
                        <ul x-show="productMatches.length" class="absolute inset-x-0 z-10 mt-1 overflow-hidden rounded-xl bg-white p-1 shadow-(--shadow-pop) ring-1 ring-zinc-900/5 dark:bg-zinc-800 dark:ring-white/10">
                            <template x-for="p in productMatches" :key="p.id">
                                <li>
                                    <button type="button" x-on:click="addProduct(p)" class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-zinc-50 dark:hover:bg-zinc-700/50">
                                        <span class="min-w-0"><span class="block truncate font-medium" x-text="p.name"></span><span class="tabular text-xs text-zinc-500"><span x-text="p.code"></span> · <span x-text="p.stock"></span> in stock</span></span>
                                        <span class="tabular shrink-0 text-xs text-zinc-500" x-text="'Last cost ' + rs(p.purchase_price)"></span>
                                    </button>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-800" x-bind:class="error('items') && 'border-red-300 dark:border-red-500/50'">
                        <table class="w-full text-sm">
                            <thead class="bg-zinc-50 text-left text-xs text-zinc-500 dark:bg-zinc-800/50 dark:text-zinc-400">
                                <tr>
                                    <th class="py-2.5 pr-3 pl-4 font-medium">Product</th>
                                    <th class="w-20 px-3 py-2.5 text-right font-medium sm:w-28">Qty</th>
                                    <th class="hidden w-36 px-3 py-2.5 text-right font-medium sm:table-cell">Unit cost</th>
                                    <th class="hidden w-32 px-3 py-2.5 text-right font-medium sm:table-cell">Total</th>
                                    <th class="w-10 py-2.5 pr-3"><span class="sr-only">Remove</span></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                                <template x-for="(line, index) in form.items" :key="line.product_id">
                                    <tr>
                                        <td class="py-2.5 pr-3 pl-4">
                                            <p class="font-medium text-zinc-900 dark:text-white" x-text="line.name"></p>
                                            <p class="tabular text-xs text-zinc-500"><span x-text="line.code"></span> · stock <span x-text="line.stock"></span> → <span class="font-medium text-brand-700 dark:text-brand-400" x-text="line.stock + (Number(line.qty) || 0)"></span></p>
                                            <div class="mt-2 flex items-center gap-2 sm:hidden"><input type="number" min="1" step="1" x-model="line.cost" class="field tabular h-9 w-24 text-right" x-bind:aria-label="'Unit cost for ' + line.name"><span class="tabular text-sm font-semibold whitespace-nowrap" x-text="'= ' + rs(lineTotal(line))"></span></div>
                                        </td>
                                        <td class="px-3 py-2.5 text-right align-top"><input type="number" min="1" step="1" inputmode="numeric" x-model="line.qty" class="field tabular h-9 text-right" x-bind:aria-label="'Quantity of ' + line.name"></td>
                                        <td class="hidden px-3 py-2.5 text-right align-top sm:table-cell">
                                            <input type="number" min="1" step="1" inputmode="numeric" x-model="line.cost" class="field tabular h-9 text-right" x-bind:aria-label="'Unit cost for ' + line.name">
                                            <p x-show="Number(line.cost) !== line.last_cost && Number(line.cost) > 0" class="tabular mt-1 text-[11px]" x-bind:class="Number(line.cost) > line.last_cost ? 'text-amber-600 dark:text-amber-400' : 'text-brand-700 dark:text-brand-400'" x-text="'was ' + rs(line.last_cost)"></p>
                                        </td>
                                        <td class="tabular hidden px-3 py-2.5 pt-4 text-right align-top font-semibold sm:table-cell" x-text="rs(lineTotal(line))"></td>
                                        <td class="py-2.5 pr-3 align-top"><button type="button" x-on:click="removeLine(index)" class="mt-0.5 grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10" x-bind:aria-label="'Remove ' + line.name"><x-icon name="trash-2" /></button></td>
                                    </tr>
                                </template>
                                <tr x-show="! form.items.length">
                                    <td colspan="5" class="px-4 py-10 text-center text-sm text-zinc-500">
                                        <x-icon name="package" class="mx-auto mb-2 size-6 text-zinc-300 dark:text-zinc-600" />
                                        No products yet. Search above or scan a barcode to add the first one.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p x-show="error('items')" x-text="error('items')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                </section>

                {{-- Payment and total --}}
                <div class="grid gap-6 sm:grid-cols-2">
                    <div class="space-y-4">
                        <fieldset class="space-y-1.5">
                            <legend class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Paid from</legend>
                            <div class="grid grid-cols-2 gap-2 pt-1.5">
                                @foreach (['Cash' => 'banknote', 'Bank' => 'landmark'] as $account => $icon)
                                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border p-3 transition" x-bind:class="form.paid_from === '{{ $account }}' ? 'border-brand-500 bg-brand-50/60 ring-4 ring-brand-500/10 dark:bg-brand-500/10' : 'border-zinc-200 hover:border-zinc-300 dark:border-zinc-700'">
                                        <input type="radio" value="{{ $account }}" x-model="form.paid_from" class="sr-only">
                                        <x-icon :name="$icon" class="size-5 text-zinc-500" />
                                        <span><span class="block text-sm font-medium">{{ $account === 'Cash' ? 'Shop cash' : 'Bank' }}</span><span class="tabular block text-xs text-zinc-500" x-text="rs(balances['{{ $account }}'])"></span></span>
                                    </label>
                                @endforeach
                            </div>
                            <p x-show="error('paid_from')" x-text="error('paid_from')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                        </fieldset>
                        <div class="space-y-1.5">
                            <label for="pu-note" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Note <span class="font-normal text-zinc-400">(optional)</span></label>
                            <input id="pu-note" x-model="form.note" class="field" placeholder="e.g. Delivered by supplier van">
                        </div>
                    </div>
                    <div class="flex flex-col justify-end rounded-xl bg-zinc-50 p-5 dark:bg-zinc-800/40">
                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between text-zinc-500"><dt>Products</dt><dd class="tabular" x-text="form.items.length"></dd></div>
                            <div class="flex justify-between text-zinc-500"><dt>Units</dt><dd class="tabular" x-text="formUnits"></dd></div>
                            <div class="flex items-baseline justify-between border-t border-zinc-200 pt-3 dark:border-zinc-700"><dt class="font-medium">Total</dt><dd class="tabular text-2xl font-semibold" x-text="rs(formTotal)"></dd></div>
                            <div class="flex justify-between text-xs" x-bind:class="balances[form.paid_from] < formTotal ? 'font-medium text-red-600 dark:text-red-400' : 'text-zinc-500'"><dt x-text="form.paid_from + ' after this purchase'"></dt><dd class="tabular" x-text="rs(balances[form.paid_from] - formTotal)"></dd></div>
                        </dl>
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-zinc-100 px-6 py-4 sm:flex-row sm:justify-end dark:border-zinc-800">
                <x-ui.button variant="secondary" x-on:click="formOpen = false">Cancel</x-ui.button>
                <x-ui.button variant="secondary" icon="printer" x-on:click="save(true)">Save and print</x-ui.button>
                <x-ui.button type="submit" icon="check">Save purchase</x-ui.button>
            </div>
        </form>
    </template>
</x-ui.modal>
