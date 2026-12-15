{{-- One labelled row in a settings card. --}}
@props(['label', 'for' => null, 'hint' => null, 'error' => null])

<div {{ $attributes->merge(['class' => 'grid gap-2 px-6 py-5 sm:grid-cols-[220px_minmax(0,1fr)] sm:gap-6']) }}>
    <div>
        @if ($for)
            <label for="{{ $for }}" class="text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ $label }}</label>
        @else
            <p class="text-sm font-medium text-zinc-800 dark:text-zinc-200">{{ $label }}</p>
        @endif
        @if ($hint)
            <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">{{ $hint }}</p>
        @endif
    </div>
    <div class="min-w-0">
        {{ $slot }}
        @if ($error)
            <p x-show="errors.{{ $error }}" x-text="errors.{{ $error }}" x-cloak class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400"></p>
        @endif
    </div>
</div>
