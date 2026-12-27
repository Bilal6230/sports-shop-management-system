{{-- Sale detail: slides in from the right --}}
<template x-teleport="body">
    <div x-show="viewing" x-cloak class="fixed inset-0 z-40" role="dialog" aria-modal="true" aria-labelledby="sale-title" x-on:keydown.escape.window="if (! formOpen && ! cancelOpen) viewing = null">
        <div x-show="viewing" x-transition.opacity.duration.150ms x-on:click="viewing = null" class="absolute inset-0 bg-zinc-950/40 backdrop-blur-[2px]"></div>
        <aside x-show="viewing" x-trap.noscroll.noautofocus="viewing && ! formOpen && ! cancelOpen"
            x-transition:enter="transition duration-250 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
            x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
            class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col bg-white shadow-(--shadow-pop) ring-1 ring-zinc-900/5 dark:bg-zinc-900 dark:ring-white/10">
            <template x-if="viewing">
                <div class="flex min-h-0 flex-1 flex-col">
                    <header class="flex items-start gap-3 border-b border-zinc-100 px-5 py-4 dark:border-zinc-800">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <h2 id="sale-title" class="tabular font-mono text-base font-semibold text-zinc-950 dark:text-white" x-text="viewing.invoice"></h2>
                                @foreach ($statuses as $value => [$label, $tone])
                                    <span x-show="viewing.status === '{{ $value }}'"><x-ui.badge :tone="$tone" dot>{{ $label }}</x-ui.badge></span>
                                @endforeach
                            </div>
                            <p class="text-sm text-zinc-500 dark:text-zinc-400"><span x-text="longDate(viewing.created_at)"></span> · <span x-text="viewing.cashier"></span></p>
                        </div>
                        <button type="button" x-on:click="viewing = null" class="-mr-1.5 grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200" aria-label="Close"><x-icon name="x" /></button>
                    </header>

                    <div class="scrollbar-thin min-h-0 flex-1 overflow-y-auto p-5">
                        <div x-show="viewing.cancelled" class="mb-3 rounded-xl bg-zinc-100 p-3 text-sm dark:bg-zinc-800">
                            <p class="font-medium" x-text="viewing.cancelled && 'Cancelled by ' + viewing.cancelled.by + ', ' + when(viewing.cancelled.at)"></p>
                            <p class="text-zinc-600 dark:text-zinc-400" x-text="viewing.cancelled?.reason"></p>
                        </div>

                        {{-- Items --}}
                        <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            <template x-for="i in viewing.items" :key="i.id">
                                <li class="flex items-start justify-between gap-3 py-3">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-zinc-900 dark:text-white" x-bind:class="i.returned === i.qty && 'line-through decoration-zinc-400'" x-text="i.name"></p>
                                        <p class="tabular text-xs text-zinc-500"><span x-text="i.qty"></span> × <span x-text="rs(i.price)"></span><span x-show="i.price < i.list_price" x-text="' (was ' + rs(i.list_price) + ')'"></span><span x-show="viewing.price_list === 'wholesale'"> · wholesale</span></p>
                                        <p x-show="i.exchange" class="mt-1 text-xs text-violet-700 dark:text-violet-300" x-text="'Given in ' + i.exchange"></p>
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
                            <div class="flex justify-between text-zinc-500"><dt>Paid by</dt><dd x-text="viewing.account"></dd></div>
                            <div class="flex justify-between font-medium text-red-600 dark:text-red-400" x-show="viewing.net < viewing.total && ! viewing.cancelled"><dt>Given back</dt><dd class="tabular" x-text="'−' + rs(viewing.total - viewing.net)"></dd></div>
                            <div class="flex justify-between font-medium text-brand-700 dark:text-brand-400" x-show="viewing.net > viewing.total"><dt>Paid later</dt><dd class="tabular" x-text="'+' + rs(viewing.net - viewing.total)"></dd></div>
                        </dl>

                        {{-- Returns and exchanges on this bill --}}
                        <div x-show="viewing.returns.length" class="mt-6">
                            <h3 class="text-xs font-semibold tracking-wide text-zinc-400 uppercase">After the sale</h3>
                            <ul class="mt-3 space-y-2">
                                <template x-for="h in viewing.returns" :key="h.reference">
                                    <li class="rounded-xl border border-zinc-200 p-3 text-sm dark:border-zinc-800">
                                        <div class="flex items-center justify-between">
                                            <p class="font-medium"><span x-text="h.type === 'return' ? 'Return' : 'Exchange'"></span> <span class="tabular font-mono text-xs text-zinc-400" x-text="h.reference"></span></p>
                                            <p class="tabular font-semibold" x-text="h.difference === 0 ? 'Even' : (h.difference > 0 ? '+' : '') + rs(h.difference)"></p>
                                        </div>
                                        <p class="mt-0.5 text-xs text-zinc-500" x-text="when(h.created_at) + ' · ' + h.user + (h.account ? ' · ' + h.account : '') + ' · ' + h.reason + (h.damaged ? ' (damaged)' : '')"></p>
                                        <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-400" x-text="names(h.items) + (h.issued.length ? ' → ' + names(h.issued) : '')"></p>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>

                    <footer class="space-y-2 border-t border-zinc-100 p-4 dark:border-zinc-800">
                        @can('sales.return')
                            <p x-show="viewing.too_old && left(viewing)" class="text-xs text-zinc-500">This bill is more than {{ App\Models\SaleReturn::DAYS }} days old, so only the owner can return or exchange it.</p>
                        @endcan
                        <div class="grid gap-2 {{ auth()->user()->can('sales.return') ? 'grid-cols-3' : '' }}">
                            <x-ui.button variant="secondary" icon="printer" x-on:click="reprint(viewing)">Reprint</x-ui.button>
                            @can('sales.return')
                                <x-ui.button variant="secondary" icon="arrow-left-right" x-bind:disabled="! canTakeBack(viewing)" x-on:click="openForm(viewing, true)">Exchange</x-ui.button>
                                <x-ui.button icon="rotate-ccw" x-bind:disabled="! canTakeBack(viewing)" x-on:click="openForm(viewing, false)">Return</x-ui.button>
                            @endcan
                        </div>
                        <button type="button" x-show="viewing.can_cancel" x-on:click="openCancel()" class="w-full rounded-lg py-2 text-sm font-medium text-red-600 transition hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10">Cancel this sale</button>
                    </footer>
                </div>
            </template>
        </aside>
    </div>
</template>
