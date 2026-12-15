<x-layouts.app :title="$title">
    <div class="mx-auto max-w-[1440px] space-y-6">
        <x-ui.page-header :title="$title" :description="$summary" />

        <div class="card relative overflow-hidden">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(40rem_20rem_at_50%_0%,rgb(249_115_22/0.08),transparent_70%)]"></div>
            <x-ui.empty-state :icon="$icon" :title="'Designed in phase '.$phase" description="This screen is part of the frontend plan and will be built in its own pull request. Every sidebar link already works, so the client can see the full structure.">
                <x-ui.button :href="route('pos')" icon="scan-barcode">Go to POS</x-ui.button>
                <x-ui.button variant="secondary" :href="route('dashboard')">Dashboard</x-ui.button>
            </x-ui.empty-state>
            {{-- Skeleton preview of the coming layout --}}
            <div class="space-y-3 border-t border-zinc-100 p-6 dark:border-zinc-800" aria-hidden="true">
                <div class="flex gap-3"><div class="skeleton h-9 w-64"></div><div class="skeleton h-9 w-28"></div><div class="skeleton ml-auto h-9 w-32"></div></div>
                @for ($i = 0; $i < 4; $i++)
                    <div class="flex items-center gap-4"><div class="skeleton size-9 rounded-lg"></div><div class="skeleton h-4 flex-1"></div><div class="skeleton h-4 w-24"></div><div class="skeleton h-4 w-20"></div></div>
                @endfor
            </div>
        </div>
    </div>
</x-layouts.app>
