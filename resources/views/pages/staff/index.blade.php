<x-layouts.app title="Staff Management">
    <div class="mx-auto max-w-[1440px] space-y-6" x-data="staffPage(@js(compact('staff', 'roles', 'permissions', 'activity', 'tab', 'canEditRoles')))">
        <x-ui.page-header title="Staff Management" description="Who can sign in, what each role is allowed to do, and a record of what staff did.">
            <x-slot:actions>
                <x-ui.button variant="secondary" icon="file-down" x-show="tab === 'activity'" x-cloak x-on:click="exportActivity()">Export</x-ui.button>
                <x-ui.button icon="user-plus" x-on:click="openCreate()">Add staff</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        {{-- Summary --}}
        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Staff accounts</p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="summary.total"></p>
                <p class="mt-1 text-xs text-zinc-500"><span class="tabular" x-text="summary.active"></span> active · <span class="tabular" x-text="summary.inactive"></span> deactivated</p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Online now</p>
                <p class="tabular mt-1 flex items-center gap-2 text-xl font-semibold sm:text-2xl">
                    <span class="relative flex size-2.5"><span class="absolute inline-flex size-full animate-ping rounded-full bg-brand-400 opacity-60"></span><span class="relative inline-flex size-2.5 rounded-full bg-brand-500"></span></span>
                    <span x-text="summary.online"></span>
                </p>
                <p class="mt-1 text-xs text-zinc-500">Active in the last 30 minutes</p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Signed in today</p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="summary.today"></p>
                <p class="mt-1 text-xs text-zinc-500">Of <span class="tabular" x-text="summary.active"></span> active staff</p>
            </div>
            <div class="card p-4">
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Roles</p>
                <p class="tabular mt-1 text-xl font-semibold sm:text-2xl" x-text="roles.length"></p>
                <p class="mt-1 truncate text-xs text-zinc-500" x-text="roles.map((r) => `${roleCount(r.key)} ${r.name.toLowerCase()}${roleCount(r.key) === 1 ? '' : 's'}`).join(' · ')"></p>
            </div>
        </div>

        {{-- Tabs --}}
        <div class="border-b border-zinc-200 dark:border-zinc-800" role="tablist" aria-label="Staff sections">
            <nav class="-mb-px flex gap-6 overflow-x-auto">
                @foreach (['accounts' => ['Accounts', 'staff.length'], 'roles' => ['Roles & permissions', 'roles.length'], 'activity' => ['Activity', 'activity.length']] as $key => [$label, $count])
                    <button type="button" role="tab" x-bind:aria-selected="tab === '{{ $key }}'" x-on:click="tab = '{{ $key }}'"
                        x-bind:class="tab === '{{ $key }}' ? 'border-brand-600 text-zinc-950 dark:border-brand-400 dark:text-white' : 'border-transparent text-zinc-500 hover:border-zinc-300 hover:text-zinc-800 dark:text-zinc-400 dark:hover:text-zinc-200'"
                        class="flex shrink-0 items-center gap-2 border-b-2 pb-3 text-sm font-medium whitespace-nowrap transition">
                        {{ $label }}
                        <span class="tabular rounded-full bg-zinc-100 px-2 py-0.5 text-xs text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300" x-text="{{ $count }}"></span>
                    </button>
                @endforeach
            </nav>
        </div>

        <div x-show="tab === 'accounts'" role="tabpanel">@include('pages.staff.accounts')</div>
        <div x-show="tab === 'roles'" x-cloak role="tabpanel">@include('pages.staff.roles')</div>
        <div x-show="tab === 'activity'" x-cloak role="tabpanel">@include('pages.staff.activity')</div>

        @include('pages.staff.modals')
    </div>
</x-layouts.app>
