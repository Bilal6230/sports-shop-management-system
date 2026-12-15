<x-layouts.app title="Purchases">
    <div class="mx-auto max-w-[1440px] space-y-6" x-data="purchasesPage(@js(compact('purchases', 'products', 'suppliers', 'balances')))">
        <x-ui.page-header title="Purchases" description="Record new stock when it arrives. Stock goes up and the payment is taken from the account you choose.">
            <x-slot:actions>
                <x-ui.button variant="secondary" icon="file-down" x-on:click="exportCsv()">Export</x-ui.button>
                <x-ui.button icon="plus" x-on:click="openCreate()">New purchase</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        {{-- Summary --}}
        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Spent this month</p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="rs(month.total)"></p>
                <p class="mt-1 text-xs text-zinc-500">On stock purchases</p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Purchases this month</p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="month.count"></p>
                <p class="mt-1 text-xs text-zinc-500"><span class="tabular" x-text="month.units"></span> units received</p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Last purchase</p>
                <p class="mt-1 truncate text-base font-semibold sm:text-lg" x-text="last?.supplier"></p>
                <p class="mt-1 text-xs text-zinc-500"><span x-text="last && ago(last.created_at)"></span> · <span class="tabular" x-text="last && rs(last.total)"></span></p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Available to spend</p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="rs(balances.Cash + balances.Bank)"></p>
                <p class="tabular mt-1 truncate text-xs text-zinc-500">Cash <span x-text="rs(balances.Cash)"></span> · Bank <span x-text="rs(balances.Bank)"></span></p>
            </div>
        </div>

        @include('pages.purchases.history')
        @include('pages.purchases.form')
        @include('pages.purchases.view')
    </div>
</x-layouts.app>
