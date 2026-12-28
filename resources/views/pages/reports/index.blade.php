<x-layouts.app title="Reports">
    @php
        $titles = collect($reports)->flatMap(fn ($group) => collect($group)->map(fn ($r) => $r[0]))->all();
        $descriptions = collect($reports)->flatMap(fn ($group) => collect($group)->map(fn ($r) => $r[2]))->all();
    @endphp

    <div class="mx-auto max-w-[1440px] space-y-6" x-data="reportsPage(@js(compact('report', 'titles', 'descriptions', 'periods')))">
        <x-ui.page-header title="Reports" description="Pick a report and a period. Export to Excel, or print and save as PDF.">
            <x-slot:actions>
                <x-ui.button variant="secondary" icon="file-down" x-on:click="exportCsv(titles[report])" x-bind:disabled="loading || ! res">Excel</x-ui.button>
                <x-ui.button variant="secondary" icon="printer" x-on:click="print()" x-bind:disabled="loading || ! res">Print / PDF</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>

        <div class="grid gap-6 lg:grid-cols-[240px_minmax(0,1fr)]">
            {{-- Report picker --}}
            <nav class="h-fit lg:sticky lg:top-20" aria-label="Reports">
                <div class="relative lg:hidden">
                    <select x-model="report" class="field appearance-none pr-9" aria-label="Report">
                        @foreach ($reports as $group => $items)
                            <optgroup label="{{ $group }}">
                                @foreach ($items as $key => [$label])
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-zinc-400" />
                </div>
                <div class="card hidden space-y-4 p-3 lg:block">
                    @foreach ($reports as $group => $items)
                        <div>
                            <p class="px-2.5 pb-1 text-[11px] font-semibold tracking-wide text-zinc-400 uppercase">{{ $group }}</p>
                            @foreach ($items as $key => [$label, $icon])
                                <button type="button" x-on:click="report = '{{ $key }}'" x-bind:aria-current="report === '{{ $key }}' ? 'page' : null"
                                    x-bind:class="report === '{{ $key }}' ? 'bg-brand-50 text-brand-800 dark:bg-brand-500/10 dark:text-brand-200' : 'text-zinc-600 hover:bg-zinc-50 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800/60 dark:hover:text-white'"
                                    class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm font-medium transition">
                                    <x-icon :name="$icon" x-bind:class="report === '{{ $key }}' ? 'text-brand-600 dark:text-brand-400' : 'text-zinc-400'" />
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </nav>

            <div class="min-w-0 space-y-4">
                {{-- Controls --}}
                <div class="card flex flex-col gap-3 p-4 sm:flex-row sm:flex-wrap sm:items-center">
                    <div class="relative">
                        <x-icon name="calendar" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
                        <select x-model="period" class="field h-10 w-full appearance-none py-0 pr-8 pl-9 sm:w-48" aria-label="Period" x-bind:disabled="!! res?.ignoresPeriod">
                            <template x-for="(label, key) in periods" :key="key"><option x-bind:value="key" x-text="label" x-bind:selected="key === period"></option></template>
                        </select>
                        <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-zinc-400" />
                    </div>
                    <div x-show="period === 'custom' && ! res?.ignoresPeriod" x-cloak class="flex items-center gap-2">
                        <input type="date" x-model.lazy="from" max="{{ today()->toDateString() }}" class="field tabular h-10 w-40" aria-label="From">
                        <span class="text-sm text-zinc-400">to</span>
                        <input type="date" x-model.lazy="to" max="{{ today()->toDateString() }}" class="field tabular h-10 w-40" aria-label="To">
                    </div>
                    <div x-show="report === 'sales'" class="flex h-10 items-center rounded-(--radius-control) bg-zinc-100 p-1 text-sm dark:bg-zinc-800" role="radiogroup" aria-label="Group by">
                        @foreach (['day' => 'Daily', 'week' => 'Weekly', 'month' => 'Monthly'] as $value => $label)
                            <button type="button" role="radio" x-bind:aria-checked="groupBy === '{{ $value }}'" x-on:click="groupBy = '{{ $value }}'" x-bind:class="groupBy === '{{ $value }}' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400'" class="h-full rounded-lg px-3 font-medium transition">{{ $label }}</button>
                        @endforeach
                    </div>
                    <div x-show="report === 'best'" x-cloak class="flex h-10 items-center rounded-(--radius-control) bg-zinc-100 p-1 text-sm dark:bg-zinc-800" role="radiogroup" aria-label="Rank by">
                        @foreach (['units' => 'Units', 'revenue' => 'Revenue', 'profit' => 'Profit'] as $value => $label)
                            <button type="button" role="radio" x-bind:aria-checked="rankBy === '{{ $value }}'" x-on:click="rankBy = '{{ $value }}'" x-bind:class="rankBy === '{{ $value }}' ? 'bg-white text-zinc-950 shadow-sm dark:bg-zinc-700 dark:text-white' : 'text-zinc-500 hover:text-zinc-800 dark:text-zinc-400'" class="h-full rounded-lg px-3 font-medium transition">{{ $label }}</button>
                        @endforeach
                    </div>
                    <p class="tabular text-sm text-zinc-500 sm:ml-auto dark:text-zinc-400" x-text="rangeLabel"></p>
                </div>

                @include('pages.reports.body')
            </div>
        </div>
    </div>
</x-layouts.app>
