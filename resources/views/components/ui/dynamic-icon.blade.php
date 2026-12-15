{{--
    Shows one of several icons chosen by an Alpine expression, for use inside
    x-for templates. Usage: <x-ui.dynamic-icon expr="p.icon" :names="['trophy', 'zap']" />
--}}
@props(['expr', 'names'])

@foreach ($names as $name)
    <x-icon :name="$name" x-show="({{ $expr }}) === '{{ $name }}'" {{ $attributes }} />
@endforeach
