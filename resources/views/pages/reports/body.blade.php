{{-- The report itself. This block is also what prints. --}}
<div id="print-area" class="space-y-4 print:space-y-3 print:text-black">
    <div class="hidden print:block">
        <p class="text-lg font-bold">{{ setting('shop.name') }}</p>
        <p class="text-sm"><span x-text="titles[report]"></span> report · <span x-text="rangeLabel"></span> · printed <span x-text="new Date().toLocaleString('en-PK')"></span></p>
    </div>

    <div>
        <h2 class="text-lg font-semibold text-zinc-950 dark:text-white print:text-black" x-text="titles[report]"></h2>
        <p class="text-sm text-zinc-500 dark:text-zinc-400" x-text="descriptions[report]"></p>
    </div>

    {{-- Summary --}}
    <div x-show="! error" class="grid grid-cols-2 gap-4" x-bind:class="kpis.length === 5 ? 'lg:grid-cols-3 2xl:grid-cols-5' : 'xl:grid-cols-4'">
        <template x-for="(k, i) in kpis" :key="i">
            <div class="card p-4 print:border-gray-300 print:shadow-none">
                <p class="text-sm text-zinc-500 dark:text-zinc-400" x-text="k.label"></p>
                <p class="tabular mt-1 truncate text-xl font-semibold" x-bind:class="{ 'text-red-600 dark:text-red-400': k.tone === 'bad', 'text-brand-700 dark:text-brand-400': k.tone === 'good' }" x-bind:title="k.value" x-text="loading ? '' : k.value"></p>
                <div x-show="loading" class="skeleton mt-2 h-6 w-24"></div>
                <p class="mt-1 text-xs text-zinc-500" x-text="k.hint"></p>
            </div>
        </template>
    </div>

    {{-- Chart, with an optional breakdown beside it --}}
    <div x-show="res?.chart || res?.side" class="grid grid-cols-[minmax(0,1fr)] gap-4" x-bind:class="res?.chart && res?.side && 'xl:grid-cols-[minmax(0,1fr)_300px]'">
        <div x-show="res?.chart" class="card p-5 print:break-inside-avoid print:border-gray-300 print:shadow-none">
            <div class="flex items-center justify-between gap-4">
                <p class="text-sm font-semibold text-zinc-900 dark:text-white" x-text="res?.chart?.type === 'combo' ? 'Net sales and profit' : res?.chart?.series[0].label"></p>
                <div x-show="res?.chart?.type === 'combo'" class="flex items-center gap-4 text-xs text-zinc-500">
                    <span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-brand-600/60 dark:bg-brand-400/60"></span>Net sales</span>
                    <span class="flex items-center gap-1.5"><span class="h-0.5 w-3 rounded bg-indigo-500 dark:bg-indigo-400"></span>Profit</span>
                </div>
            </div>
            <div class="relative mt-4" x-bind:style="`height: ${res?.chart?.type === 'hbar' ? Math.max(180, res.chart.labels.length * 34) : 280}px`">
                <div x-show="loading" class="skeleton absolute inset-0"></div>
                <canvas x-ref="chart" role="img" x-bind:aria-label="(res?.chart?.series[0].label ?? '') + ' chart. The same figures are in the table below.'"></canvas>
            </div>
        </div>
        <div x-show="res?.side" class="card h-fit p-5 print:border-gray-300 print:shadow-none" x-bind:class="! res?.chart && 'max-w-xl'">
            <p class="text-sm font-semibold text-zinc-900 dark:text-white" x-text="res?.side?.title"></p>
            <ul class="mt-4 space-y-3.5">
                <template x-for="s in (res?.side?.rows ?? [])" :key="s.label">
                    <li>
                        <div class="flex items-baseline justify-between gap-3 text-sm">
                            <span class="truncate text-zinc-700 dark:text-zinc-300" x-text="s.label"></span>
                            <span class="tabular shrink-0 font-semibold text-zinc-900 dark:text-white" x-text="s.value"></span>
                        </div>
                        <div class="mt-1.5 flex items-center gap-2">
                            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800"><div class="h-full rounded-full bg-brand-500" x-bind:style="`width: ${Math.max(1, s.share)}%`"></div></div>
                            <span class="tabular w-24 text-right text-xs text-zinc-500" x-text="s.hint"></span>
                        </div>
                    </li>
                </template>
            </ul>
        </div>
    </div>

    {{-- Table --}}
    <div class="card overflow-hidden print:border-gray-300 print:shadow-none">
        <div class="scrollbar-thin overflow-x-auto print:overflow-visible">
            <table class="w-full text-sm whitespace-nowrap print:min-w-0! print:text-xs" x-bind:class="res?.statement ? 'min-w-[460px]' : 'min-w-[760px]'">
                <thead class="bg-zinc-50/95 text-left text-xs text-zinc-500 dark:bg-zinc-900/95 dark:text-zinc-400 print:bg-white">
                    <tr class="border-b border-zinc-100 dark:border-zinc-800">
                        <template x-for="(col, i) in (res?.columns ?? [])" :key="col.key">
                            <th class="px-3 py-3 font-medium first:pl-5 last:pr-5 print:px-1.5" x-bind:class="col.align === 'right' && 'text-right'" x-text="col.label"></th>
                        </template>
                    </tr>
                </thead>
                <tbody x-show="loading" class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @for ($i = 0; $i < 6; $i++)
                        <tr><td class="px-5 py-4" colspan="9"><div class="flex gap-6"><div class="skeleton h-3.5 w-1/4"></div><div class="skeleton h-3.5 w-16"></div><div class="skeleton ml-auto h-3.5 w-20"></div><div class="skeleton h-3.5 w-20"></div></div></td></tr>
                    @endfor
                </tbody>
                <tbody x-show="! loading" x-cloak class="divide-y divide-zinc-100 dark:divide-zinc-800 print:divide-gray-200">
                    <template x-for="row in tableRows" :key="row._key">
                        <tr x-bind:class="{
                            'bg-zinc-50/60 dark:bg-zinc-800/20': row.style === 'heading',
                            'font-semibold': row.style === 'subtotal' || row.style === 'total',
                            'border-t-2 border-zinc-900! text-base dark:border-white!': row.style === 'total',
                        }">
                            <template x-for="col in res.columns" :key="col.key">
                                <td class="px-3 py-2.5 first:pl-5 last:pr-5 print:px-1.5 print:py-1.5" x-bind:class="{
                                    'text-right tabular': col.align === 'right',
                                    'font-semibold text-zinc-900 dark:text-white': col.strong,
                                    'text-zinc-700 dark:text-zinc-300': ! col.strong && row.style !== 'heading',
                                    'text-xs font-semibold tracking-wide text-zinc-400 uppercase': row.style === 'heading',
                                    'pl-10!': col.key === 'label' && row.indent,
                                    'print:whitespace-normal': ! col.align,
                                    'tabular font-mono text-xs': col.mono,
                                    'text-red-600! dark:text-red-400!': row.style === 'total' && col.format === 'rs' && row[col.key] < 0,
                                    'text-brand-700! dark:text-brand-400!': row.style === 'total' && col.format === 'rs' && row[col.key] > 0,
                                }">
                                    <span x-show="col.format === 'status'" class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset" x-bind:class="{
                                            'bg-brand-50 text-brand-700 ring-brand-600/20 dark:bg-brand-500/10 dark:text-brand-300': row.status === 'Available',
                                            'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300': row.status === 'Low stock',
                                            'bg-red-50 text-red-700 ring-red-600/15 dark:bg-red-500/10 dark:text-red-300': row.status === 'Out of stock',
                                        }" x-text="row.status"></span>
                                    <span x-show="col.format !== 'status'" x-text="format(col, row)"></span>
                                    <span x-show="col.format !== 'status' && col.sub && row[col.sub]" class="tabular block text-xs font-normal text-zinc-500" x-text="row[col.sub]"></span>
                                </td>
                            </template>
                        </tr>
                    </template>
                </tbody>
                <tfoot x-show="! loading && res?.total" class="border-t-2 border-zinc-200 bg-zinc-50/60 font-semibold dark:border-zinc-700 dark:bg-zinc-800/20">
                    <tr>
                        <template x-for="col in (res?.columns ?? [])" :key="col.key">
                            <td class="px-3 py-3 text-zinc-900 first:pl-5 last:pr-5 print:px-1.5 dark:text-white" x-bind:class="col.align === 'right' && 'text-right tabular'" x-text="res.total ? format(col, res.total) : ''"></td>
                        </template>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div x-show="! loading && error" x-cloak>
            <x-ui.empty-state icon="triangle-alert" title="The report didn’t load">
                <p class="text-sm text-zinc-500 dark:text-zinc-400" x-text="error"></p>
                <x-ui.button variant="secondary" size="sm" x-on:click="load()">Try again</x-ui.button>
            </x-ui.empty-state>
        </div>
        <div x-show="! loading && res && ! res.rows.length" x-cloak>
            <x-ui.empty-state icon="chart-column" title="Nothing in this period" description="There are no records for these dates. Try a longer period." />
        </div>
    </div>

    <p x-show="res?.note" class="flex items-start gap-2 text-xs text-zinc-500 dark:text-zinc-400"><x-icon name="info" class="mt-px size-3.5 shrink-0" /><span x-text="res?.note"></span></p>
</div>
