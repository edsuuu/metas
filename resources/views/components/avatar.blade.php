@props(['user'])

{{-- Decorativo: o nome sempre aparece ao lado, ou no rótulo do link. --}}
<span aria-hidden="true"
    {{ $attributes->class('flex shrink-0 items-center justify-center overflow-hidden rounded-full border border-line bg-primary font-extrabold text-ink uppercase') }}>
    @if ($user->avatar_url)
        <img src="{{ $user->avatar_url }}" alt="" class="size-full object-cover">
    @else
        {{ mb_substr($user->name, 0, 1) }}
    @endif
</span>
