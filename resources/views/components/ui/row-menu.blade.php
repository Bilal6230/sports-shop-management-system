{{--
    The "…" actions menu on a table row. Items close it with `open = false`.
    Usage: <x-ui.row-menu label="'Actions for ' + s.name"> buttons </x-ui.row-menu>
--}}
@props(['label', 'width' => 'w-44'])

<div {{ $attributes->merge(['class' => 'inline-block']) }} x-data="rowMenu" x-on:keydown.escape="onEscape()" x-on:scroll.window.capture="close()" x-on:resize.window="close()">
    <button type="button" x-ref="button" x-on:click="toggle()" class="grid size-8 place-items-center rounded-lg text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200" x-bind:aria-label="{{ $label }}" x-bind:aria-expanded="open"><x-icon name="ellipsis" /></button>
    <template x-teleport="body">
        <div x-ref="menu" x-show="open" x-cloak x-transition.opacity.duration.100ms x-bind:style="position"
            x-on:click.outside="onClickOutside($event)" x-on:keydown.escape="onEscape()" x-on:focusout="onFocusOut($event)"
            class="fixed z-40 {{ $width }} rounded-xl bg-white p-1.5 text-left text-zinc-900 shadow-(--shadow-pop) ring-1 ring-zinc-900/5 dark:bg-zinc-900 dark:text-zinc-100 dark:ring-white/10">
            {{ $slot }}
        </div>
    </template>
</div>
