{{-- A4 print: a purchase invoice, or a party's khata --}}
<div id="print-area" class="hidden print:block" aria-hidden="true">
    <template x-if="printing">
        <div class="w-[180mm] bg-white p-2 font-sans text-[13px] text-black">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-3">
                    <img src="{{ asset(config('shop.logo_receipt')) }}" alt="" width="900" height="806" class="h-auto w-[24mm]">
                    <div>
                        <p class="text-[1.5em] font-bold">{{ config('shop.name') }}</p>
                        <p>{{ config('shop.address') }}</p>
                        <p>Tel: {{ config('shop.phone') }}</p>
                    </div>
                </div>
                <div class="text-right">
                    <p class="text-[1.3em] font-bold" x-text="printing.kind === 'khata' ? 'Party khata' : 'Purchase invoice'"></p>
                    <p x-show="printing.kind === 'purchase'" x-text="printing.record.reference"></p>
                    <p x-text="day(printing.kind === 'khata' ? new Date() : printing.record.date)"></p>
                </div>
            </div>
            <div class="my-3 border-t border-black"></div>

            <template x-if="printing.kind === 'purchase'">
                <div>
                    <p>Party: <strong x-text="printing.record.supplier"></strong> <span x-show="printing.record.supplier_invoice" x-text="'· Bill ' + printing.record.supplier_invoice"></span></p>
                    <p x-show="printing.record.cancelled" class="font-bold">CANCELLED</p>
                    <table class="mt-3 w-full">
                        <thead><tr class="border-b border-black text-left"><th class="py-1">Code</th><th class="py-1">Product</th><th class="py-1 text-right">Qty</th><th class="py-1 text-right">Unit cost</th><th class="py-1 text-right">Total</th></tr></thead>
                        <tbody>
                            <template x-for="i in printing.record.items" :key="i.id">
                                <tr class="border-b border-gray-300"><td class="py-1" x-text="i.code"></td><td class="py-1" x-text="i.name"></td><td class="py-1 text-right" x-text="i.quantity"></td><td class="py-1 text-right" x-text="cost(i.unit_cost)"></td><td class="py-1 text-right" x-text="rs(i.quantity * i.unit_cost)"></td></tr>
                            </template>
                        </tbody>
                    </table>
                    <div class="mt-3 ml-auto w-72">
                        <p class="flex justify-between"><span>Goods</span><span x-text="rs(printing.record.goods_total)"></span></p>
                        <p x-show="printing.record.bilti" class="flex justify-between"><span>Bilti kharcha <span x-text="printing.record.bilti_number ? '(' + printing.record.bilti_number + ')' : ''"></span></span><span x-text="rs(printing.record.bilti)"></span></p>
                        <p class="flex justify-between border-t border-black pt-1 text-[1.25em] font-bold"><span>Total cost</span><span x-text="rs(printing.record.total)"></span></p>
                        <p class="mt-2 flex justify-between"><span>Party's bill</span><span x-text="rs(printing.record.bill_total)"></span></p>
                        <p class="flex justify-between"><span x-text="printing.record.paid ? 'Paid from ' + printing.record.paid_from : 'Paid'"></span><span x-text="rs(printing.record.paid)"></span></p>
                        <p class="flex justify-between"><span>On khata</span><span x-text="rs(onKhata(printing.record))"></span></p>
                    </div>
                    <div class="mt-16 flex justify-between"><p class="w-48 border-t border-black pt-1 text-center">Received by</p><p class="w-48 border-t border-black pt-1 text-center">Party</p></div>
                </div>
            </template>

            <template x-if="printing.kind === 'khata'">
                <div>
                    <p>Party: <strong x-text="printing.record.party.name"></strong> <span x-text="printing.record.party.phone ?? ''"></span></p>
                    <table class="mt-3 w-full">
                        <thead><tr class="border-b border-black text-left"><th class="py-1">Date</th><th class="py-1">Entry</th><th class="py-1 text-right">Bill</th><th class="py-1 text-right">Paid or returned</th><th class="py-1 text-right">Balance</th></tr></thead>
                        <tbody>
                            <tr class="border-b border-gray-300"><td class="py-1"></td><td class="py-1">Old balance</td><td></td><td></td><td class="py-1 text-right" x-text="rs(printing.record.party.opening_balance)"></td></tr>
                            <template x-for="row in printing.record.rows" :key="row.type + row.id">
                                <tr class="border-b border-gray-300">
                                    <td class="py-1 pr-2 whitespace-nowrap" x-text="day(row.date)"></td>
                                    <td class="py-1"><span x-text="row.reference"></span> · <span x-text="row.details"></span></td>
                                    <td class="py-1 text-right whitespace-nowrap" x-text="row.amount > 0 ? rs(row.amount) : ''"></td>
                                    <td class="py-1 text-right whitespace-nowrap" x-text="row.amount < 0 ? rs(-row.amount) : ''"></td>
                                    <td class="py-1 text-right whitespace-nowrap" x-text="rs(row.balance)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                    <p class="mt-3 text-right text-[1.25em] font-bold"><span x-text="balanceLabel(printing.record.party.balance)"></span> <span x-text="rs(Math.abs(printing.record.party.balance))"></span></p>
                </div>
            </template>
        </div>
    </template>
</div>
