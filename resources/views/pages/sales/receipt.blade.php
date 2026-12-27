{{-- Reprint: the original receipt, marked as a copy. --}}
<div id="print-area" class="hidden print:block" aria-hidden="true">
    <template x-if="printing">
        <div class="w-[72mm] bg-white p-2 font-sans text-[11px] text-black">
            <div class="text-center">
                <img src="{{ asset(config('shop.logo_receipt')) }}" alt="" width="900" height="806" class="mx-auto mb-1 h-auto w-[28mm]">
                <p class="text-[1.4em] font-bold">{{ config('shop.name') }}</p>
                <p>{{ config('shop.address') }}</p>
                <p>Tel: {{ config('shop.phone') }}</p>
                <p class="mt-1 font-semibold" x-text="printing.cancelled ? 'CANCELLED' : 'DUPLICATE COPY'"></p>
            </div>
            <div class="my-2 border-t border-dashed border-black"></div>
            <div class="flex justify-between"><span>Invoice</span><span x-text="printing.invoice"></span></div>
            <div class="flex justify-between"><span>Date</span><span x-text="longDate(printing.created_at)"></span></div>
            <div class="flex justify-between"><span>Cashier</span><span x-text="printing.cashier"></span></div>
            <div class="my-2 border-t border-dashed border-black"></div>
            <table class="w-full">
                <thead><tr class="text-left"><th class="font-semibold">Item</th><th class="text-right font-semibold">Qty</th><th class="text-right font-semibold">Amount</th></tr></thead>
                <tbody>
                    <template x-for="i in bill(printing)" :key="i.id">
                        <tr class="align-top"><td class="py-0.5 pr-1"><span x-text="i.name"></span><br><span class="text-[0.9em]" x-text="rs(i.price)"></span><span x-show="i.price < i.list_price" class="text-[0.9em]" x-text="' (was ' + rs(i.list_price) + ')'"></span></td><td class="text-right" x-text="i.qty"></td><td class="text-right" x-text="rs(i.qty * i.price)"></td></tr>
                    </template>
                </tbody>
            </table>
            <div class="my-2 border-t border-dashed border-black"></div>
            <div class="flex justify-between"><span>Subtotal</span><span x-text="rs(printing.subtotal)"></span></div>
            <div class="flex justify-between" x-show="printing.discount"><span>Discount</span><span x-text="'− ' + rs(printing.discount)"></span></div>
            <div class="flex justify-between text-[1.25em] font-bold"><span>Total</span><span x-text="rs(printing.total)"></span></div>
            <div class="flex justify-between"><span x-text="printing.account"></span><span x-text="rs(printing.received)"></span></div>
            <div class="flex justify-between" x-show="printing.account === 'Cash'"><span>Change</span><span x-text="rs(printing.change)"></span></div>
            <template x-for="r in [...printing.returns].reverse()" :key="r.id">
                <div class="mt-2 border-t border-dashed border-black pt-2">
                    <div class="flex justify-between font-semibold"><span x-text="(r.type === 'return' ? 'Returned ' : 'Exchanged ') + r.reference"></span><span x-text="rs(r.difference)"></span></div>
                    <p x-text="longDate(r.created_at)"></p>
                    <p x-text="'Back: ' + names(r.items)"></p>
                    <p x-show="r.issued.length" x-text="'Given: ' + names(r.issued)"></p>
                </div>
            </template>
            <div class="my-2 border-t border-dashed border-black"></div>
            <p class="text-center">{{ config('shop.invoice_footer') }}</p>
        </div>
    </template>
</div>
