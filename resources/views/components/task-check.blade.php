@props(['checked' => false])

<button type="button" role="checkbox" aria-checked="{{ $checked ? 'true' : 'false' }}"
    {{ $attributes->class('task-check') }}>
    <span class="icon" aria-hidden="true">check</span>
    <span class="min-w-0 flex-1">{{ $slot }}</span>
</button>
