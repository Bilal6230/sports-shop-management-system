<div class="space-y-6">
    <x-settings.card title="My account" :description="'Signed in as '.auth()->user()->role->name.'.'">
        <x-settings.row label="Your name" for="set-acc-name" error="account_name">
            <input id="set-acc-name" x-model="s.account.name" class="field sm:max-w-sm" x-bind:class="errors.account_name && 'border-red-400'">
        </x-settings.row>
        <x-settings.row label="Username" hint="Used to sign in. The owner can change it in Staff Management.">
            <p class="flex h-10 items-center gap-2 font-mono text-sm text-zinc-700 dark:text-zinc-300"><x-icon name="lock" class="size-3.5 text-zinc-400" /> <span x-text="'@' + s.account.username"></span></p>
        </x-settings.row>
    </x-settings.card>

    <x-settings.card title="Change password" description="Use at least 8 characters. A short sentence is easy to remember and hard to guess.">
        <form x-on:submit.prevent="changePassword()" novalidate>
            <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                @foreach (['current' => ['Current password', 'current-password'], 'next' => ['New password', 'new-password'], 'confirm' => ['Confirm new password', 'new-password']] as $field => [$label, $autocomplete])
                    <x-settings.row :label="$label" for="pw-{{ $field }}">
                        <input id="pw-{{ $field }}" x-model="password.{{ $field }}" x-bind:type="password.show ? 'text' : 'password'" autocomplete="{{ $autocomplete }}" class="field sm:max-w-sm" x-bind:class="passwordError('{{ $field }}') && 'border-red-400'">
                        @if ($field === 'next')
                            <div class="mt-2 flex items-center gap-3 sm:max-w-sm">
                                <div class="grid flex-1 grid-cols-4 gap-1">
                                    <template x-for="n in 4" :key="n">
                                        <span class="h-1 rounded-full transition" x-bind:class="strength(password.next) >= n ? ['', 'bg-red-500', 'bg-amber-500', 'bg-brand-400', 'bg-brand-600'][strength(password.next)] : 'bg-zinc-200 dark:bg-zinc-700'"></span>
                                    </template>
                                </div>
                                <span class="w-12 text-right text-xs font-medium text-zinc-500" x-text="strengthLabel(password.next)"></span>
                            </div>
                        @endif
                        <p x-show="passwordError('{{ $field }}')" x-text="passwordError('{{ $field }}')" x-cloak class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400"></p>
                    </x-settings.row>
                @endforeach
            </div>
            <div class="flex items-center justify-between gap-3 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <label class="flex cursor-pointer items-center gap-2 text-sm text-zinc-600 dark:text-zinc-400"><input type="checkbox" x-model="password.show" class="size-4 accent-brand-600"> Show passwords</label>
                <x-ui.button type="submit" icon="key-round" x-bind:disabled="saving">Change password</x-ui.button>
            </div>
        </form>
    </x-settings.card>

    <x-settings.card title="Signed-in devices">
        <template x-for="(d, i) in devices" :key="i">
            <div class="flex items-center gap-4 px-6 py-4">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-zinc-100 text-zinc-500 dark:bg-zinc-800"><x-icon name="monitor-smartphone" class="size-5" /></span>
                <div class="min-w-0 flex-1">
                    <p class="flex items-center gap-2 text-sm font-medium text-zinc-900 dark:text-white"><span x-text="d.name"></span> <span x-show="d.current"><x-ui.badge tone="brand">This device</x-ui.badge></span></p>
                    <p class="text-xs text-zinc-500" x-text="d.current ? 'Active now' : 'Last used ' + when(d.last_active_at)"></p>
                </div>
            </div>
        </template>
        <div class="flex justify-end px-6 py-4">
            <x-ui.button variant="secondary" icon="log-out" x-on:click="openSignOut()">Sign out other devices</x-ui.button>
        </div>
    </x-settings.card>
</div>

<x-ui.modal show="signOut.open" title="Sign out other devices" width="max-w-sm">
    <form class="p-6" x-on:submit.prevent="signOutOthers()" novalidate>
        <p class="text-sm text-zinc-600 dark:text-zinc-400">Everywhere except this device will be signed out. Enter your password to confirm.</p>
        <label for="so-password" class="mt-4 block text-sm font-medium text-zinc-700 dark:text-zinc-300">Password</label>
        <input id="so-password" type="password" x-model="signOut.password" autocomplete="current-password" class="field mt-1.5" x-bind:class="signOut.error && 'border-red-400'">
        <p x-show="signOut.error" x-text="signOut.error" class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400"></p>
        <div class="mt-6 flex justify-end gap-2">
            <x-ui.button variant="secondary" x-on:click="signOut.open = false">Cancel</x-ui.button>
            <x-ui.button type="submit" icon="log-out" x-bind:disabled="saving">Sign out others</x-ui.button>
        </div>
    </form>
</x-ui.modal>
