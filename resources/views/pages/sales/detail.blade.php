{{-- Sale detail: slides in from the right --}}
<template x-teleport="body">
    <div x-show="viewingId" x-cloak class="fixed inset-0 z-40" role="dialog" aria-modal="true" aria-labelledby="sale-title" x-on:keydown.escape.window="if (! returnOpen && ! exchangeOpen) viewingId = null">
        <div x-show="viewingId" x-transition.opacity.duration.150ms x-on:click="viewingId = null" class="absolute inset-0 bg-zinc-950/40 backdrop-blur-[2px]"></div>
        <aside x-show="viewingId" x-trap.noscroll.noautofocus="viewingId && ! returnOpen && ! exchangeOpen"
            x-transition:enter="transition duration-250 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
            x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
            class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-white shadow-(--shadow-pop) ring-1 ring-zinc-900/5 dark:bg-zinc-900 dark:ring-white/10">
            <template x-if="viewing">
                <div class="flex min-h-0 flex-1 flex-col">
                    <header class="flex items-start gap-3 border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <h2 id="sale-title" class="tabular font-mono text-base font-semibold text-zinc-950 dark:text-white" x-text="viewing.invoice"></h2>
                                @foreach ($statusBadges as $value => [$tone, $label])
                                    <span x-show="viewing.status === '{{ $value }}'"><x-ui.badge :tone="$tone" dot>{{ $label }}</x-ui.badge></span>
                                @endforeach
                            </div>
                            <p class="text-sm text-zinc-500 dark:text-zinc-400"><span x-text="longDate(viewing.created_at)"></span> · <span x-text="viewing.cashier"></span></p>
                        </div>
                        <button type="button" x-on:click="viewingId = null" class="-mr-1.5 grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200" aria-label="Close"><x-icon name="x" /></button>
                    </header>

                    <div class="scrollbar-thin min-h-0 flex-1 overflow-y-auto p-5">
                        {{-- Items --}}
                        <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            <template x-for="i in viewing.items" :key="i.product_id">
                                <li class="flex items-start justify-between gap-3 py-3">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-zinc-900 dark:text-white" x-bind:class="i.returned === i.qty && 'line-through decoration-zinc-400'" x-text="i.name"></p>
                                        <p class="tabular text-xs text-zinc-500"><span x-text="i.qty"></span> × <span x-text="rs(i.price)"></span><span x-show="i.price_type === 'wholesale'"> · wholesale</span></p>
                                        <p x-show="i.returned" class="mt-1 inline-flex items-center gap-1 rounded-md bg-red-50 px-1.5 py-0.5 text-[11px] font-medium text-red-700 dark:bg-red-500/10 dark:text-red-300"><x-icon name="rotate-ccw" class="size-3" /> <span x-text="i.returned + ' returned'"></span></p>
                                    </div>
                                    <p class="tabular shrink-0 text-sm font-semibold" x-text="rs(i.qty * i.price)"></p>
                                </li>
                            </template>
                        </ul>

                        {{-- Totals --}}
                        <dl class="mt-2 space-y-1.5 border-t border-zinc-200 pt-3 text-sm dark:border-zinc-700">
                            <div class="flex justify-between text-zinc-500"><dt>Subtotal</dt><dd class="tabular" x-text="rs(viewing.subtotal)"></dd></div>
                            <div class="flex justify-between text-zinc-500" x-show="viewing.discount"><dt>Discount</dt><dd class="tabular" x-text="'−' + rs(viewing.discount)"></dd></div>
                            <div class="flex items-baseline justify-between"><dt class="font-medium">Total</dt><dd class="tabular text-xl font-semibold" x-text="rs(viewing.total)"></dd></div>
                            <div class="flex justify-between text-zinc-500"><dt>Paid by</dt><dd x-text="viewing.payment"></dd></div>
                            <div class="flex justify-between font-medium text-red-600 dark:text-red-400" x-show="net(viewing) !== viewing.total"><dt>Refunded</dt><dd class="tabular" x-text="'−' + rs(viewing.total - net(viewing))"></dd></div>
                        </dl>

                        {{-- Returns and exchanges on this bill --}}
                        <div x-show="historyOf(viewing).length" class="mt-6">
                            <h3 class="text-xs font-semibold tracking-wide text-zinc-400 uppercase">After the sale</h3>
                            <ul class="mt-3 space-y-2">
                                <template x-for="h in historyOf(viewing)" :key="h.reference">
                                    <li class="rounded-xl border border-zinc-200 p-3 text-sm dark:border-zinc-800">
                                        <div class="flex items-center justify-between">
                                            <p class="font-medium"><span x-text="h.kind === 'return' ? 'Return' : 'Exchange'"></span> <span class="tabular font-mono text-xs text-zinc-400" x-text="h.reference"></span></p>
                                            <p class="tabular font-semibold" x-text="h.kind === 'return' ? '−' + rs(h.refund) : (h.difference === 0 ? 'Even' : (h.difference > 0 ? '+' : '') + rs(h.difference))"></p>
                                        </div>
                                        <p class="mt-0.5 text-xs text-zinc-500" x-text="when(h.created_at) + ' · ' + h.user + (h.reason ? ' · ' + h.reason : '')"></p>
                                        <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-400" x-text="h.kind === 'return' ? h.items.map(i => i.name + ' × ' + i.qty).join(', ') : h.returned.map(i => i.name).join(', ') + ' → ' + h.issued.map(i => i.name).join(', ')"></p>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>

                    <footer class="grid gap-2 {{ auth()->user()->can('sales.return') ? 'grid-cols-3' : '' }} border-t border-zinc-100 p-4 dark:border-zinc-800">
                        <x-ui.button variant="secondary" icon="printer" x-on:click="reprint(viewing)">Reprint</x-ui.button>
                        @can('sales.return')
                        <x-ui.button variant="secondary" icon="arrow-left-right" x-bind:disabled="! returnable(viewing)" x-on:click="openExchange(viewing)">Exchange</x-ui.button>
                        <x-ui.button icon="rotate-ccw" x-bind:disabled="! returnable(viewing)" x-on:click="openReturn(viewing)">Return</x-ui.button>
                        @endcan
                    </footer>
                </div>
            </template>
        </aside>
    </div>
</template>
