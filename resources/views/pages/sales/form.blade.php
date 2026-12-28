{{-- Take goods back from a bill. In an exchange the customer also takes others, and the difference is settled. --}}
<x-ui.modal show="formOpen" title="Return or exchange" title-text="form ? (form.exchange ? 'Exchange items from ' : 'Return items from ') + form.sale.invoice : ''" width="max-w-2xl">
    <template x-if="form">
        <form x-on:submit.prevent="saveForm()" novalidate>
            <div class="scrollbar-thin max-h-[72dvh] space-y-6 overflow-y-auto p-6">
                {{-- Coming back --}}
                <section class="space-y-2">
                    <h3 class="flex items-center gap-2 text-sm font-medium text-zinc-700 dark:text-zinc-300"><x-icon name="rotate-ccw" class="text-zinc-400" /> Customer brings back</h3>
                    <ul class="divide-y divide-zinc-100 rounded-xl border border-zinc-200 dark:divide-zinc-800 dark:border-zinc-700" x-bind:class="error('lines') && 'border-red-300'">
                        <template x-for="l in form.lines" :key="l.id">
                            <li class="flex items-center gap-3 px-4 py-3">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium" x-text="l.name"></p>
                                    <p class="tabular text-xs text-zinc-500" x-text="rs(l.price) + ' each · ' + l.max + ' can come back'"></p>
                                </div>
                                <div class="flex items-center rounded-lg border border-zinc-300 dark:border-zinc-700">
                                    <button type="button" x-on:click="l.back--" class="grid size-9 place-items-center text-zinc-500 hover:bg-zinc-50 disabled:opacity-40 dark:hover:bg-zinc-800" x-bind:disabled="l.back === 0" x-bind:aria-label="'One less ' + l.name"><x-icon name="minus" /></button>
                                    <span class="tabular w-8 text-center text-sm font-semibold" x-text="l.back"></span>
                                    <button type="button" x-on:click="l.back++" class="grid size-9 place-items-center text-zinc-500 hover:bg-zinc-50 disabled:opacity-40 dark:hover:bg-zinc-800" x-bind:disabled="l.back === l.max" x-bind:aria-label="'One more ' + l.name"><x-icon name="plus" /></button>
                                </div>
                            </li>
                        </template>
                    </ul>
                    <p x-show="error('lines')" x-text="error('lines')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                </section>

                {{-- Going out --}}
                <section x-show="form.exchange" class="space-y-2">
                    <h3 class="flex items-center gap-2 text-sm font-medium text-zinc-700 dark:text-zinc-300"><x-icon name="shopping-cart" class="text-zinc-400" /> Customer takes instead</h3>
                    <div class="relative">
                        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
                        <input x-model="productQuery" autocomplete="off" class="field pl-9" placeholder="Scan, or search by product and size" aria-label="Add a product to give" x-on:keydown.enter.prevent="productMatches[0] && canGive(productMatches[0]) && addIssued(productMatches[0])">
                        <ul x-show="productMatches.length" class="absolute inset-x-0 z-10 mt-1 overflow-hidden rounded-xl bg-white p-1 shadow-(--shadow-pop) ring-1 ring-zinc-900/5 dark:bg-zinc-800 dark:ring-white/10">
                            <template x-for="p in productMatches" :key="p.id">
                                <li><button type="button" x-on:click="addIssued(p)" x-bind:disabled="! canGive(p)" class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-zinc-50 disabled:opacity-50 dark:hover:bg-zinc-700/50"><span class="truncate font-medium" x-text="p.name"></span><span class="tabular shrink-0 text-xs text-zinc-500" x-text="rs(listPrice(p)) + ' · ' + (p.stock > 0 ? p.stock + ' left' : 'out of stock')"></span></button></li>
                            </template>
                        </ul>
                    </div>
                    <ul class="divide-y divide-zinc-100 rounded-xl border border-zinc-200 dark:divide-zinc-800 dark:border-zinc-700" x-show="form.issued.length">
                        <template x-for="(l, index) in form.issued" :key="l.product.id">
                            <li class="flex flex-wrap items-center gap-3 px-4 py-3">
                                <div class="min-w-40 flex-1">
                                    <p class="text-sm font-medium" x-text="l.product.name"></p>
                                    <p class="tabular text-xs text-zinc-500" x-text="'Price ' + rs(listPrice(l.product)) + ' · ' + Math.max(0, l.product.stock) + ' left'"></p>
                                </div>
                                <label class="relative w-32">
                                    <span class="sr-only" x-text="'Agreed price of ' + l.product.name"></span>
                                    <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm text-zinc-400">Rs.</span>
                                    <input type="number" min="0" step="1" x-bind:value="l.typed === '' ? startPrice(l) : l.typed" x-on:input="l.typed = $event.target.value" class="field tabular h-9 pl-10 text-right">
                                </label>
                                <div class="flex items-center rounded-lg border border-zinc-300 dark:border-zinc-700">
                                    <button type="button" x-on:click="l.qty > 1 ? l.qty-- : form.issued.splice(index, 1)" class="grid size-9 place-items-center text-zinc-500 hover:bg-zinc-50 dark:hover:bg-zinc-800" x-bind:aria-label="'One less ' + l.product.name"><x-icon name="minus" /></button>
                                    <span class="tabular w-8 text-center text-sm font-semibold" x-text="l.qty"></span>
                                    <button type="button" x-on:click="l.qty++" x-bind:disabled="! canGive(l.product, l.qty + 1)" class="grid size-9 place-items-center text-zinc-500 hover:bg-zinc-50 disabled:opacity-40 dark:hover:bg-zinc-800" x-bind:aria-label="'One more ' + l.product.name"><x-icon name="plus" /></button>
                                </div>
                            </li>
                        </template>
                    </ul>
                    <p x-show="error('issued')" x-text="error('issued')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                </section>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="ret-reason" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Reason</label>
                        <div class="relative">
                            <select id="ret-reason" x-model="form.reason" x-on:change="reasonChosen()" class="field appearance-none pr-9" x-bind:class="error('reason') && 'border-red-400'">
                                <option value="">Choose…</option>
                                <template x-for="r in reasons" :key="r"><option x-bind:value="r" x-text="r"></option></template>
                            </select>
                            <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-zinc-400" />
                        </div>
                        <p x-show="error('reason')" x-text="error('reason')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    </div>
                    <div class="space-y-1.5" x-show="difference !== 0">
                        <label for="ret-account" class="text-sm font-medium text-zinc-700 dark:text-zinc-300" x-text="difference > 0 ? 'Customer pays by' : 'Give back by'"></label>
                        <div class="relative">
                            <select id="ret-account" x-model="form.account" class="field appearance-none pr-9">
                                <template x-for="a in openAccounts" :key="a"><option x-bind:value="a" x-text="a" x-bind:selected="a === form.account"></option></template>
                            </select>
                            <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-zinc-400" />
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Damaged, can’t be sold again</p>
                        <p class="text-xs text-zinc-500" x-text="form.damaged ? 'It’s recorded as damaged and doesn’t go back into stock.' : 'It goes back into stock.'"></p>
                    </div>
                    <x-ui.switch model="form.damaged" label="Damaged, can’t be sold again" />
                </div>

                {{-- Settlement --}}
                <div class="flex flex-wrap items-end justify-between gap-4 rounded-xl bg-zinc-50 px-4 py-3 dark:bg-zinc-800/50">
                    <dl class="tabular flex gap-6 text-sm">
                        <div><dt class="text-xs text-zinc-500">Brought back</dt><dd class="font-semibold" x-text="rs(returnedValue)"></dd></div>
                        <div x-show="form.exchange"><dt class="text-xs text-zinc-500">New items</dt><dd class="font-semibold" x-text="rs(issuedValue)"></dd></div>
                    </dl>
                    <div class="text-right">
                        <p class="text-xs text-zinc-500" x-text="form.exchange ? differenceLabel(difference) : 'Refund'"></p>
                        <p class="tabular text-2xl font-semibold" x-bind:class="difference > 0 && 'text-brand-700 dark:text-brand-400'" x-text="rs(Math.abs(difference))"></p>
                    </div>
                    <p class="w-full text-xs text-zinc-500" x-show="form.sale.discount">This bill had <span class="tabular" x-text="rs(form.sale.discount)"></span> off, so items come back at what was really paid for them.</p>
                </div>
                <p x-show="serverError" x-text="serverError" role="alert" class="text-sm font-medium text-red-600 dark:text-red-400"></p>
            </div>
            <div class="flex justify-end gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <x-ui.button variant="secondary" x-on:click="formOpen = false">Close</x-ui.button>
                <x-ui.button type="submit" x-bind:disabled="saving"><span x-text="form.exchange ? 'Save exchange' : 'Save return'"></span></x-ui.button>
            </div>
        </form>
    </template>
</x-ui.modal>
