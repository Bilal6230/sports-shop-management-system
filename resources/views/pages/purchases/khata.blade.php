@php
    $entryLabels = ['purchase' => 'Goods bought', 'return' => 'Goods returned', 'payment' => 'Paid', 'refund' => 'Money received'];
    $option = 'flex cursor-pointer items-center justify-center rounded-xl border px-3 py-2.5 text-center text-sm font-medium transition';
    $chosen = "'border-brand-500 bg-brand-50/60 ring-4 ring-brand-500/10 dark:bg-brand-500/10' : 'border-zinc-200 hover:border-zinc-300 dark:border-zinc-700'";
@endphp

{{-- One party's khata, newest first --}}
<x-ui.modal show="khataOpen" title="Party khata" title-text="khataParty?.name ?? ''" width="max-w-3xl">
    <template x-if="khataParty">
        <div>
            <div class="flex flex-wrap items-end justify-between gap-3 border-b border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <div>
                    <p class="text-sm text-zinc-500" x-text="balanceLabel(khataParty.balance)"></p>
                    <p class="tabular text-3xl font-semibold" x-bind:class="khataParty.balance > 0 && 'text-amber-700 dark:text-amber-400'" x-text="rs(Math.abs(khataParty.balance))"></p>
                </div>
                <p class="tabular text-right text-xs text-zinc-500" x-text="[khataParty.phone, khataParty.address].filter(Boolean).join(' · ')"></p>
            </div>
            <div class="scrollbar-thin max-h-[55dvh] overflow-y-auto">
                <p x-show="! khata" class="px-6 py-10 text-center text-sm text-zinc-500">Loading…</p>
                <ul x-show="khata" class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    <template x-for="row in [...(khata ?? [])].reverse()" :key="row.type + row.id">
                        <li class="flex items-center gap-3 px-6 py-3">
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium"><span x-text="@js($entryLabels)[row.type]"></span> <span class="tabular font-mono text-xs font-normal text-zinc-400" x-text="row.reference"></span></p>
                                <p class="truncate text-xs text-zinc-500"><span x-text="day(row.date)"></span> · <span x-text="row.details"></span></p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="tabular text-sm font-semibold" x-bind:class="row.amount > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-brand-700 dark:text-brand-400'" x-text="(row.amount > 0 ? '+' : '−') + rs(Math.abs(row.amount))"></p>
                                <p class="tabular text-xs text-zinc-500" x-text="'Balance ' + rs(row.balance)"></p>
                            </div>
                            <span class="w-8 shrink-0">
                                <button type="button" x-show="row.type === 'payment' || (row.type === 'refund' && ! row.is_return_refund)" x-on:click="openCancel('payment', row)" class="grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10" x-bind:aria-label="'Cancel ' + row.reference" title="Cancel this payment"><x-icon name="x" /></button>
                            </span>
                        </li>
                    </template>
                    <li class="flex items-center justify-between gap-3 px-6 py-3 text-sm">
                        <span class="font-medium">Old balance <span class="block text-xs font-normal text-zinc-500">From before this system</span></span>
                        <span class="tabular pr-11 font-semibold" x-text="rs(khataParty.opening_balance)"></span>
                    </li>
                </ul>
            </div>
            <div class="flex flex-wrap justify-end gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <x-ui.button variant="ghost" icon="square-pen" class="mr-auto" x-on:click="openParty(khataParty)">Edit party</x-ui.button>
                <x-ui.button variant="secondary" icon="printer" x-bind:disabled="! khata" x-on:click="print('khata', { party: khataParty, rows: khata })">Print khata</x-ui.button>
                <x-ui.button icon="hand-coins" x-on:click="openPay(khataParty)">Pay or receive</x-ui.button>
            </div>
        </div>
    </template>
</x-ui.modal>

{{-- Pay a party, or receive money from it --}}
<x-ui.modal show="payOpen" title="Pay or receive" title-text="payment ? (payment.direction === 'paid' ? 'Pay ' : 'Receive from ') + payment.party.name : ''" width="max-w-md">
    <template x-if="payment">
        <form x-on:submit.prevent="savePayment()" novalidate>
            <div class="space-y-5 p-6">
                <div class="grid grid-cols-2 gap-2">
                    @foreach (['paid' => 'We are paying', 'received' => 'They are paying us'] as $value => $label)
                        <label class="{{ $option }}" x-bind:class="payment.direction === '{{ $value }}' ? {{ $chosen }}"><input type="radio" value="{{ $value }}" x-model="payment.direction" class="sr-only">{{ $label }}</label>
                    @endforeach
                </div>
                <div class="space-y-1.5">
                    <label for="pay-amount" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Amount</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm text-zinc-400">Rs.</span>
                        <input id="pay-amount" data-autofocus type="number" min="1" step="1" inputmode="numeric" x-model="payment.amount" class="field tabular pl-10" x-bind:class="paymentError('amount') && 'border-red-400'">
                    </div>
                    <p x-show="paymentError('amount')" x-text="paymentError('amount')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                </div>
                <fieldset>
                    <legend class="mb-1.5 text-sm font-medium text-zinc-700 dark:text-zinc-300" x-text="payment.direction === 'paid' ? 'Paid from' : 'Received in'"></legend>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach (['Cash' => 'Shop cash', 'Bank' => 'Bank'] as $value => $label)
                            <label class="{{ $option }}" x-bind:class="payment.account === '{{ $value }}' ? {{ $chosen }}"><input type="radio" value="{{ $value }}" x-model="payment.account" class="sr-only">{{ $label }}</label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="pay-date" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Date</label>
                        <input id="pay-date" type="date" x-model="payment.date" max="{{ today()->toDateString() }}" class="field tabular" x-bind:class="paymentError('paid_on') && 'border-red-400'">
                        <p x-show="paymentError('paid_on')" x-text="paymentError('paid_on')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="pay-note" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Note <span class="font-normal text-zinc-400">(optional)</span></label>
                        <input id="pay-note" x-model="payment.note" maxlength="255" class="field" placeholder="e.g. Cheque 004512">
                    </div>
                </div>
                <dl class="space-y-1.5 rounded-xl bg-zinc-50 px-4 py-3 text-sm dark:bg-zinc-800/50">
                    <div class="flex justify-between text-zinc-500"><dt x-text="'Now: ' + balanceLabel(payment.party.balance).toLowerCase()"></dt><dd class="tabular" x-text="rs(Math.abs(payment.party.balance))"></dd></div>
                    <div class="flex justify-between font-medium"><dt x-text="'After this: ' + balanceLabel(balanceAfterPayment).toLowerCase()"></dt><dd class="tabular" x-text="rs(Math.abs(balanceAfterPayment))"></dd></div>
                </dl>
            </div>
            <div class="flex justify-end gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <x-ui.button variant="secondary" x-on:click="payOpen = false">Close</x-ui.button>
                <x-ui.button type="submit" icon="check" x-bind:disabled="saving">Save payment</x-ui.button>
            </div>
        </form>
    </template>
</x-ui.modal>

{{-- Add or edit a party --}}
<x-ui.modal show="partyOpen" title="Party" title-text="party?.id ? 'Edit party' : 'Add party'" width="max-w-md">
    <template x-if="party">
        <form x-on:submit.prevent="saveParty()" novalidate>
            <div class="space-y-4 p-6">
                <div class="space-y-1.5">
                    <label for="party-name" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Name</label>
                    <input id="party-name" x-model="party.name" maxlength="100" class="field" placeholder="e.g. Sialkot Sports Traders" x-bind:class="partyError('name') && 'border-red-400'">
                    <p x-show="partyError('name')" x-text="partyError('name')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="party-phone" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Phone <span class="font-normal text-zinc-400">(optional)</span></label>
                        <input id="party-phone" x-model="party.phone" maxlength="30" class="field tabular" placeholder="0300 1234567">
                    </div>
                    <div class="space-y-1.5">
                        <label for="party-address" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Address <span class="font-normal text-zinc-400">(optional)</span></label>
                        <input id="party-address" x-model="party.address" maxlength="150" class="field" placeholder="City or market">
                    </div>
                </div>
                <fieldset class="space-y-2">
                    <legend class="mb-1.5 text-sm font-medium text-zinc-700 dark:text-zinc-300">Old balance from before this system <span class="font-normal text-zinc-400">(optional)</span></legend>
                    <div class="relative">
                        <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm text-zinc-400">Rs.</span>
                        <input type="number" min="0" step="1" inputmode="numeric" x-model="party.opening" aria-label="Old balance" class="field tabular pl-10" placeholder="0" x-bind:class="partyError('opening_balance') && 'border-red-400'">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach (['us' => 'We owe them', 'them' => 'They owe us'] as $value => $label)
                            <label class="{{ $option }}" x-bind:class="party.owes === '{{ $value }}' ? {{ $chosen }}"><input type="radio" value="{{ $value }}" x-model="party.owes" class="sr-only">{{ $label }}</label>
                        @endforeach
                    </div>
                    <p x-show="partyError('opening_balance')" x-text="partyError('opening_balance')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                </fieldset>
            </div>
            <div class="flex justify-end gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <x-ui.button variant="secondary" x-on:click="partyOpen = false">Close</x-ui.button>
                <x-ui.button type="submit" icon="check" x-bind:disabled="saving">Save party</x-ui.button>
            </div>
        </form>
    </template>
</x-ui.modal>
