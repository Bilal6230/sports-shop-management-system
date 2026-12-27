{{-- Purchase details --}}
<x-ui.modal show="viewOpen" title="Purchase" title-text="viewing ? 'Purchase ' + viewing.reference : ''" width="max-w-3xl">
    <template x-if="viewing">
        <div>
            <div class="scrollbar-thin max-h-[70dvh] space-y-6 overflow-y-auto p-6">
                <p x-show="viewing.cancelled" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800 dark:bg-red-500/10 dark:text-red-300">Cancelled: <span x-text="viewing.cancel_reason"></span></p>
                <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm sm:grid-cols-4">
                    <div><dt class="text-xs text-zinc-500">Party</dt><dd class="mt-0.5 font-medium" x-text="viewing.supplier"></dd></div>
                    <div><dt class="text-xs text-zinc-500">Party bill</dt><dd class="tabular mt-0.5 font-medium" x-text="viewing.supplier_invoice ?? '–'"></dd></div>
                    <div><dt class="text-xs text-zinc-500">Received</dt><dd class="mt-0.5 font-medium" x-text="day(viewing.date)"></dd></div>
                    <div><dt class="text-xs text-zinc-500">Recorded by</dt><dd class="mt-0.5 font-medium" x-text="viewing.user"></dd></div>
                </dl>
                <div class="scrollbar-thin overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="border-b border-zinc-200 text-left text-xs text-zinc-500 dark:border-zinc-700">
                            <tr>
                                <th class="pr-3 pb-2 font-medium">Product</th><th class="px-2 pb-2 text-right font-medium">Qty</th><th class="px-2 pb-2 text-right font-medium">Unit cost</th>
                                <th x-show="viewing.bilti" class="px-2 pb-2 text-right font-medium">With bilti</th><th class="pb-2 pl-2 text-right font-medium">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            <template x-for="i in viewing.items" :key="i.id">
                                <tr>
                                    <td class="py-2.5 pr-3"><p class="font-medium" x-text="i.name"></p><p class="tabular text-xs text-zinc-500"><span x-text="i.code"></span><span x-show="i.returned" class="text-amber-700 dark:text-amber-400" x-text="' · ' + i.returned + ' returned'"></span></p></td>
                                    <td class="tabular px-2 py-2.5 text-right" x-text="i.quantity"></td>
                                    <td class="tabular px-2 py-2.5 text-right whitespace-nowrap" x-text="cost(i.unit_cost)"></td>
                                    <td x-show="viewing.bilti" class="tabular px-2 py-2.5 text-right whitespace-nowrap" x-text="cost(i.landed_cost)"></td>
                                    <td class="tabular py-2.5 pl-2 text-right font-medium whitespace-nowrap" x-text="rs(i.quantity * i.unit_cost)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <div class="grid gap-6 sm:grid-cols-2">
                    <div class="space-y-3 text-sm">
                        <template x-for="r in viewing.returns" :key="r.id">
                            <div class="rounded-lg border border-amber-200 bg-amber-50/60 px-3 py-2 dark:border-amber-500/20 dark:bg-amber-500/5">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="font-medium"><span x-text="r.reference"></span> · <span class="tabular" x-text="rs(r.total)"></span> returned</p>
                                    <button type="button" x-on:click="openCancel('return', r)" class="text-xs font-medium text-zinc-500 hover:text-red-600">Cancel return</button>
                                </div>
                                <p class="mt-0.5 text-xs text-zinc-600 dark:text-zinc-400"><span x-text="day(r.date)"></span> · <span x-text="r.refund_to ? 'money back in ' + r.refund_to : 'off the khata'"></span></p>
                                <template x-for="line in r.items" :key="line"><p class="text-xs text-zinc-600 dark:text-zinc-400" x-text="line"></p></template>
                                <p x-show="r.note" class="mt-1 text-xs text-zinc-600 dark:text-zinc-400" x-text="r.note"></p>
                            </div>
                        </template>
                        <p x-show="viewing.note" class="rounded-lg bg-zinc-50 px-3 py-2 text-zinc-600 dark:bg-zinc-800/50 dark:text-zinc-400" x-text="viewing.note"></p>
                    </div>
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between"><dt>Goods (<span x-text="units(viewing)"></span> units)</dt><dd class="tabular" x-text="rs(viewing.goods_total)"></dd></div>
                        <div class="flex justify-between gap-4">
                            <dt>Bilti kharcha <span x-show="viewing.bilti" class="block text-xs text-zinc-500"><span x-show="viewing.bilti_number" x-text="'No. ' + viewing.bilti_number + ' · '"></span><span x-text="biltiFrom(viewing)"></span></span></dt>
                            <dd class="tabular" x-text="rs(viewing.bilti)"></dd>
                        </div>
                        <div class="flex items-baseline justify-between border-t border-zinc-200 pt-2 dark:border-zinc-700"><dt class="font-medium">Total cost</dt><dd class="tabular text-lg font-semibold" x-text="rs(viewing.total)"></dd></div>
                        <div class="flex justify-between text-zinc-500"><dt>Party's bill</dt><dd class="tabular" x-text="rs(viewing.bill_total)"></dd></div>
                        <div class="flex justify-between text-zinc-500"><dt x-text="viewing.paid ? 'Paid from ' + viewing.paid_from : 'Paid'"></dt><dd class="tabular" x-text="rs(viewing.paid)"></dd></div>
                        <div class="flex justify-between text-zinc-500"><dt>Went on khata</dt><dd class="tabular" x-text="rs(onKhata(viewing))"></dd></div>
                    </dl>
                </div>
            </div>
            <div class="flex flex-wrap justify-end gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <x-ui.button variant="ghost" class="mr-auto" x-show="! viewing.cancelled" x-on:click="openCancel('purchase', viewing)">Cancel purchase</x-ui.button>
                <x-ui.button variant="secondary" icon="rotate-ccw" x-show="canReturn(viewing)" x-on:click="openReturn(viewing)">Return goods</x-ui.button>
                <x-ui.button icon="printer" x-on:click="print('purchase', viewing)">Print</x-ui.button>
            </div>
        </div>
    </template>
</x-ui.modal>
