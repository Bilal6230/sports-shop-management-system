<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    <template x-for="c in categories" :key="c.id">
        <div class="card group flex items-start gap-4 p-5 transition hover:shadow-md">
            <span class="grid size-12 shrink-0 place-items-center rounded-2xl" x-bind:class="tone(c.tone)">
                <x-ui.dynamic-icon expr="c.icon" :names="$categoryIcons" class="size-6" />
            </span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-base font-semibold text-zinc-950 dark:text-white" x-text="c.name"></p>
                <p class="mt-0.5 text-sm text-zinc-500 dark:text-zinc-400"><span class="tabular" x-text="countIn('category_id', c.id)"></span> products</p>
                <p class="tabular mt-3 text-xs text-zinc-500 dark:text-zinc-400">Stock value <span class="font-semibold text-zinc-800 dark:text-zinc-200" x-text="rs(stockValueIn(c.id))"></span></p>
            </div>
            <div class="flex gap-1 opacity-100 transition lg:opacity-0 lg:group-hover:opacity-100 lg:group-focus-within:opacity-100">
                <button type="button" x-on:click="openCategory(c)" class="grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800" x-bind:aria-label="'Edit ' + c.name"><x-icon name="square-pen" /></button>
                <button type="button" x-on:click="askDelete('category', c)" class="grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10" x-bind:aria-label="'Delete ' + c.name"><x-icon name="trash-2" /></button>
            </div>
        </div>
    </template>

    <button type="button" x-on:click="openCategory()" class="flex min-h-[120px] flex-col items-center justify-center gap-2 rounded-(--radius-card) border-2 border-dashed border-zinc-200 text-sm font-medium text-zinc-500 transition hover:border-brand-400 hover:bg-brand-50/40 hover:text-brand-700 dark:border-zinc-800 dark:hover:border-brand-500/50 dark:hover:bg-brand-500/5 dark:hover:text-brand-300">
        <x-icon name="folder-plus" class="size-6" />
        Add category
    </button>
</div>
