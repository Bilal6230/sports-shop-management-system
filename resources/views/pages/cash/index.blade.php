<x-layouts.app title="Cash Management">
    <div class="mx-auto max-w-[1440px] space-y-6" x-data="cashPage(@js(compact('transactions', 'balances', 'opening', 'accounts', 'since', 'account')))">
        <x-ui.page-header title="Cash Management" description="A simple view of recorded money. Balances update on their own from sales, returns, purchases and expenses.">
            <x-slot:actions>
                <x-ui.button variant="secondary" icon="file-down" x-on:click="exportCsv()">Export</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        {{-- Balances --}}
        <section class="grid gap-4 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,2fr)]" aria-label="Balances">
            <div class="card relative overflow-hidden p-6">
                <div class="absolute -top-16 -right-16 size-48 rounded-full bg-brand-500/10 blur-2xl"></div>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Total recorded balance</p>
                <p class="tabular mt-2 text-3xl font-semibold tracking-tight sm:text-4xl" x-text="rs(total)"></p>
                <p class="mt-2 text-sm text-zinc-500">Across <span x-text="Object.keys(accounts).length"></span> payment accounts</p>
                <div class="mt-6 flex h-2.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                    @foreach (array_keys($accounts) as $i => $key)
                        <div class="h-full {{ ['bg-brand-600', 'bg-brand-400', 'bg-brand-300', 'bg-brand-200'][$i] }} {{ $i ? 'border-l-2 border-white dark:border-zinc-900' : '' }}" x-bind:style="`width: ${balances['{{ $key }}'] / total * 100}%`"></div>
                    @endforeach
                </div>
                <ul class="mt-3 grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs text-zinc-600 dark:text-zinc-400">
                    @foreach ($accounts as $key => $meta)
                        <li class="flex items-center gap-2"><span class="size-2 rounded-full {{ ['bg-brand-600', 'bg-brand-400', 'bg-brand-300', 'bg-brand-200'][$loop->index] }}"></span>{{ $meta['label'] }} <span class="tabular ml-auto" x-text="Math.round(balances['{{ $key }}'] / total * 100) + '%'"></span></li>
                    @endforeach
                </ul>
            </div>
            <div class="grid grid-cols-2 gap-4">
                @foreach ($accounts as $key => $meta)
                    <button type="button" x-on:click="account = account === '{{ $key }}' ? '' : '{{ $key }}'" class="card p-4 text-left transition hover:border-zinc-300 dark:hover:border-zinc-700" x-bind:class="account === '{{ $key }}' && 'border-brand-500! ring-4 ring-brand-500/15'" x-bind:aria-pressed="account === '{{ $key }}'">
                        <p class="flex items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400"><x-icon :name="$meta['icon']" class="text-zinc-400" /> {{ $meta['label'] }}</p>
                        <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="rs(balances['{{ $key }}'])"></p>
                        <p class="tabular mt-1 truncate text-xs text-zinc-500"><span class="text-brand-700 dark:text-brand-400" x-text="'+' + rs(flow('{{ $key }}').in).replace('Rs. ', '')"></span> in · <span x-text="'−' + rs(flow('{{ $key }}').out).replace('Rs. ', '')"></span> out</p>
                    </button>
                @endforeach
            </div>
        </section>

        <p class="flex items-start gap-2 text-sm text-zinc-500 dark:text-zinc-400">
            <x-icon name="info" class="mt-0.5 shrink-0 text-zinc-400" />
            <span>There's no manual cash entry. If money moves outside the system (for example, the owner takes cash home), the recorded balance will differ from what's in the drawer.</span>
        </p>

        @include('pages.cash.activity')
    </div>
</x-layouts.app>
