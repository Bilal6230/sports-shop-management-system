<div class="space-y-6">
    <x-settings.card title="My account" description="Signed in as the shop owner.">
        <x-settings.row label="Your name" for="set-acc-name" error="account_name">
            <input id="set-acc-name" x-model="s.account.name" class="field sm:max-w-sm" x-bind:class="errors.account_name && 'border-red-400'">
        </x-settings.row>
        <x-settings.row label="Username" hint="Used to sign in. Contact support to change it.">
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
                <x-ui.button type="submit" icon="key-round">Change password</x-ui.button>
            </div>
        </form>
    </x-settings.card>

    <x-settings.card title="Signed-in devices">
        @foreach ([['Counter PC', 'Chrome on Windows · Lahore', 'Now', true], ['Owner phone', 'Safari on iPhone · Lahore', '2 hours ago', false]] as [$device, $where, $seen, $current])
            <div class="flex items-center gap-4 px-6 py-4">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-zinc-100 text-zinc-500 dark:bg-zinc-800"><x-icon name="monitor-smartphone" class="size-5" /></span>
                <div class="min-w-0 flex-1">
                    <p class="flex items-center gap-2 text-sm font-medium text-zinc-900 dark:text-white">{{ $device }} @if ($current)<x-ui.badge tone="brand">This device</x-ui.badge>@endif</p>
                    <p class="text-xs text-zinc-500">{{ $where }} · {{ $seen }}</p>
                </div>
            </div>
        @endforeach
        <div class="flex justify-end px-6 py-4">
            <x-ui.button variant="secondary" icon="log-out" x-on:click="signOutOpen = true">Sign out other devices</x-ui.button>
        </div>
    </x-settings.card>
</div>

<x-ui.modal show="signOutOpen" title="Sign out other devices" width="max-w-sm">
    <div class="p-6">
        <p class="text-sm text-zinc-600 dark:text-zinc-400">Everywhere except this device will be signed out. You'll stay signed in here.</p>
        <div class="mt-6 flex justify-end gap-2">
            <x-ui.button variant="secondary" x-on:click="signOutOpen = false">Cancel</x-ui.button>
            <x-ui.button icon="log-out" x-on:click="signOutOthers()">Sign out others</x-ui.button>
        </div>
    </div>
</x-ui.modal>
