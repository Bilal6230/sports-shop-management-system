<x-layouts.guest title="Sign in">
    <div class="grid min-h-full lg:grid-cols-[1.05fr_1fr]">
        {{-- Brand panel --}}
        <section class="relative hidden overflow-hidden bg-brand-950 lg:flex lg:flex-col lg:justify-between lg:p-12">
            <div class="absolute inset-0 bg-[radial-gradient(60rem_40rem_at_-10%_-10%,rgb(18_184_102/0.45),transparent_60%),radial-gradient(40rem_30rem_at_110%_110%,rgb(52_209_127/0.25),transparent_60%)]"></div>
            {{-- Pitch lines --}}
            <svg class="absolute -right-24 -bottom-24 size-[38rem] text-white/[0.06]" viewBox="0 0 400 400" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <rect x="20" y="20" width="360" height="360" rx="24" />
                <line x1="200" y1="20" x2="200" y2="380" />
                <circle cx="200" cy="200" r="60" />
                <circle cx="200" cy="200" r="4" fill="currentColor" />
                <rect x="20" y="120" width="70" height="160" />
                <rect x="310" y="120" width="70" height="160" />
            </svg>

            <div class="relative flex items-center gap-3">
                @include('layouts.partials.logo')
                <div class="leading-tight">
                    <p class="text-sm font-semibold text-white">{{ config('shop.name') }}</p>
                    <p class="text-xs text-brand-200/80">{{ config('shop.tagline') }}</p>
                </div>
            </div>

            <div class="relative max-w-md">
                <p class="text-4xl leading-tight font-semibold tracking-tight text-white">Simple billing.<br>Accurate stock.<br><span class="text-brand-300">Better business control.</span></p>
                <p class="mt-5 text-base leading-7 text-brand-100/70">Sell in seconds, know exactly what is on the shelf, and see today's profit at a glance, all from one screen.</p>

                <div class="mt-10 grid grid-cols-3 gap-3">
                    @foreach ([['scan-barcode', 'Fast POS'], ['boxes', 'Live stock'], ['chart-column', 'Clear reports']] as [$icon, $label])
                        <div class="rounded-2xl bg-white/[0.06] p-4 ring-1 ring-white/10 backdrop-blur">
                            <x-icon :name="$icon" class="size-5 text-brand-300" />
                            <p class="mt-3 text-sm font-medium text-white">{{ $label }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <p class="relative text-xs text-brand-100/50">© {{ now()->year }} {{ config('shop.name') }}. Internal use only.</p>
        </section>

        {{-- Sign-in form --}}
        <section class="flex flex-col justify-center px-6 py-12 sm:px-12">
            <div class="mx-auto w-full max-w-sm">
                <div class="flex items-center gap-3 lg:hidden">
                    @include('layouts.partials.logo')
                    <p class="text-sm font-semibold">{{ config('shop.name') }}</p>
                </div>

                <h1 class="mt-8 text-2xl font-semibold tracking-tight text-zinc-950 lg:mt-0 dark:text-white">Welcome back</h1>
                <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">Sign in with the staff account your shop owner gave you.</p>

                <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5" x-data="{ show: false, busy: false }" x-on:submit="busy = true">
                    @csrf
                    <x-ui.input label="Username" name="username" icon="user" autocomplete="username" placeholder="e.g. owner" :value="old('username')" autofocus />

                    <x-ui.input label="Password" name="password" icon="lock" autocomplete="current-password" placeholder="••••••••" x-bind:type="show ? 'text' : 'password'" type="password" class="pr-10">
                        <button type="button" x-on:click="show = ! show" class="absolute top-1/2 right-2 grid size-7 -translate-y-1/2 place-items-center rounded-md text-zinc-400 hover:text-zinc-700 dark:hover:text-zinc-200" x-bind:aria-label="show ? 'Hide password' : 'Show password'">
                            <x-icon name="eye" class="size-4" x-show="! show" />
                            <x-icon name="eye-off" class="size-4" x-show="show" x-cloak />
                        </button>
                    </x-ui.input>

                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 text-sm text-zinc-600 dark:text-zinc-400">
                            <input type="checkbox" name="remember" class="size-4 rounded border-zinc-300 text-brand-600 accent-brand-600 focus:ring-brand-500 dark:border-zinc-600">
                            Keep me signed in
                        </label>
                        <span class="text-sm text-zinc-500 dark:text-zinc-400">Forgot it? Ask the owner.</span>
                    </div>

                    <x-ui.button type="submit" size="lg" class="w-full" x-bind:disabled="busy">
                        <span x-show="! busy">Sign in</span>
                        <span x-show="busy" x-cloak class="flex items-center gap-2">
                            <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                            Signing in…
                        </span>
                    </x-ui.button>
                </form>

                @if (app()->isLocal())
                    <div class="mt-8 flex gap-3 rounded-2xl border border-dashed border-zinc-300 bg-zinc-50 p-4 text-sm text-zinc-600 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-400">
                        <x-icon name="info" class="mt-0.5 size-4 text-zinc-400" />
                        <p><span class="font-medium text-zinc-800 dark:text-zinc-200">Test accounts.</span> Sign in as <code>owner</code>, <code>imran</code> (manager) or <code>ali</code> (cashier) with the password <code>{{ \Database\Seeders\DatabaseSeeder::PASSWORD }}</code>. This box only shows on a development computer.</p>
                    </div>
                @endif
            </div>
        </section>
    </div>
</x-layouts.guest>
