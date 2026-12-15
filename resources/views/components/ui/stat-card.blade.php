@props([
    'label',
    'value',
    'icon',
    'change' => null,
    'changeLabel' => 'vs yesterday',
    'invert' => false,
    'hint' => null,
])

@php
    $up = $change !== null && $change >= 0;
    $good = $invert ? ! $up : $up;
@endphp

<div {{ $attributes->merge(['class' => 'card p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">{{ $label }}</p>
        <span class="grid size-9 place-items-center rounded-xl bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
            <x-icon :name="$icon" class="size-[18px]" />
        </span>
    </div>
    <p class="tabular mt-2 text-[28px] leading-9 font-semibold tracking-tight text-zinc-950 dark:text-white">{{ $value }}</p>
    <div class="mt-2 flex items-center gap-2 text-xs">
        @if ($change !== null)
            <span @class([
                'inline-flex items-center gap-0.5 rounded-md px-1.5 py-0.5 font-semibold tabular',
                'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' => $good,
                'bg-red-50 text-red-700 dark:bg-red-500/10 dark:text-red-300' => ! $good,
            ])>
                <x-icon :name="$up ? 'arrow-up-right' : 'arrow-down-right'" class="size-3.5" />
                {{ number_format(abs($change), 1) }}%
            </span>
            <span class="text-zinc-500 dark:text-zinc-400">{{ $changeLabel }}</span>
        @elseif ($hint)
            <span class="text-zinc-500 dark:text-zinc-400">{{ $hint }}</span>
        @endif
    </div>
</div>
