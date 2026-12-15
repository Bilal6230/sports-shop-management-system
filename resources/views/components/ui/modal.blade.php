{{--
    Accessible modal driven by an Alpine boolean in the parent scope.
    Usage: <x-ui.modal show="payOpen" title="Take payment"> ... </x-ui.modal>
--}}
@props(['show', 'title', 'titleText' => null, 'description' => null, 'width' => 'max-w-lg'])

<template x-teleport="body">
    <div
        x-show="{{ $show }}"
        x-cloak
        x-on:keydown.escape.window="{{ $show }} = false"
        class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-6"
        role="dialog"
        aria-modal="true"
        aria-label="{{ $title }}"
    >
        <div
            x-show="{{ $show }}"
            x-transition.opacity.duration.150ms
            x-on:click="{{ $show }} = false"
            class="absolute inset-0 bg-zinc-950/50 backdrop-blur-[2px]"
        ></div>

        <div
            x-show="{{ $show }}"
            x-trap.noscroll.noautofocus="{{ $show }}"
            x-effect="if ({{ $show }}) $nextTick(() => ($el.querySelector('[data-autofocus]') ?? $el.querySelector('input:not([type=checkbox]):not([type=hidden]), select, textarea, button[type=submit]'))?.focus())"
            x-transition:enter="transition duration-200 ease-out"
            x-transition:enter-start="translate-y-4 opacity-0 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
            x-transition:leave="transition duration-150 ease-in"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0 sm:scale-95"
            {{ $attributes->merge(['class' => "relative w-full {$width} rounded-t-2xl bg-white shadow-(--shadow-pop) ring-1 ring-zinc-900/5 sm:rounded-2xl dark:bg-zinc-900 dark:ring-white/10"]) }}
        >
            <div class="flex items-start justify-between gap-4 border-b border-zinc-100 px-6 py-4 dark:border-zinc-800">
                <div>
                    <h2 class="text-base font-semibold text-zinc-950 dark:text-white" @if ($titleText) x-text="{{ $titleText }}" @endif>{{ $title }}</h2>
                    @if ($description)
                        <p class="mt-0.5 text-sm text-zinc-500 dark:text-zinc-400">{{ $description }}</p>
                    @endif
                </div>
                <button type="button" x-on:click="{{ $show }} = false" class="-mr-2 grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200" aria-label="Close">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
            {{ $slot }}
        </div>
    </div>
</template>
