{{-- Add / edit staff --}}
<x-ui.modal show="formOpen" title="Staff account" title-text="form?.id ? 'Edit ' + form.name : 'Add staff'" width="max-w-xl">
    <template x-if="form">
        <form x-on:submit.prevent="save()" novalidate autocomplete="off">
            <div class="scrollbar-thin max-h-[72dvh] space-y-5 overflow-y-auto p-6">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5 sm:col-span-2">
                        <label for="st-name" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Full name</label>
                        <input id="st-name" x-model="form.name" x-on:blur="suggestUsername()" data-autofocus class="field" placeholder="e.g. Bilal Ahmed" x-bind:class="error('name') && 'border-red-400'">
                        <p x-show="error('name')" x-text="error('name')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="st-username" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Username</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-zinc-400">@</span>
                            <input id="st-username" x-model="form.username" class="field pl-8 font-mono lowercase" placeholder="bilal" autocapitalize="none" spellcheck="false" x-bind:class="error('username') && 'border-red-400'">
                        </div>
                        <p x-show="error('username')" x-text="error('username')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                        <p x-show="! error('username')" class="text-xs text-zinc-500">Used to sign in. Only you and other staff managers can change it.</p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="st-phone" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Phone <span class="font-normal text-zinc-400">(optional)</span></label>
                        <input id="st-phone" x-model="form.phone" type="tel" inputmode="tel" class="field tabular" placeholder="0300 1234567" x-bind:class="error('phone') && 'border-red-400'">
                        <p x-show="error('phone')" x-text="error('phone')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    </div>
                </div>

                <fieldset class="space-y-1.5">
                    <legend class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Role</legend>
                    <p x-show="form.is_self" class="pt-1 text-sm text-zinc-500">You can't change your own role.</p>
                    <div x-show="! form.is_self" class="grid gap-2 pt-1.5 sm:grid-cols-2">
                        <template x-for="r in roles.filter((r) => r.assignable)" :key="r.key">
                            <label class="cursor-pointer rounded-xl border p-3.5 transition" x-bind:class="form.role === r.key ? 'border-brand-500 bg-brand-50/60 ring-4 ring-brand-500/10 dark:bg-brand-500/10' : 'border-zinc-200 hover:border-zinc-300 dark:border-zinc-700'">
                                <input type="radio" name="st-role" x-bind:value="r.key" x-model="form.role" class="sr-only">
                                <span class="flex items-center justify-between">
                                    <span class="text-sm font-semibold" x-text="r.name"></span>
                                    <span class="grid size-4 place-items-center rounded-full border" x-bind:class="form.role === r.key ? 'border-brand-600 bg-brand-600' : 'border-zinc-300 dark:border-zinc-600'"><span x-show="form.role === r.key" class="size-1.5 rounded-full bg-white"></span></span>
                                </span>
                                <span class="mt-1 block text-xs text-zinc-500 dark:text-zinc-400" x-text="r.description"></span>
                                <span class="tabular mt-2 block text-xs font-medium text-zinc-600 dark:text-zinc-300" x-text="r.permissions.length + ' of ' + permissionCount + ' permissions'"></span>
                            </label>
                        </template>
                    </div>
                </fieldset>

                <div x-show="! form.id" class="space-y-1.5">
                    <label for="st-password" class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Password</label>
                    <div class="relative">
                        <input id="st-password" x-model="form.password" x-bind:type="showPassword ? 'text' : 'password'" autocomplete="new-password" class="field pr-11" placeholder="At least 8 characters" x-bind:class="error('password') && 'border-red-400'">
                        <button type="button" x-on:click="showPassword = ! showPassword" class="absolute top-1/2 right-2 grid size-8 -translate-y-1/2 place-items-center rounded-lg text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200" x-bind:aria-label="showPassword ? 'Hide password' : 'Show password'">
                            <x-icon name="eye" x-show="! showPassword" /><x-icon name="eye-off" x-show="showPassword" x-cloak />
                        </button>
                    </div>
                    <div class="flex items-center gap-3 pt-1">
                        <div class="grid flex-1 grid-cols-4 gap-1">
                            <template x-for="n in 4" :key="n">
                                <span class="h-1 rounded-full transition" x-bind:class="strength(form.password) >= n ? ['', 'bg-red-500', 'bg-amber-500', 'bg-brand-400', 'bg-brand-600'][strength(form.password)] : 'bg-zinc-200 dark:bg-zinc-700'"></span>
                            </template>
                        </div>
                        <span class="w-12 text-right text-xs font-medium text-zinc-500" x-text="strengthLabel(form.password)"></span>
                    </div>
                    <p x-show="error('password')" x-text="error('password')" class="text-xs font-medium text-red-600 dark:text-red-400"></p>
                    <p x-show="! error('password')" class="text-xs text-zinc-500">They'll be asked to choose their own password the first time they sign in.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <x-ui.button variant="secondary" x-on:click="formOpen = false">Cancel</x-ui.button>
                <x-ui.button type="submit" icon="check" x-bind:disabled="saving"><span x-text="form.id ? 'Save changes' : 'Add staff'"></span></x-ui.button>
            </div>
        </form>
    </template>
