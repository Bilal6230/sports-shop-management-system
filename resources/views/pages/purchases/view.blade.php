{{-- Purchase invoice --}}
<x-ui.modal show="viewing" title="Purchase" title-text="viewing ? 'Purchase ' + viewing.reference : ''" width="max-w-2xl">
    <template x-if="viewing">
        <div>
            <div class="scrollbar-thin max-h-[70dvh] overflow-y-auto p-6">
                <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm sm:grid-cols-4">
                    <div><dt class="text-xs text-zinc-500">Supplier</dt><dd class="mt-0.5 font-medium" x-text="viewing.supplier"></dd></div>
                    <div><dt class="text-xs text-zinc-500">Supplier bill</dt><dd class="tabular mt-0.5 font-medium" x-text="viewing.supplier_invoice ?? '—'"></dd></div>
                    <div><dt class="text-xs text-zinc-500">Date</dt><dd class="mt-0.5 font-medium" x-text="longDate(viewing.created_at)"></dd></div>
                    <div><dt class="text-xs text-zinc-500">Paid from</dt><dd class="mt-0.5 font-medium" x-text="viewing.paid_from + ' · ' + viewing.user"></dd></div>
                </dl>
                <table class="mt-6 w-full text-sm">
                    <thead class="border-b border-zinc-200 text-left text-xs text-zinc-500 dark:border-zinc-700">
                        <tr><th class="pb-2 font-medium">Product</th><th class="pb-2 text-right font-medium">Qty</th><th class="pb-2 text-right font-medium">Unit cost</th><th class="pb-2 text-right font-medium">Total</th></tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        <template x-for="i in viewing.items" :key="i.product_id">
                            <tr>
                                <td class="py-2.5"><p class="font-medium" x-text="i.name"></p><p class="tabular text-xs text-zinc-500" x-text="i.code"></p></td>
                                <td class="tabular py-2.5 text-right" x-text="i.qty"></td>
                                <td class="tabular py-2.5 text-right" x-text="rs(i.cost)"></td>
                                <td class="tabular py-2.5 text-right font-medium" x-text="rs(i.qty * i.cost)"></td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot>
                        <tr class="border-t border-zinc-200 dark:border-zinc-700"><td class="pt-3 font-medium" colspan="3"><span x-text="units(viewing)"></span> units</td><td class="tabular pt-3 text-right text-lg font-semibold" x-text="rs(viewing.total)"></td></tr>
                    </tfoot>
                </table>
                <p x-show="viewing.note" class="mt-4 rounded-lg bg-zinc-50 px-3 py-2 text-sm text-zinc-600 dark:bg-zinc-800/50 dark:text-zinc-400" x-text="viewing.note"></p>
            </div>
            <div class="flex justify-end gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <x-ui.button variant="secondary" x-on:click="viewing = null">Close</x-ui.button>
                <x-ui.button icon="printer" x-on:click="print(viewing)">Print invoice</x-ui.button>
            </div>
        </div>
    </template>
</x-ui.modal>

{{-- Printable purchase invoice (A4) --}}
<div id="print-area" class="hidden print:block" aria-hidden="true">
    <template x-if="printing">
        <div class="w-[180mm] bg-white p-2 font-sans text-[13px] text-black">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-[1.5em] font-bold">{{ config('shop.name') }}</p>
                    <p>{{ config('shop.address') }} · Tel: {{ config('shop.phone') }}</p>
                </div>
                <div class="text-right">
                    <p class="text-[1.3em] font-bold">Purchase invoice</p>
                    <p x-text="printing.reference"></p>
                    <p x-text="longDate(printing.created_at)"></p>
                </div>
            </div>
            <div class="my-3 border-t border-black"></div>
            <p>Supplier: <strong x-text="printing.supplier"></strong> <span x-show="printing.supplier_invoice" x-text="'· Bill ' + printing.supplier_invoice"></span></p>
            <p>Paid from: <span x-text="printing.paid_from"></span></p>
            <table class="mt-3 w-full">
                <thead><tr class="border-b border-black text-left"><th class="py-1">Code</th><th class="py-1">Product</th><th class="py-1 text-right">Qty</th><th class="py-1 text-right">Unit cost</th><th class="py-1 text-right">Total</th></tr></thead>
                <tbody>
                    <template x-for="i in printing.items" :key="i.product_id">
                        <tr class="border-b border-gray-300"><td class="py-1" x-text="i.code"></td><td class="py-1" x-text="i.name"></td><td class="py-1 text-right" x-text="i.qty"></td><td class="py-1 text-right" x-text="rs(i.cost)"></td><td class="py-1 text-right" x-text="rs(i.qty * i.cost)"></td></tr>
                    </template>
                </tbody>
            </table>
            <p class="mt-3 text-right text-[1.25em] font-bold">Total <span x-text="rs(printing.total)"></span></p>
            <div class="mt-16 flex justify-between"><p class="w-48 border-t border-black pt-1 text-center">Received by</p><p class="w-48 border-t border-black pt-1 text-center">Supplier</p></div>
        </div>
    </template>
</div>
