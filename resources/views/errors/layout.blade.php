<x-layouts.guest :title="$title">
    <main class="relative flex min-h-full items-center justify-center overflow-hidden px-6 py-16">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(50rem_30rem_at_50%_-10%,rgb(249_115_22/0.12),transparent_70%)]"></div>
        <div class="relative max-w-md text-center">
            <p class="tabular bg-gradient-to-b from-zinc-300 to-zinc-100 bg-clip-text text-[120px] leading-none font-bold tracking-tighter text-transparent dark:from-zinc-700 dark:to-zinc-900">{{ $code }}</p>
            <span class="mx-auto -mt-8 grid size-14 place-items-center rounded-2xl border border-zinc-200 bg-white text-zinc-600 shadow-(--shadow-pop) dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300">
                <x-icon :name="$icon" class="size-6" />
            </span>
            <h1 class="mt-6 text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $title }}</h1>
            <p class="mt-2 text-sm leading-6 text-zinc-500 dark:text-zinc-400">{{ $message }}</p>
            <div class="mt-8 flex justify-center gap-2">
                <x-ui.button variant="secondary" icon="chevron-left" x-on:click="history.length > 1 ? history.back() : (location.href = '{{ url('/pos') }}')">Go back</x-ui.button>
                <x-ui.button href="{{ url('/pos') }}" icon="scan-barcode">Open POS</x-ui.button>
            </div>
        </div>
    </main>
</x-layouts.guest>
