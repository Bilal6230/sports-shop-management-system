{{-- Exchange: take items back and give others, settling the difference --}}
<x-ui.modal show="exchangeOpen" title="Exchange" title-text="exchangeSale ? 'Exchange items from ' + exchangeSale.invoice : ''" description="The customer brings items back and takes others. Stock moves both ways." width="max-w-3xl">
    <template x-if="exc">
        <form x-on:submit.prevent="saveExchange()" novalidate>
            <div class="scrollbar-thin max-h-[72dvh] overflow-y-auto p-6">
                <div class="grid gap-6 md:grid-cols-2">
                    {{-- Coming back --}}
                    <section class="space-y-2">
                        <h3 class="flex items-center gap-2 text-sm font-medium text-zinc-700 dark:text-zinc-300"><x-icon name="rotate-ccw" class="text-zinc-400" /> Customer returns</h3>
                        <ul class="divide-y divide-zinc-100 rounded-xl border border-zinc-200 dark:divide-zinc-800 dark:border-zinc-700" x-bind:class="touched && exchangeErrors.lines && 'border-red-300'">
                            <template x-for="l in exc.lines" :key="l.product_id">
                                <li class="flex items-center gap-3 px-3 py-2.5">
                                    <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium" x-text="l.name"></p><p class="tabular text-xs text-zinc-500" x-text="rs(l.price) + ' · ' + l.max + ' on bill'"></p></div>
                                    <div class="flex items-center rounded-lg border border-zinc-300 dark:border-zinc-700">
                                        <button type="button" x-on:click="l.qty = Math.max(0, l.qty - 1)" class="grid size-7 place-items-center text-zinc-500" x-bind:disabled="l.qty === 0" aria-label="Less"><x-icon name="minus" class="size-3.5" /></button>
                                        <span class="tabular w-7 text-center text-sm font-semibold" x-text="l.qty"></span>
                                        <button type="button" x-on:click="l.qty = Math.min(l.max, l.qty + 1)" class="grid size-7 place-items-center text-zinc-500" x-bind:disabled="l.qty === l.max" aria-label="More"><x-icon name="plus" class="size-3.5" /></button>
                                    </div>
                                </li>
                            </template>
                        </ul>
                        <p x-show="touched && exchangeErrors.lines" x-text="exchangeErrors.lines" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    </section>

                    {{-- Going out --}}
                    <section class="space-y-2">
                        <h3 class="flex items-center gap-2 text-sm font-medium text-zinc-700 dark:text-zinc-300"><x-icon name="shopping-cart" class="text-zinc-400" /> Customer takes instead</h3>
                        <div class="relative">
                            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
                            <input x-model="productQuery" autocomplete="off" class="field pl-9" placeholder="Search or scan a product" aria-label="Add product to give" x-on:keydown.enter.prevent="productMatches[0] && addIssued(productMatches[0])">
                            <ul x-show="productMatches.length" class="absolute inset-x-0 z-10 mt-1 overflow-hidden rounded-xl bg-white p-1 shadow-(--shadow-pop) ring-1 ring-zinc-900/5 dark:bg-zinc-800 dark:ring-white/10">
                                <template x-for="p in productMatches" :key="p.id">
                                    <li><button type="button" x-on:click="addIssued(p)" class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-zinc-50 dark:hover:bg-zinc-700/50"><span class="truncate font-medium" x-text="p.name"></span><span class="tabular shrink-0 text-xs text-zinc-500" x-text="rs(p.retail_price) + ' · ' + p.stock + ' left'"></span></button></li>
                                </template>
                            </ul>
                        </div>
                        <ul class="divide-y divide-zinc-100 rounded-xl border border-dashed border-zinc-300 dark:divide-zinc-800 dark:border-zinc-700" x-show="exc.issued.length">
                            <template x-for="(l, index) in exc.issued" :key="l.product_id">
                                <li class="flex items-center gap-3 px-3 py-2.5">
                                    <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium" x-text="l.name"></p><p class="tabular text-xs text-zinc-500" x-text="rs(l.price)"></p></div>
                                    <div class="flex items-center rounded-lg border border-zinc-300 dark:border-zinc-700">
                                        <button type="button" x-on:click="l.qty > 1 ? l.qty-- : exc.issued.splice(index, 1)" class="grid size-7 place-items-center text-zinc-500" aria-label="Less"><x-icon name="minus" class="size-3.5" /></button>
                                        <span class="tabular w-7 text-center text-sm font-semibold" x-text="l.qty"></span>
                                        <button type="button" x-on:click="l.qty++" class="grid size-7 place-items-center text-zinc-500" aria-label="More"><x-icon name="plus" class="size-3.5" /></button>
                                    </div>
                                </li>
                            </template>
                        </ul>
                        <p x-show="! exc.issued.length" class="rounded-xl border border-dashed border-zinc-300 px-3 py-6 text-center text-sm text-zinc-500 dark:border-zinc-700" x-bind:class="touched && exchangeErrors.issued && 'border-red-300'">Add the product the customer is taking.</p>
                        <p x-show="touched && exchangeErrors.issued" x-text="exchangeErrors.issued" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    </section>
                </div>

                {{-- Settlement --}}
                <div class="mt-6 grid gap-4 rounded-xl bg-zinc-50 p-4 sm:grid-cols-[1fr_auto] sm:items-center dark:bg-zinc-800/50">
                    <dl class="tabular grid grid-cols-3 gap-3 text-sm">
                        <div><dt class="text-xs text-zinc-500">Returned</dt><dd class="font-semibold" x-text="rs(exchangeValues.returned)"></dd></div>
                        <div><dt class="text-xs text-zinc-500">New items</dt><dd class="font-semibold" x-text="rs(exchangeValues.issued)"></dd></div>
                        <div><dt class="text-xs text-zinc-500" x-text="differenceLabel(exchangeValues.difference)"></dt><dd class="text-lg font-semibold" x-bind:class="exchangeValues.difference > 0 ? 'text-brand-700 dark:text-brand-400' : exchangeValues.difference < 0 ? 'text-red-600 dark:text-red-400' : ''" x-text="rs(Math.abs(exchangeValues.difference))"></dd></div>
                    </dl>
                    <div x-show="exchangeValues.difference !== 0" class="relative">
                        <label for="exc-method" class="sr-only">Payment method</label>
                        <select id="exc-method" x-model="exc.method" class="field appearance-none pr-9 sm:w-40">
                            <template x-for="m in methods" :key="m"><option x-bind:value="m" x-text="m" x-bind:selected="m === exc.method"></option></template>
                        </select>
                        <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-zinc-400" />
                    </div>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <x-ui.button variant="secondary" x-on:click="exchangeOpen = false">Cancel</x-ui.button>
                <x-ui.button type="submit" icon="arrow-left-right">Save exchange</x-ui.button>
            </div>
        </form>
    </template>
</x-ui.modal>
