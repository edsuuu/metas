{{-- Pessoa nas listas de Explorar. --}}
<a href="{{ route('social.profile', $person->nickname ?: $person->id) }}" wire:navigate
    class="flex min-h-12 min-w-0 items-center gap-3">
    <x-avatar :user="$person" class="size-12 text-lg" />
    <span class="min-w-0">
        <span class="block font-bold hover:underline">{{ $person->name }}</span>
        @if ($detail)
            <span class="block text-sm text-muted">{{ $detail }}</span>
        @endif
    </span>
</a>
