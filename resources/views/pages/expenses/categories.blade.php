<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <template x-for="c in categories" :key="c.id">
        <div class="card group p-5">
            <div class="flex items-start justify-between">
                <span class="grid size-11 place-items-center rounded-xl" x-bind:class="tone(c.tone)">
                    <x-ui.dynamic-icon expr="c.icon" :names="$categoryIcons" class="size-5" />
                </span>
                <div class="flex gap-1 opacity-0 transition group-hover:opacity-100 focus-within:opacity-100">
                    <button type="button" x-on:click="openCategory(c)" class="grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800" x-bind:aria-label="'Edit ' + c.name"><x-icon name="square-pen" /></button>
                    <button type="button" x-on:click="askDeleteCategory(c)" class="grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-500/10" x-bind:aria-label="'Delete ' + c.name"><x-icon name="trash-2" /></button>
                </div>
            </div>
            <p class="mt-4 font-semibold text-zinc-950 dark:text-white" x-text="c.name"></p>
            <p class="tabular mt-0.5 text-sm text-zinc-500"><span x-text="rs(c.this_month)"></span> this month</p>
            <div class="mt-4 flex items-center justify-between border-t border-zinc-100 pt-3 text-xs text-zinc-500 dark:border-zinc-800">
                <span><span class="tabular" x-text="c.count"></span> <span x-text="c.count === 1 ? 'expense' : 'expenses'"></span></span>
                <button type="button" x-on:click="openCreate(c.id)" class="font-medium text-brand-700 hover:underline dark:text-brand-400">Add expense</button>
            </div>
        </div>
    </template>
    <button type="button" x-on:click="openCategory()" class="flex min-h-44 flex-col items-center justify-center gap-2 rounded-(--radius-card) border-2 border-dashed border-zinc-200 text-sm font-medium text-zinc-500 transition hover:border-brand-400 hover:text-brand-700 dark:border-zinc-800 dark:hover:border-brand-500/50 dark:hover:text-brand-400">
        <x-icon name="folder-plus" class="size-6" /> Add category
    </button>
</div>
