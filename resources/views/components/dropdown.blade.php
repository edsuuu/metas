@props(['label', 'triggerClass' => 'btn btn-quiet btn-icon'])

<div class="relative" x-data="{ open: false }" x-on:click.outside="open = false"
    x-on:keydown.escape="if (open) { open = false; $refs.trigger.focus() }">
    <button type="button" x-ref="trigger" x-on:click="open = !open" :aria-expanded="open" aria-expanded="false"
        aria-label="{{ $label }}" class="{{ $triggerClass }}">
        {{ $trigger }}
    </button>

    <div x-show="open" x-transition.opacity.duration.150ms x-on:click="open = false"
        class="absolute right-0 z-30 mt-2 w-64 overflow-hidden rounded-xl border border-line bg-surface py-2 text-ink shadow-lg"
        style="display: none;">
        {{ $slot }}
    </div>
</div>
