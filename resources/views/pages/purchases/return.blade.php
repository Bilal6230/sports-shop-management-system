{{-- Send goods back to the party --}}
<x-ui.modal show="returnOpen" title="Return goods" title-text="ret ? 'Return goods from ' + ret.purchase.reference : ''" description="The goods leave your stock, at the price they were bought for. Bilti isn't refunded." width="max-w-xl">
    <template x-if="ret">
        <form x-on:submit.prevent="saveReturn()" novalidate>
            <div class="scrollbar-thin max-h-[70dvh] space-y-5 overflow-y-auto p-6">
                <div class="space-y-1.5">
                    <p class="text-sm font-medium text-zinc-700 dark:text-zinc-300">How many go back?</p>
                    <ul class="divide-y divide-zinc-100 rounded-xl border border-zinc-200 dark:divide-zinc-800 dark:border-zinc-700" x-bind:class="returnError('items') && 'border-red-300'">
                        <template x-for="l in ret.lines" :key="l.id">
                            <li class="flex items-center gap-3 px-4 py-3">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium" x-text="l.name"></p>
                                    <p class="tabular text-xs text-zinc-500"><span x-text="cost(l.unit_cost)"></span> each · up to <span x-text="l.max"></span><span x-show="l.max < l.left"> (what's left in stock)</span></p>
                                </div>
                                <input type="number" min="0" step="1" inputmode="numeric" x-model="l.qty" x-bind:max="l.max" x-bind:disabled="l.max === 0" class="field tabular h-9 w-24 text-right" x-bind:aria-label="'Return quantity of ' + l.name">
                            </li>
                        </template>
                    </ul>
                    <p x-show="returnError('items')" x-text="returnError('items')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                </div>
                <fieldset>
                    <legend class="mb-1.5 text-sm font-medium text-zinc-700 dark:text-zinc-300">What happens to the money?</legend>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach (['' => 'Off the khata', 'Cash' => 'Back in cash', 'Bank' => 'Back in bank'] as $value => $label)
                            <label class="flex cursor-pointer items-center justify-center rounded-xl border px-3 py-2.5 text-center text-sm font-medium transition" x-bind:class="ret.refund_to === '{{ $value }}' ? 'border-brand-500 bg-brand-50/60 ring-4 ring-brand-500/10 dark:bg-brand-500/10' : 'border-zinc-200 hover:border-zinc-300 dark:border-zinc-700'">
                                <input type="radio" value="{{ $value }}" x-model="ret.refund_to" class="sr-only">{{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="sr-date" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Date</label>
                        <input id="sr-date" type="date" x-model="ret.date" max="{{ today()->toDateString() }}" class="field tabular" x-bind:class="returnError('returned_on') && 'border-red-400'">
                        <p x-show="returnError('returned_on')" x-text="returnError('returned_on')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="sr-note" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Reason <span class="font-normal text-zinc-400">(optional)</span></label>
                        <input id="sr-note" x-model="ret.note" maxlength="255" class="field" placeholder="e.g. Stitching open">
                    </div>
                </div>
                <div class="flex items-center justify-between rounded-xl bg-zinc-50 px-4 py-3 dark:bg-zinc-800/50">
                    <p class="text-sm font-medium" x-text="ret.refund_to ? 'You get back' : 'Taken off the khata'"></p>
                    <p class="tabular text-2xl font-semibold" x-text="rs(returnTotal)"></p>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <x-ui.button variant="secondary" x-on:click="returnOpen = false">Close</x-ui.button>
                <x-ui.button type="submit" icon="rotate-ccw" x-bind:disabled="saving">Save return</x-ui.button>
            </div>
        </form>
    </template>
</x-ui.modal>
