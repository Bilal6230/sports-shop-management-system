{{-- A settings section card with a heading. --}}
@props(['title', 'description' => null])

<section {{ $attributes->merge(['class' => 'card overflow-hidden']) }}>
    <header class="border-b border-zinc-100 px-6 py-4 dark:border-zinc-800">
        <h2 class="text-base font-semibold text-zinc-950 dark:text-white">{{ $title }}</h2>
        @if ($description)
            <p class="mt-0.5 text-sm text-zinc-500 dark:text-zinc-400">{{ $description }}</p>
        @endif
    </header>
    <div class="divide-y divide-zinc-100 dark:divide-zinc-800">{{ $slot }}</div>
</section>
