@props(['value'])

<label {{ $attributes->class('mb-2 block text-base font-bold') }}>
    {{ $value ?? $slot }}
</label>
