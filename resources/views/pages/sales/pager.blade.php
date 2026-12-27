<div class="flex items-center justify-between gap-3 border-t border-zinc-100 px-4 py-3 text-sm dark:border-zinc-800">
    <p class="tabular text-zinc-500 dark:text-zinc-400" x-text="rangeLabel"></p>
    <div class="flex items-center gap-1">
        <x-ui.button variant="secondary" size="sm" icon="chevron-left" x-bind:disabled="page === 1" x-on:click="go(page - 1)">Previous</x-ui.button>
        <span class="tabular hidden px-2 text-zinc-500 sm:block">Page <span x-text="page"></span> of <span x-text="pages"></span></span>
        <x-ui.button variant="secondary" size="sm" icon-right="chevron-right" x-bind:disabled="page >= pages" x-on:click="go(page + 1)">Next</x-ui.button>
    </div>
</div>
