@props([
    'label' => null,
    'name',
    'icon' => null,
    'hint' => null,
    'type' => 'text',
])

@php
    $id = $attributes->get('id', $name);
    $error = $errors->first($name);
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">{{ $label }}</label>
    @endif
    <div class="relative">
        @if ($icon)
            <x-icon :name="$icon" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-zinc-400" />
        @endif
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
            {{ $attributes->except('id')->class([
                'field',
                'pl-9' => $icon,
                'border-red-400 focus:border-red-500 focus:ring-red-500/15 dark:border-red-500/60' => $error,
            ]) }}
        >
        {{ $slot }}
    </div>
    @if ($error)
        <p id="{{ $id }}-error" class="flex items-center gap-1.5 text-xs font-medium text-red-600 dark:text-red-400">
            <x-icon name="info" class="size-3.5" /> {{ $error }}
        </p>
    @elseif ($hint)
        <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $hint }}</p>
    @endif
</div>
