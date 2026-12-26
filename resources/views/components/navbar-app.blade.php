@php
    $user = auth()->user();
    $profileUrl = route('social.profile', $user->nickname ?: $user->id);
    $links = [
        ['Início', 'home', route('dashboard'), request()->routeIs('dashboard')],
        ['Metas', 'flag', route('goals.index'), request()->routeIs('goals.*')],
        ['Social', 'forum', route('social.feed'), request()->routeIs('social.feed')],
        ['Explorar', 'explore', route('social.index'), request()->routeIs('social.index')],
        ['Perfil', 'person', $profileUrl, request()->routeIs('profile.edit') || url()->current() === $profileUrl || url()->current() === route('social.profile')],
    ];
@endphp

<header class="sticky top-0 z-40 border-b border-line bg-surface">
    <div class="shell flex h-16 items-center justify-between gap-4">
        <a href="{{ route('dashboard') }}" class="flex min-h-11 items-center gap-2 text-xl font-extrabold tracking-tight"
            wire:navigate>
            <img src="{{ asset('favicon.svg') }}" alt="" class="size-8">
            Everest
        </a>

        {{-- A mesma lista: barra fixa embaixo no celular, menu do topo a partir de 768 px. --}}
        <nav aria-label="Principal"
            class="fixed inset-x-0 bottom-0 grid grid-cols-5 border-t border-line bg-surface md:static md:flex md:gap-6 md:border-0 lg:gap-9">
            @foreach ($links as [$label, $icon, $url, $isActive])
                <a href="{{ $url }}" @if ($isActive) aria-current="page" @endif wire:navigate
                    class="flex min-h-16 flex-col items-center justify-center gap-0.5 border-t-2 border-transparent text-xs font-bold text-muted transition-colors hover:text-ink aria-[current=page]:border-ink aria-[current=page]:text-ink md:border-t-0 md:border-b-2 md:px-1 md:text-base">
                    <span @class(['icon md:hidden!', 'icon-fill' => $isActive]) aria-hidden="true">{{ $icon }}</span>
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <div class="flex items-center gap-2">
            <p @class([
                'tag min-h-9 text-sm',
                'bg-streak-soft text-streak' => $user->streak > 0,
                'bg-paper text-muted' => $user->streak === 0,
            ])>
                <span class="icon icon-fill text-xl" aria-hidden="true">local_fire_department</span>
                {{ $user->streak }} {{ $user->streak === 1 ? 'dia' : 'dias' }}
                <span class="sr-only">de ofensiva</span>
            </p>

            <x-dropdown label="Menu da conta" trigger-class="flex size-11 items-center justify-center rounded-full">
                <x-slot:trigger>
                    <x-avatar :user="$user" class="size-10 text-lg" />
                </x-slot:trigger>

                <div class="border-b border-line px-4 pt-1 pb-3">
                    <p class="truncate text-base font-bold">{{ $user->name }}</p>
                    <p class="truncate text-sm text-muted">{{ $user->email }}</p>
                </div>
                <a href="{{ $profileUrl }}" class="menu-item" wire:navigate>Meu perfil</a>
                <a href="{{ route('profile.edit') }}" class="menu-item" wire:navigate>Editar perfil</a>
                <a href="{{ route('support.index') }}" class="menu-item" wire:navigate>Ajuda</a>
                @hasanyrole('Administrador|Suporte')
                    <a href="{{ route('admin.dashboard') }}" class="menu-item" wire:navigate>Painel admin</a>
                @endhasanyrole
                <livewire:auth.logout class="menu-item border-t border-line text-danger" />
            </x-dropdown>
        </div>
    </div>
</header>
