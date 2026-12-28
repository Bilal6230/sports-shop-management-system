<x-layouts.guest title="Choose a new password">
    <main class="flex min-h-full items-center justify-center px-6 py-16">
        <div class="w-full max-w-sm">
            <div class="flex items-center gap-3">
                @include('layouts.partials.logo')
                <p class="text-sm font-semibold">{{ setting('shop.name') }}</p>
            </div>

            <h1 class="mt-8 text-2xl font-semibold tracking-tight text-zinc-950 dark:text-white">Choose your own password</h1>
            <p class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">Hi {{ auth()->user()->name }}. The password you signed in with was set by someone else, so pick one only you know.</p>

            <form method="POST" action="{{ route('password.store') }}" class="mt-8 space-y-5">
                @csrf
                <x-ui.input label="New password" name="password" type="password" icon="lock" autocomplete="new-password" hint="At least 8 characters. A short sentence works well." autofocus />
                <x-ui.input label="Type it again" name="password_confirmation" type="password" icon="lock" autocomplete="new-password" />
                <x-ui.button type="submit" size="lg" class="w-full">Save and continue</x-ui.button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
                @csrf
                <button type="submit" class="text-sm text-zinc-500 hover:underline dark:text-zinc-400">Sign out</button>
            </form>
        </div>
    </main>
</x-layouts.guest>
