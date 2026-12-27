{{-- Adjust stock: damaged, lost, found or a stock count --}}
<x-ui.modal show="adjustOpen" title="Adjust stock" description="Every change is saved to the movement history with your name." width="max-w-xl">
    <form x-on:submit.prevent="saveAdjust()" novalidate>
        <div class="scrollbar-thin max-h-[70dvh] space-y-5 overflow-y-auto p-6">
            {{-- Product --}}
            <div class="space-y-1.5">
                <label for="adj-product" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Product</label>
                <template x-if="adjustProduct">
                    <div class="flex items-center gap-3 rounded-xl border border-zinc-200 p-3 dark:border-zinc-700">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl" x-bind:class="tone(adjustProduct.tone)">
                            <x-ui.dynamic-icon expr="adjustProduct.icon" :names="$categoryIcons" class="size-5" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="flex items-center text-sm font-medium text-zinc-900 dark:text-white"><span class="truncate" x-text="adjustProduct.name"></span><span x-show="adjustProduct.size" class="tabular ml-1.5 shrink-0 rounded-md bg-zinc-100 px-1.5 py-px text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200" x-text="adjustProduct.size"></span></p>
                            <p class="tabular text-xs text-zinc-500"><span x-text="adjustProduct.code"></span> · <span x-text="adjustProduct.stock"></span> in stock</p>
                        </div>
                        <x-ui.button variant="ghost" size="sm" x-on:click="adjust.item_id = ''; $nextTick(() => $refs.adjSearch?.focus())">Change</x-ui.button>
                    </div>
                </template>
                <div x-show="! adjustProduct" class="relative">
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
                    <input id="adj-product" x-ref="adjSearch" x-model="productQuery" autocomplete="off" class="field pl-9" placeholder="Search by name and size, or scan a barcode" x-bind:class="adjustError('product') && 'border-red-400'"
                        x-on:keydown.enter.prevent="productMatches[0] && pickProduct(productMatches[0])">
                    <ul x-show="productMatches.length" class="absolute inset-x-0 z-10 mt-1 overflow-hidden rounded-xl bg-white p-1 shadow-(--shadow-pop) ring-1 ring-zinc-900/5 dark:bg-zinc-800 dark:ring-white/10">
                        <template x-for="p in productMatches" :key="p.id">
                            <li>
                                <button type="button" x-on:click="pickProduct(p)" class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm hover:bg-zinc-50 dark:hover:bg-zinc-700/50">
                                    <span class="min-w-0"><span class="flex items-center font-medium"><span class="truncate" x-text="p.name"></span><span x-show="p.size" class="tabular ml-1.5 shrink-0 rounded-md bg-zinc-100 px-1.5 py-px text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200" x-text="p.size"></span></span><span class="tabular text-xs text-zinc-500" x-text="p.code"></span></span>
                                    <span class="tabular shrink-0 text-xs text-zinc-500" x-text="p.stock + ' in stock'"></span>
                                </button>
                            </li>
                        </template>
                    </ul>
                </div>
                <p x-show="adjustError('product')" x-text="adjustError('product')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
            </div>

            {{-- Reason --}}
            <fieldset class="space-y-1.5">
                <legend class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Reason</legend>
                <div class="grid grid-cols-2 gap-2 pt-1.5">
                    <template x-for="r in reasons" :key="r.type">
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition" x-bind:class="adjust.type === r.type ? 'border-brand-500 bg-brand-50/60 ring-4 ring-brand-500/10 dark:bg-brand-500/10' : 'border-zinc-200 hover:border-zinc-300 dark:border-zinc-700 dark:hover:border-zinc-600'">
                            <input type="radio" name="adj-type" x-bind:value="r.type" x-model="adjust.type" class="sr-only">
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg" x-bind:class="r.sign < 0 ? 'bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400' : r.sign > 0 ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400' : 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400'">
                                <x-ui.dynamic-icon expr="r.icon" :names="['package-x', 'search', 'package', 'list-checks']" class="size-4" />
                            </span>
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-zinc-900 dark:text-white" x-text="r.label"></span>
                                <span class="block text-xs text-zinc-500" x-text="r.hint"></span>
                            </span>
                        </label>
                    </template>
                </div>
            </fieldset>

            {{-- Quantity --}}
            <div class="grid items-end gap-4 sm:grid-cols-2">
                <div class="space-y-1.5" x-show="adjust.type !== 'count'">
                    <label for="adj-qty" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Quantity</label>
                    <div class="flex">
                        <button type="button" x-on:click="adjust.quantity = Math.max(1, (Number(adjust.quantity) || 1) - 1)" class="grid w-10 shrink-0 place-items-center rounded-l-(--radius-control) border border-r-0 border-zinc-300 text-zinc-500 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800" aria-label="Decrease"><x-icon name="minus" /></button>
                        <input id="adj-qty" type="number" min="1" step="1" inputmode="numeric" x-model="adjust.quantity" class="field tabular rounded-none text-center" x-bind:class="adjustError('quantity') && 'border-red-400'">
                        <button type="button" x-on:click="adjust.quantity = (Number(adjust.quantity) || 0) + 1" class="grid w-10 shrink-0 place-items-center rounded-r-(--radius-control) border border-l-0 border-zinc-300 text-zinc-500 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-800" aria-label="Increase"><x-icon name="plus" /></button>
                    </div>
                </div>
                <div class="space-y-1.5" x-show="adjust.type === 'count'" x-cloak>
                    <label for="adj-counted" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Counted on the shelf</label>
                    <input id="adj-counted" type="number" min="0" step="1" inputmode="numeric" x-model="adjust.counted" class="field tabular" placeholder="0" x-bind:class="adjustError('quantity') && 'border-red-400'">
                </div>

                {{-- Preview --}}
                <div class="flex h-10 items-center justify-between rounded-(--radius-control) bg-zinc-50 px-3 text-sm dark:bg-zinc-800/50">
                    <template x-if="adjustProduct">
                        <span class="tabular flex items-center gap-2">
                            <span class="text-zinc-500" x-text="adjustProduct.stock"></span>
                            <x-icon name="arrow-right" class="size-3.5 text-zinc-400" />
                            <span class="font-semibold" x-bind:class="adjustProduct.stock + adjustChange < 0 ? 'text-red-600' : 'text-zinc-950 dark:text-white'" x-text="adjustProduct.stock + adjustChange"></span>
                        </span>
                    </template>
                    <span x-show="! adjustProduct" class="text-zinc-400">New stock</span>
                    <span x-show="adjustProduct && adjustChange" class="tabular rounded-md px-1.5 py-0.5 text-xs font-semibold" x-bind:class="adjustChange > 0 ? 'bg-brand-100 text-brand-800 dark:bg-brand-500/15 dark:text-brand-300' : 'bg-red-100 text-red-700 dark:bg-red-500/15 dark:text-red-300'" x-text="signed(adjustChange)"></span>
                </div>
            </div>
            <p x-show="adjustError('quantity')" x-text="adjustError('quantity')" class="-mt-3 text-xs font-medium text-red-600 dark:text-red-400"></p>

            {{-- Note --}}
            <div class="space-y-1.5">
                <label for="adj-note" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Note <span class="font-normal text-zinc-400" x-show="! ['damaged', 'lost'].includes(adjust.type)">(optional)</span></label>
                <textarea id="adj-note" x-model="adjust.note" rows="2" class="field h-auto py-2.5" placeholder="e.g. Handle cracked on display" x-bind:class="adjustError('note') && 'border-red-400'"></textarea>
                <p x-show="adjustError('note')" x-text="adjustError('note')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
            <x-ui.button variant="secondary" x-on:click="adjustOpen = false">Cancel</x-ui.button>
            <x-ui.button type="submit" x-bind:disabled="saving">Save adjustment</x-ui.button>
        </div>
    </form>
</x-ui.modal>
