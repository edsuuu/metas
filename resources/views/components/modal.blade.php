{{-- Quem chama liga a abertura com wire:model e dá o título com aria-labelledby. --}}
<div x-data="{
    show: false,
    trigger: null,
    focusables() {
        // All focusable element types...
        let selector = 'a, button, input:not([type=\'hidden\']), textarea, select, details, [tabindex]:not([tabindex=\'-1\'])'
        return [...$el.querySelectorAll(selector)]
            // All non-disabled elements...
            .filter(el => !el.hasAttribute('disabled'))
    },
    firstFocusable() { return this.focusables()[0] },
    lastFocusable() { return this.focusables().slice(-1)[0] },
    nextFocusable() { return this.focusables()[this.nextFocusableIndex()] || this.firstFocusable() },
    prevFocusable() { return this.focusables()[this.prevFocusableIndex()] || this.lastFocusable() },
    nextFocusableIndex() { return (this.focusables().indexOf(document.activeElement) + 1) % (this.focusables().length + 1) },
    prevFocusableIndex() { return Math.max(0, (this.focusables().indexOf(document.activeElement) - 1) % (this.focusables().length + 1)) },
}" x-init="$watch('show', value => {
    if (value) {
        trigger = document.activeElement;
        document.body.classList.add('overflow-y-hidden');
        setTimeout(() => firstFocusable()?.focus(), 100);
    } else {
        document.body.classList.remove('overflow-y-hidden');
        trigger?.focus();
    }
})" x-modelable="show" role="dialog" aria-modal="true"
    x-on:close.stop="show = false" x-on:keydown.escape.window="show = false"
    x-on:keydown.tab.prevent="$event.shiftKey ? prevFocusable().focus() : nextFocusable().focus()" x-show="show"
    x-transition.opacity.duration.200ms style="display: none;"
    {{ $attributes->class('fixed inset-0 z-[60] overflow-y-auto bg-ink/60') }}>
    <div class="flex min-h-full items-end justify-center p-4 sm:items-center" x-on:click.self="show = false">
        <div class="w-full max-w-lg rounded-xl bg-surface p-6 shadow-xl">
            {{ $slot }}
        </div>
    </div>
</div>
