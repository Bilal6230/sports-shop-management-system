{{--
    Main application layout: sidebar, top bar, command palette and toasts.
    Pages pass `fullBleed` to use the whole viewport (the POS does).
--}}
@props(['title' => null, 'fullBleed' => false])

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    @include('layouts.partials.head', ['title' => $title])
</head>
<body
    class="h-full"
    x-data
    x-init="@if (session('toast')) $nextTick(() => $store.toasts.push(@js(session('toast')))) @endif"
    @can('pos.sell') x-on:keydown.window.f1.prevent="window.location.href = @js(route('pos'))" @endcan
>
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[80] focus:rounded-lg focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:shadow-lg">Skip to content</a>

    {{-- Mobile backdrop --}}
    <div x-show="$store.sidebar.mobileOpen" x-cloak x-transition.opacity x-on:click="$store.sidebar.mobileOpen = false" class="fixed inset-0 z-30 bg-zinc-950/40 backdrop-blur-[2px] lg:hidden"></div>

    @include('layouts.partials.sidebar')

    <div x-bind:class="$store.sidebar.collapsed ? 'lg:pl-[76px]' : 'lg:pl-64'" class="flex min-h-full flex-col transition-[padding] duration-200">
        @include('layouts.partials.topbar')

        <main id="main" @class(['flex-1', 'px-4 py-6 sm:px-6 lg:px-8 lg:py-8' => ! $fullBleed])>
            {{ $slot }}
        </main>
    </div>

    @include('layouts.partials.palette')
    @include('layouts.partials.toaster')
    @stack('print')
</body>
</html>
