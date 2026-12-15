{{-- Return items against the original invoice --}}
<x-ui.modal show="returnOpen" title="Return items" title-text="returnSale ? 'Return items from ' + returnSale.invoice : ''" description="Returned items go back into stock and the refund is taken from the chosen account." width="max-w-xl">
    <template x-if="ret">
        <form x-on:submit.prevent="saveReturn()" novalidate>
            <div class="scrollbar-thin max-h-[70dvh] space-y-5 overflow-y-auto p-6">
                <div class="space-y-1.5">
                    <p class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Items to return</p>
                    <ul class="divide-y divide-zinc-100 rounded-xl border border-zinc-200 dark:divide-zinc-800 dark:border-zinc-700" x-bind:class="touched && returnErrors.lines && 'border-red-300'">
                        <template x-for="l in ret.lines" :key="l.product_id">
                            <li class="flex items-center gap-3 px-4 py-3">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium" x-text="l.name"></p>
                                    <p class="tabular text-xs text-zinc-500"><span x-text="rs(l.price)"></span> each · <span x-text="l.max"></span> can be returned</p>
                                </div>
                                <div class="flex items-center rounded-lg border border-zinc-300 dark:border-zinc-700">
                                    <button type="button" x-on:click="l.qty = Math.max(0, l.qty - 1)" class="grid size-8 place-items-center text-zinc-500 hover:bg-zinc-50 disabled:opacity-40 dark:hover:bg-zinc-800" x-bind:disabled="l.qty === 0" x-bind:aria-label="'Return one less ' + l.name"><x-icon name="minus" /></button>
                                    <span class="tabular w-8 text-center text-sm font-semibold" x-text="l.qty"></span>
                                    <button type="button" x-on:click="l.qty = Math.min(l.max, l.qty + 1)" class="grid size-8 place-items-center text-zinc-500 hover:bg-zinc-50 disabled:opacity-40 dark:hover:bg-zinc-800" x-bind:disabled="l.qty === l.max" x-bind:aria-label="'Return one more ' + l.name"><x-icon name="plus" /></button>
                                </div>
                            </li>
                        </template>
                    </ul>
                    <p x-show="touched && returnErrors.lines" x-text="returnErrors.lines" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="ret-reason" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Reason</label>
                        <div class="relative">
                            <select id="ret-reason" x-model="ret.reason" class="field appearance-none pr-9" x-bind:class="touched && returnErrors.reason && 'border-red-400'">
                                <option value="">Choose…</option>
                                <template x-for="r in reasons" :key="r"><option x-bind:value="r" x-text="r"></option></template>
                            </select>
                            <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-zinc-400" />
                        </div>
                        <p x-show="touched && returnErrors.reason" x-text="returnErrors.reason" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="ret-method" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Refund by</label>
                        <div class="relative">
                            <select id="ret-method" x-model="ret.method" class="field appearance-none pr-9">
                                <template x-for="m in methods" :key="m"><option x-bind:value="m" x-text="m" x-bind:selected="m === ret.method"></option></template>
                            </select>
                            <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-zinc-400" />
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-xl bg-zinc-50 px-4 py-3 dark:bg-zinc-800/50">
                    <div>
                        <p class="text-sm font-medium">Refund</p>
                        <p class="text-xs text-zinc-500" x-show="returnSale?.discount">Includes this bill's discount</p>
                    </div>
                    <p class="tabular text-2xl font-semibold" x-text="rs(refund)"></p>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <x-ui.button variant="secondary" x-on:click="returnOpen = false">Cancel</x-ui.button>
                <x-ui.button type="submit" icon="rotate-ccw">Save return</x-ui.button>
            </div>
        </form>
    </template>
</x-ui.modal>
