@php($typeIcons = ['package', 'shopping-cart', 'badge-percent', 'rotate-ccw', 'boxes', 'truck', 'wallet', 'banknote', 'log-in', 'shield-alert', 'users', 'settings'])
<div class="card min-w-0 overflow-hidden">
    <div class="flex flex-col gap-3 border-b border-zinc-100 p-4 sm:flex-row sm:items-center dark:border-zinc-800">
        <div class="flex flex-wrap items-center gap-2">
            <div class="relative">
                <select x-model="filterUser" class="field h-10 w-auto appearance-none py-0 pr-8" aria-label="Staff member">
                    <option value="">All staff</option>
                    <template x-for="s in staff" :key="s.id"><option x-bind:value="s.id" x-text="s.name"></option></template>
                </select>
                <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-zinc-400" />
            </div>
            <div class="relative">
                <select x-model="filterType" class="field h-10 w-auto appearance-none py-0 pr-8" aria-label="Activity type">
                    <option value="">All activity</option>
                    <template x-for="[key, t] in Object.entries(types)" :key="key"><option x-bind:value="key" x-text="t.label"></option></template>
                </select>
                <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-zinc-400" />
            </div>
        </div>
        <p class="tabular text-sm text-zinc-500 sm:ml-auto dark:text-zinc-400"><span x-text="filteredActivity.length"></span> entries in the last 14 days</p>
    </div>

    <div x-show="loading" class="space-y-4 p-5">
        @for ($i = 0; $i < 6; $i++)
            <div class="flex items-center gap-3"><div class="skeleton size-8 rounded-full"></div><div class="flex-1 space-y-2"><div class="skeleton h-3.5 w-1/3"></div><div class="skeleton h-3 w-1/2"></div></div></div>
        @endfor
    </div>

    <div x-show="! loading" x-cloak class="px-4 py-2 sm:px-5">
        <template x-for="day in activityDays" :key="day.label">
            <section class="py-3">
                <h3 class="sticky top-0 z-[1] bg-white py-1.5 text-xs font-semibold tracking-wide text-zinc-500 uppercase dark:bg-zinc-900 dark:text-zinc-400" x-text="day.label"></h3>
                <ol class="relative mt-1">
                    <template x-for="(a, i) in day.items" :key="a.id">
                        <li class="relative flex gap-3 pb-4 last:pb-1">
                            <span x-show="i < day.items.length - 1" class="absolute top-9 bottom-0 left-4 w-px bg-zinc-200 dark:bg-zinc-800" aria-hidden="true"></span>
                            <span class="relative grid size-8 shrink-0 place-items-center rounded-full" x-bind:class="types[a.type]?.tone">
                                <x-ui.dynamic-icon expr="types[a.type]?.icon" :names="$typeIcons" class="size-4" />
                            </span>
                            <div class="min-w-0 flex-1 pt-0.5">
                                <p class="text-sm text-zinc-900 dark:text-zinc-100">
                                    <span class="font-semibold" x-text="member(a.user_id)?.name"></span>
                                    <span class="text-zinc-600 dark:text-zinc-400" x-text="a.action.charAt(0).toLowerCase() + a.action.slice(1)"></span>
                                </p>
                                <p class="truncate text-xs text-zinc-500 dark:text-zinc-400" x-text="a.details" x-bind:title="a.details"></p>
                            </div>
                            <time class="tabular shrink-0 pt-0.5 text-xs text-zinc-400" x-bind:datetime="a.created_at" x-bind:title="longDate(a.created_at)" x-text="time(a.created_at)"></time>
                        </li>
                    </template>
                </ol>
            </section>
        </template>

        <div x-show="! filteredActivity.length">
            <x-ui.empty-state icon="history" title="No activity found" description="Nothing matches these filters in the last 14 days.">
                <x-ui.button variant="secondary" x-on:click="filterUser = ''; filterType = ''">Show all activity</x-ui.button>
            </x-ui.empty-state>
        </div>
    </div>

    <div x-show="hasMoreActivity" x-cloak class="border-t border-zinc-100 p-3 text-center dark:border-zinc-800">
        <x-ui.button variant="ghost" size="sm" icon="chevron-down" x-on:click="page++">Show more</x-ui.button>
    </div>
</div>