</x-ui.modal>

{{-- Reset password --}}
<x-ui.modal show="resetTarget" title="Reset password" width="max-w-md">
    <template x-if="resetTarget">
        <div class="p-6">
            <p class="text-sm text-zinc-600 dark:text-zinc-400">Give <span class="font-medium text-zinc-900 dark:text-white" x-text="resetTarget.name"></span> this temporary password. They'll choose a new one when they next sign in, and they'll be signed out everywhere else.</p>
            <div class="mt-5 flex items-center gap-2 rounded-xl border border-dashed border-zinc-300 bg-zinc-50 p-2 pl-4 dark:border-zinc-700 dark:bg-zinc-800/50">
                <code class="flex-1 font-mono text-lg font-semibold tracking-wide text-zinc-900 dark:text-white" x-text="tempPassword"></code>
                <x-ui.button variant="ghost" size="icon" icon="refresh-cw" x-on:click="regenerate()" aria-label="Make another password" />
                <x-ui.button variant="ghost" size="icon" icon="copy" x-on:click="copyPassword()" aria-label="Copy password" />
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <x-ui.button variant="secondary" x-on:click="resetTarget = null">Cancel</x-ui.button>
                <x-ui.button icon="key-round" x-bind:disabled="saving" x-on:click="confirmReset()">Reset password</x-ui.button>
            </div>
        </div>
    </template>
</x-ui.modal>

{{-- Deactivate / reactivate --}}
<x-ui.modal show="statusTarget" title="Account status" title-text="statusTarget?.is_active ? 'Deactivate account' : 'Reactivate account'" width="max-w-sm">
    <template x-if="statusTarget">
        <div class="p-6">
            <p x-show="statusTarget.is_active" class="text-sm text-zinc-600 dark:text-zinc-400"><span class="font-medium text-zinc-900 dark:text-white" x-text="statusTarget.name"></span> will be signed out and won't be able to sign in. Their sales and activity stay in reports.</p>
            <p x-show="! statusTarget.is_active" class="text-sm text-zinc-600 dark:text-zinc-400"><span class="font-medium text-zinc-900 dark:text-white" x-text="statusTarget.name"></span> will be able to sign in again with their old password.</p>
            <div class="mt-6 flex justify-end gap-2">
                <x-ui.button variant="secondary" x-on:click="statusTarget = null">Cancel</x-ui.button>
                <span x-show="statusTarget.is_active"><x-ui.button variant="danger" icon="user-x" x-bind:disabled="saving" x-on:click="confirmStatus()">Deactivate</x-ui.button></span>
                <span x-show="! statusTarget.is_active"><x-ui.button icon="user-check" x-bind:disabled="saving" x-on:click="confirmStatus()">Reactivate</x-ui.button></span>
            </div>
        </div>
    </template>
</x-ui.modal>
