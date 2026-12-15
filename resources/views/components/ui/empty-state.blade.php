@props(['icon' => 'package-x', 'title', 'description' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <div class="relative">
        <div class="absolute inset-0 -m-3 rounded-full bg-brand-500/10 blur-xl"></div>
        <span class="relative grid size-14 place-items-center rounded-2xl border border-zinc-200 bg-white text-zinc-500 shadow-(--shadow-card) dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-400">
            <x-icon :name="$icon" class="size-6" />
        </span>
    </div>
    <h3 class="mt-5 text-base font-semibold text-zinc-900 dark:text-white">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1.5 max-w-sm text-sm text-zinc-500 dark:text-zinc-400">{{ $description }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-5 flex items-center gap-2">{{ $slot }}</div>
    @endif
</div>
