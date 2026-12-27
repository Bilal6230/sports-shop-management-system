<x-layouts.app title="Cash Management">
    <div class="mx-auto max-w-[1440px] space-y-6" x-data="cashPage(@js($config))">
        <x-ui.page-header title="Cash Management" description="What should be in each account, and everything that moved it.">
            <x-slot:actions>
                <x-ui.button variant="secondary" icon="file-down" x-on:click="exportCsv()">Export</x-ui.button>
                @can('cash.manage')
                    <x-ui.button variant="secondary" icon="sliders-horizontal" x-on:click="openOpening()">Starting balances</x-ui.button>
                    <x-ui.button icon="arrow-left-right" x-on:click="openTransfer()">Move money</x-ui.button>
                @endcan
            </x-slot:actions>
        </x-ui.page-header>

        {{-- Without the starting balances every figure on this page is too low. --}}
        <div x-show="! opening_set || belowZero.length" x-cloak class="flex flex-col gap-3 rounded-(--radius-card) border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 sm:flex-row sm:items-center dark:border-amber-500/25 dark:bg-amber-500/10 dark:text-amber-200">
            <x-icon name="triangle-alert" class="size-5 shrink-0 text-amber-600 dark:text-amber-400" />
            <p class="flex-1" x-text="opening_set ? `${belowZero.join(' and ')} ${belowZero.length > 1 ? 'are' : 'is'} below zero, so some money coming in wasn’t recorded or the starting balance is too low.` : 'The starting balances aren’t set yet, so these figures only count what was recorded in the system.'"></p>
            @can('cash.manage')
                <x-ui.button variant="secondary" size="sm" x-on:click="openOpening()">Set starting balances</x-ui.button>
            @endcan
        </div>

        {{-- Balances --}}
        <section class="grid gap-4 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,2fr)]" aria-label="Balances">
            <div class="card relative overflow-hidden p-6">
                <div class="absolute -top-16 -right-16 size-48 rounded-full bg-brand-500/10 blur-2xl"></div>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Total recorded balance</p>
                <p class="tabular mt-2 text-3xl font-semibold tracking-tight sm:text-4xl" x-bind:class="balance < 0 && 'text-red-600 dark:text-red-400'" x-text="rs(balance)"></p>
                <p class="mt-2 text-sm text-zinc-500">In {{ count($accounts) }} accounts<span x-show="since">, recorded since <span x-text="since && dayLabel(since)"></span></span></p>
                <div class="mt-6 flex h-2.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                    @foreach (array_keys($accounts) as $i => $key)
                        <div class="h-full {{ ['bg-brand-600', 'bg-brand-400', 'bg-brand-300', 'bg-brand-200'][$i] }} {{ $i ? 'border-l-2 border-white dark:border-zinc-900' : '' }}" x-bind:style="`width: ${share('{{ $key }}')}%`"></div>
                    @endforeach
                </div>
                <ul class="mt-3 grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs text-zinc-600 dark:text-zinc-400">
                    @foreach ($accounts as $key => $meta)
                        <li class="flex items-center gap-2"><span class="size-2 rounded-full {{ ['bg-brand-600', 'bg-brand-400', 'bg-brand-300', 'bg-brand-200'][$loop->index] }}"></span>{{ $meta['label'] }} <span class="tabular ml-auto" x-text="Math.round(share('{{ $key }}')) + '%'"></span></li>
                    @endforeach
                </ul>
            </div>
            <div class="grid grid-cols-2 gap-4">
                @foreach ($accounts as $key => $meta)
                    <button type="button" x-on:click="account = account === '{{ $key }}' ? '' : '{{ $key }}'" class="card p-4 text-left transition hover:border-zinc-300 dark:hover:border-zinc-700" x-bind:class="account === '{{ $key }}' && 'border-brand-500! ring-4 ring-brand-500/15'" x-bind:aria-pressed="account === '{{ $key }}'">
                        <p class="flex items-center gap-2 text-sm text-zinc-500 dark:text-zinc-400"><x-icon :name="$meta['icon']" class="text-zinc-400" /> {{ $meta['label'] }}</p>
                        <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-bind:class="balances['{{ $key }}'] < 0 && 'text-red-600 dark:text-red-400'" x-text="rs(balances['{{ $key }}'])"></p>
                        <p class="tabular mt-1 truncate text-xs text-zinc-500"><span class="text-brand-700 dark:text-brand-400" x-text="'+' + plain(flow('{{ $key }}').money_in)"></span> in · <span x-text="'−' + plain(flow('{{ $key }}').money_out)"></span> out</p>
                    </button>
                @endforeach
            </div>
        </section>

        <p class="flex items-start gap-2 text-sm text-zinc-500 dark:text-zinc-400">
            <x-icon name="info" class="mt-0.5 shrink-0 text-zinc-400" />
            <span>These are the amounts the system expects. If money moves without being recorded here (for example, the owner takes cash home), the drawer will hold a different amount.</span>
        </p>

        @include('pages.cash.activity')

        @can('cash.manage')
            @include('pages.cash.modals')
        @endcan
    </div>
</x-layouts.app>
