{{-- Returns and exchanges tabs --}}
<div class="card overflow-hidden">
    <div class="flex items-center gap-3 border-b border-zinc-100 p-4 dark:border-zinc-800">
        <div class="relative flex-1 sm:max-w-xs">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
            <input type="search" x-model.debounce.150ms="rSearch" placeholder="Reference, invoice or product" class="field pl-9" aria-label="Search">
        </div>
        <p class="ml-auto hidden text-sm text-zinc-500 sm:block">Start a return or exchange from the sale in the Sales tab.</p>
    </div>

    {{-- Returns --}}
    <div x-show="tab === 'returns'" class="scrollbar-thin overflow-x-auto">
        <table class="w-full min-w-[820px] text-sm whitespace-nowrap">
            <thead class="bg-zinc-50/95 text-left text-xs text-zinc-500 dark:bg-zinc-900/95 dark:text-zinc-400">
                <tr class="border-b border-zinc-100 dark:border-zinc-800">
                    <th class="py-3 pr-3 pl-4 font-medium">Return</th><th class="px-3 py-3 font-medium">Original invoice</th><th class="px-3 py-3 font-medium">Items</th><th class="px-3 py-3 font-medium">Reason</th><th class="px-3 py-3 text-right font-medium">Refund</th><th class="py-3 pr-4 pl-3 font-medium">By</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                <template x-for="r in filteredReturns" :key="r.id">
                    <tr class="transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                        <td class="py-3 pr-3 pl-4"><p class="tabular font-mono text-xs font-semibold" x-text="r.reference"></p><p class="text-xs text-zinc-500" x-text="when(r.created_at)"></p></td>
                        <td class="px-3 py-3"><button type="button" x-on:click="openInvoice(r.invoice)" class="tabular font-mono text-xs font-medium text-brand-700 hover:underline dark:text-brand-400" x-text="r.invoice"></button></td>
                        <td class="max-w-[260px] px-3 py-3"><p class="truncate text-zinc-700 dark:text-zinc-300" x-text="r.items.map(i => i.name + (i.qty > 1 ? ' × ' + i.qty : '')).join(', ')"></p></td>
                        <td class="px-3 py-3 text-zinc-600 dark:text-zinc-400" x-text="r.reason"></td>
                        <td class="tabular px-3 py-3 text-right"><p class="font-semibold text-red-600 dark:text-red-400" x-text="'−' + rs(r.refund)"></p><p class="text-xs text-zinc-500" x-text="r.method"></p></td>
                        <td class="py-3 pr-4 pl-3 text-zinc-600 dark:text-zinc-400" x-text="r.user"></td>
                    </tr>
                </template>
            </tbody>
        </table>
        <div x-show="! filteredReturns.length"><x-ui.empty-state icon="rotate-ccw" title="No returns" description="Returns you record against a sale appear here." /></div>
    </div>

    {{-- Exchanges --}}
    <div x-show="tab === 'exchanges'" class="scrollbar-thin overflow-x-auto">
        <table class="w-full min-w-[900px] text-sm whitespace-nowrap">
            <thead class="bg-zinc-50/95 text-left text-xs text-zinc-500 dark:bg-zinc-900/95 dark:text-zinc-400">
                <tr class="border-b border-zinc-100 dark:border-zinc-800">
                    <th class="py-3 pr-3 pl-4 font-medium">Exchange</th><th class="px-3 py-3 font-medium">Original invoice</th><th class="px-3 py-3 font-medium">Returned</th><th class="px-3 py-3 font-medium">Given instead</th><th class="px-3 py-3 text-right font-medium">Difference</th><th class="py-3 pr-4 pl-3 font-medium">By</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                <template x-for="e in filteredExchanges" :key="e.id">
                    <tr class="transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                        <td class="py-3 pr-3 pl-4"><p class="tabular font-mono text-xs font-semibold" x-text="e.reference"></p><p class="text-xs text-zinc-500" x-text="when(e.created_at)"></p></td>
                        <td class="px-3 py-3"><button type="button" x-on:click="openInvoice(e.invoice)" class="tabular font-mono text-xs font-medium text-brand-700 hover:underline dark:text-brand-400" x-text="e.invoice"></button></td>
                        <td class="max-w-[220px] px-3 py-3"><p class="truncate text-zinc-700 dark:text-zinc-300" x-text="e.returned.map(i => i.name).join(', ')"></p><p class="tabular text-xs text-zinc-500" x-text="rs(e.returned_value)"></p></td>
                        <td class="max-w-[220px] px-3 py-3"><p class="truncate text-zinc-700 dark:text-zinc-300" x-text="e.issued.map(i => i.name).join(', ')"></p><p class="tabular text-xs text-zinc-500" x-text="rs(e.issued_value)"></p></td>
                        <td class="tabular px-3 py-3 text-right">
                            <p class="font-semibold" x-bind:class="e.difference > 0 ? 'text-brand-700 dark:text-brand-400' : e.difference < 0 ? 'text-red-600 dark:text-red-400' : 'text-zinc-500'" x-text="e.difference === 0 ? 'Even' : (e.difference > 0 ? '+' : '') + rs(e.difference)"></p>
                            <p class="text-xs text-zinc-500" x-text="e.difference > 0 ? 'Paid by ' + e.method : e.difference < 0 ? 'Refunded by ' + e.method : 'No payment'"></p>
                        </td>
                        <td class="py-3 pr-4 pl-3 text-zinc-600 dark:text-zinc-400" x-text="e.user"></td>
                    </tr>
                </template>
            </tbody>
        </table>
        <div x-show="! filteredExchanges.length"><x-ui.empty-state icon="arrow-left-right" title="No exchanges" description="Exchanges you record against a sale appear here." /></div>
    </div>
</div>
