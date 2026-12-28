{{-- Move money between accounts --}}
<x-ui.modal show="transferOpen" title="Move money" description="For example cash put in the bank, or JazzCash taken out as cash." width="max-w-lg">
    <template x-if="transfer">
        <form x-on:submit.prevent="saveTransfer()" novalidate>
            <div class="scrollbar-thin max-h-[72dvh] space-y-5 overflow-y-auto p-6">
                <div class="space-y-1.5">
                    <label for="tr-amount" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Amount</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-lg font-medium text-zinc-400">Rs.</span>
                        <input id="tr-amount" type="number" min="1" step="1" inputmode="numeric" x-model="transfer.amount" data-autofocus class="field tabular h-14 pl-14 text-2xl font-semibold" placeholder="0" x-bind:class="error('amount') && 'border-red-400'">
                    </div>
                    <p x-show="error('amount')" x-text="error('amount')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    <p x-show="Number(transfer.amount) > balances[transfer.from_account]" class="text-xs font-medium text-amber-700 dark:text-amber-400">This is more than the system expects in that account. You can still save it.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="tr-from" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">From</label>
                        <div class="relative">
                            <select id="tr-from" x-model="transfer.from_account" class="field appearance-none pr-8">
                                @foreach ($accounts as $key => $meta)
                                    <option value="{{ $key }}">{{ $meta['label'] }}</option>
                                @endforeach
                            </select>
                            <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-zinc-400" />
                        </div>
                        <p class="tabular text-xs" x-bind:class="balances[transfer.from_account] < 0 ? 'text-red-600 dark:text-red-400' : 'text-zinc-500'" x-text="rs(balances[transfer.from_account])"></p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="tr-to" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">To</label>
                        <div class="relative">
                            <select id="tr-to" x-model="transfer.to_account" class="field appearance-none pr-8">
                                @foreach ($accounts as $key => $meta)
                                    <option value="{{ $key }}">{{ $meta['label'] }}</option>
                                @endforeach
                            </select>
                            <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-zinc-400" />
                        </div>
                        <p class="tabular text-xs" x-bind:class="balances[transfer.to_account] < 0 ? 'text-red-600 dark:text-red-400' : 'text-zinc-500'" x-text="rs(balances[transfer.to_account])"></p>
                        <p x-show="error('to_account')" x-text="error('to_account')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-[180px_1fr]">
                    <div class="space-y-1.5">
                        <label for="tr-date" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Date</label>
                        <input id="tr-date" type="date" x-model="transfer.moved_on" class="field tabular" x-bind:class="error('moved_on') && 'border-red-400'">
                        <p x-show="error('moved_on')" x-text="error('moved_on')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="tr-note" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Note <span class="font-normal text-zinc-400">(optional)</span></label>
                        <input id="tr-note" x-model="transfer.note" maxlength="150" class="field" placeholder="e.g. Deposit slip number">
                    </div>
                </div>
                <p x-show="serverError" x-text="serverError" role="alert" class="rounded-xl bg-red-50 px-3 py-2 text-sm font-medium text-red-700 dark:bg-red-500/10 dark:text-red-300"></p>
            </div>
            <div class="flex justify-end gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <x-ui.button variant="secondary" x-on:click="transferOpen = false">Close</x-ui.button>
                <x-ui.button type="submit" icon="check" x-bind:disabled="saving">Move money</x-ui.button>
            </div>
        </form>
    </template>
</x-ui.modal>

{{-- Cancel a transfer --}}
<x-ui.modal show="undoTarget" title="Cancel transfer" width="max-w-sm">
    <template x-if="undoTarget">
        <div class="p-6">
            <p class="text-sm text-zinc-600 dark:text-zinc-400">Cancel <span class="font-medium text-zinc-900 dark:text-white" x-text="undoTarget.reference"></span>? <span class="tabular" x-text="rs(Math.abs(undoTarget.amount))"></span> goes back to the account it came from.</p>
            <p x-show="serverError" x-text="serverError" role="alert" class="mt-4 rounded-xl bg-red-50 px-3 py-2 text-sm font-medium text-red-700 dark:bg-red-500/10 dark:text-red-300"></p>
            <div class="mt-6 flex justify-end gap-2">
                <x-ui.button variant="secondary" x-on:click="undoTarget = null">Keep it</x-ui.button>
                <x-ui.button variant="danger" x-bind:disabled="saving" x-on:click="undoTransfer()">Cancel transfer</x-ui.button>
            </div>
        </div>
    </template>
</x-ui.modal>

{{-- Starting balances --}}
<x-ui.modal show="openingOpen" title="Starting balances" description="Count what each account holds and type it under “In it now”. The starting amount is worked out from it." width="max-w-xl">
    <template x-if="opening">
        <form x-on:submit.prevent="saveOpening()" novalidate>
            <div class="scrollbar-thin max-h-[72dvh] space-y-4 overflow-y-auto p-6">
                <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)_minmax(0,1.2fr)] items-center gap-3 text-xs font-medium text-zinc-500">
                    <span>Account</span><span>Before the first record</span><span>In it now</span>
                </div>
                @foreach ($accounts as $key => $meta)
                    <div class="grid grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)_minmax(0,1.2fr)] items-center gap-3">
                        <span class="flex min-w-0 items-center gap-2 text-sm font-medium text-zinc-800 dark:text-zinc-200"><x-icon :name="$meta['icon']" class="hidden shrink-0 text-zinc-400 sm:block" /> <span class="truncate">{{ $meta['label'] }}</span></span>
                        <input type="number" step="1" x-model="opening['{{ $key }}'].start" x-on:input="startTyped(opening['{{ $key }}'])" class="field tabular" aria-label="{{ $meta['label'] }} before the first record">
                        <input type="number" step="1" x-model="opening['{{ $key }}'].now" x-on:input="nowTyped(opening['{{ $key }}'])" class="field tabular" aria-label="{{ $meta['label'] }} now" @if ($loop->first) data-autofocus @endif>
                    </div>
                @endforeach
                <p x-show="touched && openingWrong" class="text-xs font-medium text-red-600 dark:text-red-400">Enter every amount in whole rupees, or 0.</p>
                <p x-show="serverError" x-text="serverError" role="alert" class="rounded-xl bg-red-50 px-3 py-2 text-sm font-medium text-red-700 dark:bg-red-500/10 dark:text-red-300"></p>
                <p class="flex items-start gap-2 text-xs text-zinc-500 dark:text-zinc-400"><x-icon name="info" class="mt-px size-3.5 shrink-0 text-zinc-400" /><span>Record everything you have already sold, bought and spent first. Changes are kept in the staff activity log.</span></p>
            </div>
            <div class="flex justify-end gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <x-ui.button variant="secondary" x-on:click="openingOpen = false">Cancel</x-ui.button>
                <x-ui.button type="submit" icon="check" x-bind:disabled="saving">Save balances</x-ui.button>
            </div>
        </form>
    </template>
</x-ui.modal>
