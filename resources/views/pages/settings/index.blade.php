<x-layouts.app title="Settings">
    <div class="mx-auto max-w-[1280px] space-y-6" x-data="settingsPage(@js(compact('settings', 'section', 'devices', 'originalLogo')))">
        @can('settings.manage')
            <x-ui.page-header title="Settings" description="Shop details, receipts and how the POS works." />
        @else
            <x-ui.page-header title="My account" description="Your name, password and signed-in devices." />
        @endcan

        <div class="grid gap-6 lg:grid-cols-[240px_minmax(0,1fr)]">
            {{-- Section nav --}}
            <nav class="-mx-4 overflow-x-auto px-4 lg:sticky lg:top-24 lg:mx-0 lg:self-start lg:overflow-visible lg:px-0" aria-label="Settings sections">
                <ul class="flex gap-1 lg:flex-col">
                    @foreach ($sections as $key => [$label, $icon, $hint])
                        <li class="shrink-0">
                            <button type="button" x-on:click="section = '{{ $key }}'" x-bind:aria-current="section === '{{ $key }}' && 'page'"
                                class="group flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left text-sm transition lg:py-2.5"
                                x-bind:class="section === '{{ $key }}' ? 'bg-white font-medium text-zinc-950 shadow-(--shadow-card) ring-1 ring-zinc-200 dark:bg-zinc-900 dark:text-white dark:ring-zinc-800' : 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800/60 dark:hover:text-zinc-100'">
                                <x-icon :name="$icon" class="size-4 shrink-0" x-bind:class="section === '{{ $key }}' ? 'text-brand-600 dark:text-brand-400' : 'text-zinc-400'" />
                                <span class="min-w-0 flex-1">
                                    <span class="block whitespace-nowrap">{{ $label }}</span>
                                    <span class="hidden truncate text-xs font-normal text-zinc-500 lg:block">{{ $hint }}</span>
                                </span>
                                <span x-show="sectionDirty('{{ $key }}')" x-cloak class="size-2 shrink-0 rounded-full bg-amber-500" title="Unsaved changes"></span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="min-w-0 space-y-6">
                @can('settings.manage')
                <div x-show="section === 'shop'" x-cloak>@include('pages.settings.shop')</div>
                <div x-show="section === 'receipt'" x-cloak>@include('pages.settings.receipt')</div>
                <div x-show="section === 'sales'" x-cloak>@include('pages.settings.sales')</div>
                <div x-show="section === 'payments'" x-cloak>@include('pages.settings.payments')</div>
                @endcan
                <div x-show="section === 'account'" x-cloak>@include('pages.settings.account')</div>
            </div>
        </div>

        {{-- Unsaved changes bar --}}
        <div x-show="dirty" x-cloak x-transition.opacity class="sticky bottom-4 z-20">
            <div class="mx-auto flex max-w-xl items-center justify-between gap-3 rounded-2xl bg-zinc-900 px-4 py-3 text-sm text-white shadow-(--shadow-pop) dark:bg-zinc-800">
                <span class="flex items-center gap-2">
                    <span class="size-2 rounded-full" x-bind:class="errorCount ? 'bg-red-400' : 'bg-amber-400'"></span>
                    <span x-text="errorCount ? `${errorCount} field${errorCount === 1 ? ' needs' : 's need'} fixing` : 'You have unsaved changes'"></span>
                </span>
                <div class="flex gap-2">
                    <button type="button" x-on:click="discard()" class="rounded-lg px-3 py-1.5 font-medium text-zinc-300 hover:bg-white/10 hover:text-white">Discard</button>
                    <button type="button" x-on:click="save()" x-bind:disabled="saving" class="rounded-lg bg-brand-500 px-3 py-1.5 font-semibold text-brand-950 hover:bg-brand-400 disabled:opacity-60" x-text="saving ? 'Saving…' : 'Save changes'"></button>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
