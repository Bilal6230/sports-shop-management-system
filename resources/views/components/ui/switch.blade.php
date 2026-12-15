{{--
    On/off switch bound to an Alpine expression.
    Usage: <x-ui.switch model="form.is_active" label="Active" />
--}}
@props(['model', 'label', 'disabled' => null])

<button type="button" role="switch" aria-label="{{ $label }}"
    x-bind:aria-checked="!! ({{ $model }})"
    x-on:click="{{ $disabled ? "if (! ({$disabled})) " : '' }}{{ $model }} = ! {{ $model }}"
    @if ($disabled) x-bind:disabled="{{ $disabled }}" @endif
    x-bind:class="({{ $model }}) ? 'bg-brand-600 dark:bg-brand-500' : 'bg-zinc-300 dark:bg-zinc-600'"
    {{ $attributes->merge(['class' => 'relative h-6 w-11 shrink-0 rounded-full transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 disabled:cursor-not-allowed disabled:opacity-60']) }}>
    <span x-bind:class="({{ $model }}) ? 'translate-x-5' : 'translate-x-0.5'" class="absolute top-0.5 left-0 size-5 rounded-full bg-white shadow transition"></span>
</button>
