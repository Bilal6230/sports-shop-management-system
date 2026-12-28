<x-settings.card title="Sales rules" description="Limits that apply at the POS.">
    <x-settings.row label="Cashier discount limit" for="set-discount" hint="The most that staff who can’t bargain down to cost may take off a sale." error="max_discount">
        <div class="flex items-center gap-4">
            <input type="range" min="0" max="50" step="1" x-model.number="s.sales.max_discount" class="h-2 flex-1 cursor-pointer accent-brand-600 sm:max-w-xs" aria-label="Discount limit slider">
            <div class="relative w-24">
                <input id="set-discount" x-model.number="s.sales.max_discount" type="number" min="0" max="100" class="field tabular pr-8 text-right" x-bind:class="errors.max_discount && 'border-red-400'">
                <span class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-sm text-zinc-400">%</span>
            </div>
        </div>
        <p class="mt-2 text-xs text-zinc-500">On a <span class="tabular">Rs. 5,000</span> sale, they can give up to <span class="tabular font-medium text-zinc-700 dark:text-zinc-300" x-text="rs(5000 * (Number(s.sales.max_discount) || 0) / 100)"></span> off.</p>
        @if ($limitedRoles)
            <p class="mt-2 text-xs text-zinc-500">Applies to: <span class="font-medium text-zinc-700 dark:text-zinc-300">{{ implode(', ', $limitedRoles) }}</span></p>
        @else
            <p class="mt-2 flex items-start gap-1.5 text-xs text-amber-700 dark:text-amber-400"><x-icon name="triangle-alert" class="mt-px size-3.5 shrink-0" /> Not in use now, because everyone who sells can bargain down to cost. To use it, turn off “Bargain down to cost price” for a role in Staff Management.</p>
        @endif
    </x-settings.row>
    <x-settings.row label="Wholesale prices" hint="Let staff with permission switch a cart line to the wholesale price.">
        <x-ui.switch model="s.sales.allow_wholesale" label="Allow wholesale prices" />
    </x-settings.row>
    <x-settings.row label="Return window" for="set-return" hint="After this many days only the owner can take goods back. If your receipt message mentions the days, change it there too." error="return_days">
        <div class="relative w-32">
            <input id="set-return" x-model.number="s.sales.return_days" type="number" min="0" class="field tabular pr-12" x-bind:class="errors.return_days && 'border-red-400'">
            <span class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-sm text-zinc-400">days</span>
        </div>
    </x-settings.row>
    <x-settings.row label="Sell when out of stock" hint="When off, the POS stops a sale if the system shows no stock left.">
        <x-ui.switch model="s.sales.allow_negative_stock" label="Allow selling when out of stock" />
        <p x-show="s.sales.allow_negative_stock" x-cloak class="mt-2 flex items-start gap-1.5 text-xs text-amber-700 dark:text-amber-400"><x-icon name="triangle-alert" class="mt-px size-3.5 shrink-0" /> Stock can go below zero. Count your stock often so numbers stay right.</p>
    </x-settings.row>
    <x-settings.row label="Default low-stock level" for="set-low" hint="Used for new products. Each product can have its own." error="low_stock_default">
        <div class="relative w-32">
            <input id="set-low" x-model.number="s.sales.low_stock_default" type="number" min="0" class="field tabular pr-12" x-bind:class="errors.low_stock_default && 'border-red-400'">
            <span class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-sm text-zinc-400">units</span>
        </div>
    </x-settings.row>
</x-settings.card>
