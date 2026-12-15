@props([
    'variant' => 'primary',
    'size' => 'md',
    'icon' => null,
    'iconRight' => null,
    'href' => null,
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 font-medium whitespace-nowrap transition select-none disabled:pointer-events-none disabled:opacity-50 active:translate-y-px';

    $sizes = [
        'sm' => 'h-8 rounded-lg px-3 text-xs',
        'md' => 'h-10 rounded-(--radius-control) px-4 text-sm',
        'lg' => 'h-12 rounded-xl px-5 text-base',
        'icon' => 'size-9 rounded-(--radius-control)',
    ];

    $variants = [
        'primary' => 'bg-brand-600 text-white shadow-sm shadow-brand-900/20 hover:bg-brand-700 dark:bg-brand-500 dark:text-brand-950 dark:hover:bg-brand-400',
        'secondary' => 'border border-zinc-300 bg-white text-zinc-800 shadow-xs hover:bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100 dark:hover:bg-zinc-800',
        'ghost' => 'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100',
        'danger' => 'bg-red-600 text-white shadow-sm hover:bg-red-700 dark:bg-red-500 dark:hover:bg-red-400',
        'soft' => 'bg-brand-50 text-brand-700 hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-300 dark:hover:bg-brand-500/20',
    ];

    $classes = "{$base} {$sizes[$size]} {$variants[$variant]}";
    $iconSize = $size === 'lg' ? 'size-5' : 'size-4';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon) <x-icon :name="$icon" :class="$iconSize" /> @endif
        {{ $slot }}
        @if ($iconRight) <x-icon :name="$iconRight" :class="$iconSize" /> @endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon) <x-icon :name="$icon" :class="$iconSize" /> @endif
        {{ $slot }}
        @if ($iconRight) <x-icon :name="$iconRight" :class="$iconSize" /> @endif
    </button>
@endif
