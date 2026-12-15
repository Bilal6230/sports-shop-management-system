<x-layouts.app title="Design system">
    <div class="mx-auto max-w-[1200px] space-y-8" x-data="{ demo: false }">
        <x-ui.page-header title="Design system" description="The building blocks every screen uses. Internal page for design review; not in the sidebar.">
            <x-slot:actions>
                <x-ui.button variant="secondary" icon="moon" x-on:click="$store.theme.toggle()">Toggle theme</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        <section class="card p-6">
            <h2 class="text-sm font-semibold text-zinc-500 uppercase">Colour</h2>
            <div class="mt-4 grid grid-cols-5 gap-2 sm:grid-cols-11">
                @foreach ([50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950] as $step)
                    <div>
                        <div class="h-12 rounded-lg ring-1 ring-black/5 bg-brand-{{ $step }}"></div>
                        <p class="tabular mt-1 text-xs text-zinc-500">{{ $step }}</p>
                    </div>
                @endforeach
            </div>
            {{-- Tailwind needs to see these class names to generate them. --}}
            <span class="hidden bg-brand-50 bg-brand-100 bg-brand-200 bg-brand-300 bg-brand-400 bg-brand-500 bg-brand-600 bg-brand-700 bg-brand-800 bg-brand-900 bg-brand-950"></span>
            <div class="mt-4 flex flex-wrap gap-2">
                <x-ui.badge tone="brand" dot>Brand</x-ui.badge>
                <x-ui.badge tone="green" dot>Success</x-ui.badge>
                <x-ui.badge tone="amber" dot>Warning</x-ui.badge>
                <x-ui.badge tone="red" dot>Danger</x-ui.badge>
                <x-ui.badge tone="sky" dot>Info</x-ui.badge>
                <x-ui.badge tone="violet" dot>Exchange</x-ui.badge>
                <x-ui.badge>Neutral</x-ui.badge>
            </div>
        </section>

        <section class="card p-6">
            <h2 class="text-sm font-semibold text-zinc-500 uppercase">Type</h2>
            <div class="mt-4 space-y-2">
                <p class="text-3xl font-semibold tracking-tight">Page title, Inter 30/600</p>
                <p class="text-2xl font-semibold tracking-tight">Section heading 24/600</p>
                <p class="text-base font-semibold">Card heading 16/600</p>
                <p class="text-sm text-zinc-600 dark:text-zinc-400">Body text 14/400, used for descriptions and table cells.</p>
                <p class="tabular text-[28px] font-semibold">Rs. 1,234,567 <span class="text-sm font-normal text-zinc-500">tabular numbers keep columns aligned</span></p>
            </div>
        </section>

        <section class="card p-6">
            <h2 class="text-sm font-semibold text-zinc-500 uppercase">Buttons</h2>
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <x-ui.button icon="plus">Primary</x-ui.button>
                <x-ui.button variant="secondary" icon="download">Secondary</x-ui.button>
                <x-ui.button variant="soft" icon="truck">Soft</x-ui.button>
                <x-ui.button variant="ghost">Ghost</x-ui.button>
                <x-ui.button variant="danger" icon="trash-2">Danger</x-ui.button>
                <x-ui.button disabled>Disabled</x-ui.button>
                <x-ui.button size="sm">Small</x-ui.button>
                <x-ui.button size="lg" icon="credit-card">Large</x-ui.button>
            </div>
        </section>

        <section class="grid gap-6 md:grid-cols-2">
            <div class="card space-y-4 p-6">
                <h2 class="text-sm font-semibold text-zinc-500 uppercase">Form fields</h2>
                <x-ui.input label="Product name" name="demo_name" placeholder="e.g. Cricket bat" hint="Shown on receipts." />
                <x-ui.input label="Search" name="demo_search" icon="search" placeholder="Search products" />
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">With an error</label>
                    <input class="field border-red-400 focus:border-red-500 focus:ring-red-500/15" value="-5">
                    <p class="text-xs font-medium text-red-600 dark:text-red-400">Quantity must be at least 1.</p>
                </div>
            </div>
            <div class="card space-y-4 p-6">
                <h2 class="text-sm font-semibold text-zinc-500 uppercase">Feedback</h2>
                <div class="flex flex-wrap gap-2">
                    <x-ui.button variant="secondary" x-on:click="$store.toasts.push('Product saved.')">Success toast</x-ui.button>
                    <x-ui.button variant="secondary" x-on:click="$store.toasts.push('Only 3 left in stock.', { type: 'warning' })">Warning toast</x-ui.button>
                    <x-ui.button variant="secondary" x-on:click="demo = true">Open modal</x-ui.button>
                </div>
                <p class="text-sm text-zinc-500">Loading skeleton</p>
                <div class="space-y-2"><div class="skeleton h-4 w-3/4"></div><div class="skeleton h-4 w-1/2"></div><div class="skeleton h-4 w-2/3"></div></div>
                <p class="text-sm text-zinc-500">Keyboard hints: <x-ui.kbd>Ctrl</x-ui.kbd> <x-ui.kbd>K</x-ui.kbd> <x-ui.kbd>F8</x-ui.kbd></p>
            </div>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat-card label="Stat card" value="Rs. 72,400" icon="receipt-text" :change="11.2" />
            <x-ui.stat-card label="Inverted (costs)" value="Rs. 3,400" icon="wallet" :change="-22.5" :invert="true" />
            <div class="card sm:col-span-2"><x-ui.empty-state icon="package-x" title="Empty state" description="Every list has a designed empty state with a next step." /></div>
        </section>

        <x-ui.modal show="demo" title="Example modal" description="Focus is trapped, Esc closes it, and it slides up as a sheet on phones.">
            <div class="p-6 text-sm text-zinc-600 dark:text-zinc-400">Modal content goes here.</div>
            <div class="flex justify-end gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <x-ui.button variant="secondary" x-on:click="demo = false">Cancel</x-ui.button>
                <x-ui.button x-on:click="demo = false">Confirm</x-ui.button>
            </div>
        </x-ui.modal>
    </div>
</x-layouts.app>
