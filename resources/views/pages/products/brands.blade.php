<div class="card overflow-hidden">
    <div class="scrollbar-thin overflow-x-auto">
        <table class="w-full min-w-[560px] text-sm whitespace-nowrap">
            <thead class="bg-zinc-50/95 text-left text-xs text-zinc-500 dark:bg-zinc-900/95 dark:text-zinc-400">
                <tr class="border-b border-zinc-100 dark:border-zinc-800">
                    <th class="px-5 py-3 font-medium">Brand</th>
                    <th class="px-3 py-3 font-medium">Origin</th>
                    <th class="px-3 py-3 text-right font-medium">Products</th>
                    <th class="px-3 py-3 font-medium">Share of catalogue</th>
                    <th class="w-24 px-5 py-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                <template x-for="b in brandsByUsage" :key="b.id">
                    <tr class="group hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30">
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <span class="grid size-9 place-items-center rounded-xl bg-zinc-900 text-xs font-bold text-white dark:bg-zinc-700" x-text="b.name.split(/[\s-]/).map(w => w[0]).join('').slice(0, 2).toUpperCase()"></span>
                                <span class="font-medium text-zinc-900 dark:text-white" x-text="b.name"></span>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-zinc-600 dark:text-zinc-300"><span class="inline-flex items-center gap-1.5"><x-icon name="globe" class="size-3.5 text-zinc-400" /><span x-text="b.country || '—'"></span></span></td>
                        <td class="tabular px-3 py-3 text-right font-medium" x-text="countIn('brand_id', b.id)"></td>
                        <td class="px-3 py-3">
                            <div class="flex items-center gap-3">
                                <div class="h-1.5 w-40 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                                    <div class="h-full rounded-full bg-brand-500" x-bind:style="'width:' + shareOf(b) + '%'"></div>
                                </div>
                                <span class="tabular text-xs text-zinc-500" x-text="Math.round(shareOf(b)) + '%'"></span>
                            </div>
                        </td>
                        <td class="px-5 py-3">
                            <div class="flex justify-end gap-1 opacity-100 lg:opacity-0 lg:group-hover:opacity-100 lg:group-focus-within:opacity-100">
                                <button type="button" x-on:click="openBrand(b)" class="grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800" x-bind:aria-label="'Edit ' + b.name"><x-icon name="square-pen" /></button>
                                <button type="button" x-on:click="askDelete('brand', b)" class="grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10" x-bind:aria-label="'Delete ' + b.name"><x-icon name="trash-2" /></button>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
    <div x-show="! brands.length" x-cloak>
        <x-ui.empty-state icon="tag" title="No brands yet" description="Add the brands you sell. A product can also be saved without one.">
            <x-ui.button icon="plus" x-on:click="openBrand()">Add brand</x-ui.button>
        </x-ui.empty-state>
    </div>
</div>
