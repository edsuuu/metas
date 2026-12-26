@props(['active', 'icon'])

<a wire:navigate @if ($active) aria-current="page" @endif
    {{ $attributes->class(['flex min-h-11 items-center gap-3 rounded-xl px-4 text-base font-bold transition-colors', 'bg-ink text-white' => $active, 'text-muted hover:bg-paper hover:text-ink' => !$active]) }}>
    <span class="icon" aria-hidden="true">{{ $icon }}</span>
    {{ $slot }}
</a>
