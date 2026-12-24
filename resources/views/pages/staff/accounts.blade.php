<div class="card min-w-0 overflow-hidden">
    <div class="flex flex-col gap-3 border-b border-zinc-100 p-4 sm:flex-row sm:items-center dark:border-zinc-800">
        <div class="relative flex-1 sm:max-w-xs">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
            <input type="search" x-model.debounce.150ms="search" placeholder="Search name, username or phone" class="field pl-9" aria-label="Search staff">
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div class="flex rounded-(--radius-control) bg-zinc-100 p-1 text-sm dark:bg-zinc-800" role="radiogroup" aria-label="Role">
                <button type="button" role="radio" x-bind:aria-checked="filterRole === ''" x-on:click="filterRole = ''" class="rounded-md px-3 py-1.5 font-medium transition" x-bind:class="filterRole === '' ? 'bg-white text-zinc-900 shadow-xs dark:bg-zinc-900 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:hover:text-zinc-200'">All</button>
                <template x-for="r in roles" :key="r.key">
                    <button type="button" role="radio" x-bind:aria-checked="filterRole === r.key" x-on:click="filterRole = r.key" class="rounded-md px-3 py-1.5 font-medium transition" x-bind:class="filterRole === r.key ? 'bg-white text-zinc-900 shadow-xs dark:bg-zinc-900 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:hover:text-zinc-200'" x-text="r.name"></button>
                </template>
            </div>
            <label class="flex cursor-pointer items-center gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                <input type="checkbox" x-model="showInactive" class="size-4 rounded border-zinc-300 text-brand-600 accent-brand-600">
                Show deactivated
            </label>
        </div>
    </div>

    <ul x-show="loading" class="divide-y divide-zinc-100 dark:divide-zinc-800">
        @for ($i = 0; $i < 5; $i++)
            <li class="flex items-center gap-3 px-4 py-4"><div class="skeleton size-10 rounded-full"></div><div class="flex-1 space-y-2"><div class="skeleton h-3.5 w-1/4"></div><div class="skeleton h-3 w-1/6"></div></div><div class="skeleton h-5 w-16 rounded-full"></div></li>
        @endfor
    </ul>

    <div x-show="! loading" x-cloak class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-xs font-medium text-zinc-500 dark:text-zinc-400">
                <tr class="border-b border-zinc-100 dark:border-zinc-800">
                    <th class="px-4 py-2.5 font-medium">Name</th>
                    <th class="px-4 py-2.5 font-medium">Role</th>
                    <th class="hidden px-4 py-2.5 font-medium lg:table-cell">Phone</th>
                    <th class="hidden px-4 py-2.5 font-medium sm:table-cell">Status</th>
                    <th class="hidden px-4 py-2.5 font-medium md:table-cell">Last active</th>
                    <th class="px-4 py-2.5"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                <template x-for="s in filteredStaff" :key="s.id">
                    <tr class="group transition hover:bg-zinc-50/70 dark:hover:bg-zinc-800/30" x-bind:class="! s.is_active && 'opacity-60'">
                        <td class="px-4 py-3">
                            <button type="button" x-on:click="openEdit(s)" x-bind:disabled="! s.can_edit" class="flex items-center gap-3 text-left">
                                <span class="relative grid size-10 shrink-0 place-items-center rounded-full text-sm font-semibold" x-bind:class="avatarTone(s.id)">
                                    <span x-text="initials(s.name)"></span>
                                    <span x-show="s.is_active && isOnline(s.last_active_at)" class="absolute -right-0.5 -bottom-0.5 size-3 rounded-full border-2 border-white bg-brand-500 dark:border-zinc-900"></span>
                                </span>
                                <span class="min-w-0">
                                    <span class="flex flex-wrap items-center gap-x-2 font-medium text-zinc-900 group-hover:text-brand-700 dark:text-white dark:group-hover:text-brand-400">
                                        <span x-text="s.name"></span>
                                        <span x-show="s.is_self" class="rounded bg-zinc-100 px-1.5 py-0.5 text-[10px] font-semibold text-zinc-500 uppercase dark:bg-zinc-800">You</span>
                                        <span x-show="! s.last_active_at" class="rounded bg-brand-50 px-1.5 py-0.5 text-[10px] font-semibold text-brand-700 uppercase dark:bg-brand-500/10 dark:text-brand-300">New</span>
                                    </span>
                                    <span class="block font-mono text-xs text-zinc-500"><span x-text="'@' + s.username"></span><span x-show="! s.is_active" class="font-sans sm:hidden"> · Deactivated</span></span>
                                </span>
                            </button>
                        </td>
                        <td class="px-4 py-3">
                            <span x-show="roleTone(s.role) === 'violet'"><x-ui.badge tone="violet"><x-icon name="shield-check" class="size-3" /><span x-text="role(s.role)?.name"></span></x-ui.badge></span>
                            <span x-show="roleTone(s.role) === 'sky'"><x-ui.badge tone="sky"><span x-text="role(s.role)?.name"></span></x-ui.badge></span>
                            <span x-show="roleTone(s.role) === 'zinc'"><x-ui.badge><span x-text="role(s.role)?.name"></span></x-ui.badge></span>
                        </td>
                        <td class="tabular hidden px-4 py-3 whitespace-nowrap text-zinc-600 lg:table-cell dark:text-zinc-400" x-text="s.phone || '—'"></td>
                        <td class="hidden px-4 py-3 sm:table-cell">
                            <span x-show="s.is_active"><x-ui.badge tone="brand" dot>Active</x-ui.badge></span>
                            <span x-show="! s.is_active"><x-ui.badge dot>Deactivated</x-ui.badge></span>
                        </td>
                        <td class="hidden px-4 py-3 whitespace-nowrap text-zinc-600 md:table-cell dark:text-zinc-400">
                            <span x-text="lastSeen(s.last_active_at)" x-bind:class="s.is_active && isOnline(s.last_active_at) && 'font-medium text-brand-700 dark:text-brand-400'"></span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div x-show="s.can_edit" class="relative inline-block" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                                <button type="button" x-on:click="open = ! open" class="grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800" x-bind:aria-label="'Actions for ' + s.name"><x-icon name="ellipsis" /></button>
                                <div x-show="open" x-cloak x-transition.origin.top.right class="absolute right-0 z-20 mt-1 w-52 rounded-xl bg-white p-1.5 text-left shadow-(--shadow-pop) ring-1 ring-zinc-900/5 dark:bg-zinc-900 dark:ring-white/10">
                                    <button type="button" x-on:click="open = false; openEdit(s)" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800"><x-icon name="square-pen" class="text-zinc-400" /> Edit details</button>
                                    <button type="button" x-show="s.can_manage" x-on:click="open = false; openReset(s)" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800"><x-icon name="key-round" class="text-zinc-400" /> Reset password</button>
                                    <template x-if="s.can_manage">
                                        <div class="mt-1 border-t border-zinc-100 pt-1 dark:border-zinc-800">
                                            <button type="button" x-show="s.is_active" x-on:click="open = false; statusTarget = s" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-500/10"><x-icon name="user-x" /> Deactivate</button>
                                            <button type="button" x-show="! s.is_active" x-on:click="open = false; statusTarget = s" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800"><x-icon name="user-check" class="text-zinc-400" /> Reactivate</button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <div x-show="! loading && ! filteredStaff.length" x-cloak>
        <x-ui.empty-state icon="users" title="No staff found" description="Nobody matches this search. Try another name or role.">
            <x-ui.button variant="secondary" x-on:click="search = ''; filterRole = ''; showInactive = true">Clear filters</x-ui.button>
        </x-ui.empty-state>
    </div>

    <p class="flex items-start gap-2 border-t border-zinc-100 px-4 py-3 text-xs text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
        <x-icon name="info" class="mt-px size-3.5 shrink-0 text-zinc-400" />
        <span>Deactivated staff can't sign in, but their sales and activity stay in reports. The owner account can't be deactivated.</span>
    </p>
</div>
