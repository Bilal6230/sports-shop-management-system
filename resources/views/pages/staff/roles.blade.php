<div class="space-y-6">
    <div class="grid gap-4 md:grid-cols-3">
        <template x-for="r in roles" :key="r.key">
            <div class="card p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="flex items-center gap-2 font-semibold text-zinc-900 dark:text-white">
                            <span x-text="r.name"></span>
                            <span x-show="r.locked" class="text-zinc-400" title="The owner always has full access"><x-icon name="lock" class="size-3.5" /></span>
                        </p>
                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400" x-text="r.description"></p>
                    </div>
                    <span class="tabular shrink-0 rounded-full bg-zinc-100 px-2 py-0.5 text-xs font-medium text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300" x-text="draft[r.key].length + ' / ' + permissionCount"></span>
                </div>
                <div class="mt-4 flex items-center justify-between gap-3">
                    <div class="flex -space-x-2">
                        <template x-for="s in staff.filter((m) => m.role === r.key && m.is_active)" :key="s.id">
                            <span class="grid size-7 place-items-center rounded-full text-[11px] font-semibold ring-2 ring-white dark:ring-zinc-900" x-bind:class="avatarTone(s.id)" x-text="initials(s.name)" x-bind:title="s.name"></span>
                        </template>
                    </div>
                    <span class="text-xs text-zinc-500" x-text="roleCount(r.key) + (roleCount(r.key) === 1 ? ' person' : ' people')"></span>
                </div>
                <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                    <div class="h-full rounded-full bg-brand-500 transition-all" x-bind:style="`width: ${draft[r.key].length / permissionCount * 100}%`"></div>
                </div>
            </div>
        </template>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="sticky top-0 z-10 bg-white/95 backdrop-blur dark:bg-zinc-900/95">
                    <tr class="border-b border-zinc-200 dark:border-zinc-800">
                        <th class="px-5 py-3 text-left text-xs font-medium text-zinc-500 dark:text-zinc-400">Permission</th>
                        <template x-for="r in roles" :key="r.key">
                            <th class="w-28 px-3 py-3 text-center text-xs font-semibold text-zinc-700 dark:text-zinc-200">
                                <span x-text="r.name"></span>
                                <span x-show="changedCount(r.key)" class="ml-1 inline-block size-1.5 rounded-full bg-amber-500 align-middle" title="Unsaved changes"></span>
                            </th>
                        </template>
                    </tr>
                </thead>
                @foreach ($permissions as $group => $items)
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        <tr class="bg-zinc-50/80 dark:bg-zinc-800/40">
                            <th colspan="4" class="px-5 py-2 text-left text-xs font-semibold tracking-wide text-zinc-500 uppercase dark:text-zinc-400">{{ $group }}</th>
                        </tr>
                        @foreach ($items as $key => [$label, $description])
                            <tr class="transition hover:bg-zinc-50/60 dark:hover:bg-zinc-800/20">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-zinc-900 dark:text-white">{{ $label }}</p>
                                    <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $description }}</p>
                                </td>
                                <template x-for="r in roles" :key="r.key">
                                    <td class="px-3 py-3 text-center">
                                        <button type="button" role="checkbox" x-bind:aria-checked="has(r.key, '{{ $key }}')" x-bind:aria-label="r.name + ': {{ $label }}'" x-bind:disabled="r.locked || ! canEditRoles" x-on:click="toggle(r.key, '{{ $key }}')"
                                            class="inline-grid size-6 place-items-center rounded-md border transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 disabled:cursor-not-allowed"
                                            x-bind:class="has(r.key, '{{ $key }}') ? (r.locked ? 'border-zinc-300 bg-zinc-200 text-zinc-500 dark:border-zinc-700 dark:bg-zinc-700 dark:text-zinc-300' : 'border-brand-600 bg-brand-600 text-white dark:border-brand-500 dark:bg-brand-500 dark:text-brand-950') : 'border-zinc-300 bg-white hover:border-brand-400 dark:border-zinc-600 dark:bg-zinc-900'">
                                            <x-icon name="check" class="size-3.5" x-show="has(r.key, '{{ $key }}')" />
                                        </button>
                                    </td>
                                </template>
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>
    </div>

    <p class="flex items-start gap-2 text-sm text-zinc-500 dark:text-zinc-400">
        <x-icon name="info" class="mt-0.5 shrink-0 text-zinc-400" />
        <span>Staff without “Bargain down to cost price” can only give the discount set in <a href="{{ route('settings', ['section' => 'sales']) }}" class="font-medium text-brand-700 hover:underline dark:text-brand-400">Settings → Sales rules</a>. Staff without “See all sales history” only see their own sales.</span>
    </p>

    {{-- Unsaved changes bar --}}
    <div x-show="rolesDirty" x-cloak x-transition.opacity class="sticky bottom-4 z-20">
        <div class="mx-auto flex max-w-xl items-center justify-between gap-3 rounded-2xl bg-zinc-900 px-4 py-3 text-sm text-white shadow-(--shadow-pop) dark:bg-zinc-800">
            <span class="flex items-center gap-2"><span class="size-2 rounded-full bg-amber-400"></span> You have unsaved permission changes</span>
            <div class="flex gap-2">
                <button type="button" x-on:click="discardRoles()" class="rounded-lg px-3 py-1.5 font-medium text-zinc-300 hover:bg-white/10 hover:text-white">Discard</button>
                <button type="button" x-on:click="saveRoles()" x-bind:disabled="saving" class="rounded-lg bg-brand-500 px-3 py-1.5 font-semibold text-brand-950 hover:bg-brand-400">Save changes</button>
            </div>
        </div>
    </div>
</div>
