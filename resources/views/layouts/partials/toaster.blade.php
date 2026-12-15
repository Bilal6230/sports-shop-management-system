<div class="pointer-events-none fixed inset-x-0 bottom-0 z-[60] flex flex-col items-center gap-2 p-4 sm:items-end sm:p-6" aria-live="polite">
    <template x-for="toast in $store.toasts.items" :key="toast.id">
        <div
            x-transition:enter="transition duration-200 ease-out"
            x-transition:enter-start="translate-y-2 opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl bg-zinc-900 px-4 py-3 text-sm text-white shadow-(--shadow-pop) ring-1 ring-white/10 dark:bg-zinc-800"
        >
            <span class="mt-0.5" x-bind:class="{ 'text-emerald-400': toast.type === 'success', 'text-amber-400': toast.type === 'warning', 'text-red-400': toast.type === 'error' }">
                <template x-if="toast.type === 'success'"><x-icon name="circle-check" class="size-[18px]" /></template>
                <template x-if="toast.type !== 'success'"><x-icon name="triangle-alert" class="size-[18px]" /></template>
            </span>
            <p class="flex-1 leading-5" x-text="toast.message"></p>
            <button type="button" x-on:click="$store.toasts.dismiss(toast.id)" class="-mr-1 text-zinc-400 hover:text-white" aria-label="Dismiss"><x-icon name="x" /></button>
        </div>
    </template>
</div>
