@php
    $paletteItems = collect(config('shop.navigation'))
        ->flatMap(fn ($items, $group) => collect($items)->filter(fn ($item) => $item['permission'] === null || auth()->user()->can($item['permission']))->map(fn ($item) => [
            'label' => $item['label'], 'group' => 'Pages', 'icon' => $item['icon'], 'url' => route($item['route']), 'keywords' => $group,
        ]))
        ->concat((auth()->user()->can('pos.sell') ? \App\Models\Product::with(['category', 'brand', 'sizes'])->where('is_active', true)->whereHas('sizes')->orderBy('id')->get() : collect())->map(fn ($p) => [
            'label' => $p->name, 'group' => 'Products', 'icon' => 'package', 'url' => route('pos', ['search' => $p->code]),
            'keywords' => "{$p->code} {$p->sizes->pluck('barcode')->join(' ')} {$p->brand?->name} {$p->category->name}", 'meta' => rs($p->retail_price),
        ]))
        ->values();
@endphp

<div
    x-init="$store.palette.items = @js($paletteItems)"
    x-on:keydown.window.ctrl.k.prevent="$store.palette.show()"
    x-on:keydown.window.meta.k.prevent="$store.palette.show()"
>
    <template x-teleport="body">
        <div x-show="$store.palette.open" x-cloak class="fixed inset-0 z-[70] flex items-start justify-center p-4 pt-[12vh]" role="dialog" aria-modal="true" aria-label="Command palette" x-on:keydown.escape="$store.palette.open = false">
            <div x-show="$store.palette.open" x-transition.opacity.duration.150ms class="absolute inset-0 bg-zinc-950/40 backdrop-blur-[2px]" x-on:click="$store.palette.open = false"></div>
            <div
                x-show="$store.palette.open"
                x-trap.noscroll="$store.palette.open"
                x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100"
                class="relative w-full max-w-xl overflow-hidden rounded-2xl bg-white shadow-(--shadow-pop) ring-1 ring-zinc-900/5 dark:bg-zinc-900 dark:ring-white/10"
            >
                <div class="flex items-center gap-3 border-b border-zinc-100 px-4 dark:border-zinc-800">
                    <x-icon name="search" class="size-5 text-zinc-400" />
                    <input
                        type="text"
                        x-model="$store.palette.query"
                        x-on:input="$store.palette.active = 0"
                        x-on:keydown.arrow-down.prevent="$store.palette.move(1)"
                        x-on:keydown.arrow-up.prevent="$store.palette.move(-1)"
                        x-on:keydown.enter.prevent="$store.palette.go()"
                        placeholder="Jump to a page, or find a product by name, code or barcode"
                        class="h-14 flex-1 bg-transparent text-[15px] text-zinc-900 placeholder:text-zinc-400 focus:outline-none dark:text-white"
                        aria-label="Search"
                    >
                    <x-ui.kbd>Esc</x-ui.kbd>
                </div>
                <ul class="scrollbar-thin max-h-[22rem] overflow-y-auto p-2" role="listbox">
                    <template x-for="(item, index) in $store.palette.results" :key="item.url + item.label">
                        <li
                            role="option"
                            x-bind:aria-selected="index === $store.palette.active"
                            x-on:mouseenter="$store.palette.active = index"
                            x-on:click="$store.palette.go(item)"
                            x-bind:class="index === $store.palette.active ? 'bg-brand-50 text-brand-900 dark:bg-brand-500/10 dark:text-brand-200' : 'text-zinc-700 dark:text-zinc-300'"
                            class="flex cursor-pointer items-center gap-3 rounded-xl px-3 py-2.5 text-sm"
                        >
                            <span class="grid size-8 place-items-center rounded-lg bg-zinc-100 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-400">
                                <template x-if="item.group === 'Pages'"><x-icon name="arrow-right" /></template>
                                <template x-if="item.group === 'Products'"><x-icon name="package" /></template>
                            </span>
                            <span class="flex-1 truncate font-medium" x-text="item.label"></span>
                            <span class="tabular text-xs text-zinc-400" x-text="item.meta ?? item.group"></span>
                            <x-icon name="corner-down-left" class="size-3.5 text-zinc-400" x-show="index === $store.palette.active" />
                        </li>
                    </template>
                    <li x-show="! $store.palette.results.length" class="px-3 py-10 text-center text-sm text-zinc-500">
                        No pages or products match “<span x-text="$store.palette.query"></span>”.
                    </li>
                </ul>
                <div class="flex items-center gap-4 border-t border-zinc-100 px-4 py-2.5 text-xs text-zinc-500 dark:border-zinc-800">
                    <span class="flex items-center gap-1.5"><x-ui.kbd>↑</x-ui.kbd><x-ui.kbd>↓</x-ui.kbd> Navigate</span>
                    <span class="flex items-center gap-1.5"><x-ui.kbd>↵</x-ui.kbd> Open</span>
                    <span class="ml-auto">Type a product code to sell it</span>
                </div>
            </div>
        </div>
    </template>
</div>
