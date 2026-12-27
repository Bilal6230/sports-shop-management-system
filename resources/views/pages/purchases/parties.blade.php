<div class="card overflow-hidden">
    {{-- Toolbar --}}
    <div class="flex flex-col gap-3 border-b border-zinc-100 p-4 lg:flex-row lg:items-center dark:border-zinc-800">
        <div class="relative flex-1 lg:max-w-xs">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
            <input type="search" x-model="partySearch" placeholder="Search party or phone" class="field pl-9" aria-label="Search parties">
        </div>
        <div class="flex h-10 items-center self-start rounded-(--radius-control) bg-zinc-100 p-1 text-sm dark:bg-zinc-800" role="radiogroup" aria-label="Balance">
            @foreach (['' => 'All', 'owe' => 'We owe', 'advance' => 'They owe us'] as $value => $label)
                <button type="button" role="radio" x-bind:aria-checked="partyFilter === '{{ $value }}'" x-on:click="partyFilter = '{{ $value }}'" x-bind:class="partyFilter === '{{ $value }}' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400'" class="h-full rounded-lg px-3 font-medium transition">{{ $label }}</button>
            @endforeach
        </div>
    </div>

    <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
        <template x-for="s in filteredParties" :key="s.id">
            <li class="flex items-center gap-2 pr-3 transition hover:bg-zinc-50/70 sm:pr-4 dark:hover:bg-zinc-800/30">
                <button type="button" x-on:click="openKhata(s.id)" class="flex min-w-0 flex-1 items-center gap-3 py-3 pl-4 text-left">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300"><x-icon name="store" class="size-5" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-medium text-zinc-900 dark:text-white" x-text="s.name"></span>
                        <span class="tabular block truncate text-xs text-zinc-500" x-text="[s.phone, s.address].filter(Boolean).join(' · ') || 'No phone saved'"></span>
                    </span>
                    <span class="hidden w-40 shrink-0 text-right md:block">
                        <span class="tabular block text-sm text-zinc-700 dark:text-zinc-300" x-text="rs(s.billed)"></span>
                        <span class="block text-xs text-zinc-500" x-text="s.last_purchase ? 'bought · last ' + ago(s.last_purchase).toLowerCase() : 'Nothing bought yet'"></span>
                    </span>
                    <span class="w-28 shrink-0 text-right sm:w-36">
                        <span class="tabular block text-sm font-semibold" x-bind:class="s.balance > 0 ? 'text-amber-700 dark:text-amber-400' : s.balance < 0 ? 'text-brand-700 dark:text-brand-400' : ''" x-text="rs(Math.abs(s.balance))"></span>
                        <span class="block text-xs text-zinc-500" x-text="balanceLabel(s.balance)"></span>
                    </span>
                </button>
                <x-ui.button variant="secondary" size="sm" icon="hand-coins" class="max-sm:hidden" x-on:click="openPay(s)">Pay</x-ui.button>
                <x-ui.row-menu label="'Actions for ' + s.name">
                    <button type="button" x-on:click="open = false; openPay(s)" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800"><x-icon name="hand-coins" class="text-zinc-400" /> Pay or receive</button>
                    <button type="button" x-on:click="open = false; openCreate(s.name)" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800"><x-icon name="plus" class="text-zinc-400" /> New purchase</button>
                    <button type="button" x-on:click="open = false; openParty(s)" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800"><x-icon name="square-pen" class="text-zinc-400" /> Edit party</button>
                    <button type="button" x-show="! s.is_used" x-on:click="open = false; deleteParty(s)" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10"><x-icon name="trash-2" /> Delete</button>
                </x-ui.row-menu>
            </li>
        </template>
    </ul>

    <div x-show="! filteredParties.length" x-cloak>
        <x-ui.empty-state icon="store" title="No parties here" description="A party is added by itself when you record a purchase from it. Add one yourself to enter its old balance.">
            <x-ui.button variant="secondary" icon="user-plus" x-on:click="openParty()">Add party</x-ui.button>
        </x-ui.empty-state>
    </div>
</div>
