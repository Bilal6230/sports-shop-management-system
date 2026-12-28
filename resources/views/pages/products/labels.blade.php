{{-- Barcode labels: how many of each to print, and the printed sheet itself --}}
<x-ui.modal show="labels.open" title="Print barcode labels" description="Stick them on the items, then scan them at the counter." width="max-w-xl">
    <form x-on:submit.prevent="printLabels()">
        <div class="scrollbar-thin max-h-[60dvh] space-y-5 overflow-y-auto p-6">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <label for="lb-paper" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Paper</label>
                    <div class="relative">
                        <select id="lb-paper" x-model="labels.paper" class="field appearance-none pr-9">
                            <template x-for="[key, paper] in Object.entries(labelPapers)" :key="key"><option x-bind:value="key" x-text="paper.label"></option></template>
                        </select>
                        <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-zinc-400" />
                    </div>
                </div>
                <label class="flex items-center gap-2.5 text-sm sm:mt-6">
                    <input type="checkbox" x-model="labels.price" class="size-4 rounded accent-brand-600"> Show the retail price
                </label>
            </div>

            <ul class="divide-y divide-zinc-100 rounded-xl border border-zinc-200 dark:divide-zinc-800 dark:border-zinc-700">
                <template x-for="row in labels.rows" :key="row.id">
                    <li class="flex items-center gap-3 px-4 py-2.5">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-zinc-900 dark:text-white"><span x-text="row.name"></span><span x-show="row.size" x-text="' · ' + row.size"></span></p>
                            <p class="tabular font-mono text-xs text-zinc-500" x-text="row.barcode"></p>
                        </div>
                        <div class="w-20 shrink-0">
                            <input type="number" min="0" max="1000" step="1" inputmode="numeric" x-model="row.copies" class="field tabular text-center" x-bind:aria-label="'Labels for ' + row.name + ' ' + row.size">
                        </div>
                    </li>
                </template>
            </ul>
            <p class="text-xs text-zinc-500">Starts with one label for each unit in stock. In the print window, keep the scale at 100%.</p>
        </div>
        <div class="flex justify-end gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
            <x-ui.button variant="secondary" x-on:click="labels.open = false">Cancel</x-ui.button>
            <x-ui.button type="submit" icon="printer" x-bind:disabled="! labelCount"><span x-text="'Print ' + labelCount + (labelCount === 1 ? ' label' : ' labels')"></span></x-ui.button>
        </div>
    </form>
</x-ui.modal>

<template x-teleport="body">
    <div id="label-sheet" x-bind:data-paper="labels.paper" aria-hidden="true">
        <template x-for="label in labelSheet" :key="label.key">
            <div class="label">
                <p>{{ setting('shop.name') }}</p>
                <p class="font-semibold" x-text="label.name"></p>
                <div x-html="label.svg" class="my-[0.5mm]"></div>
                <p class="font-mono" x-text="label.barcode"></p>
                <p class="text-[8pt] font-bold"><span x-show="label.size" x-text="'Size ' + label.size"></span><span x-show="label.size && labels.price"> · </span><span x-show="labels.price" x-text="rs(label.price)"></span></p>
            </div>
        </template>
    </div>
</template>
