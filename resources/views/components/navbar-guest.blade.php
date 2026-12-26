@php
    $links = [
        ['Planos', route('pricing'), request()->routeIs('pricing')],
        ['Blog', route('blog'), request()->routeIs('blog')],
        ['Contato', route('support.index'), request()->routeIs('support.*')],
    ];
@endphp

<header x-data="{ menuOpen: false }" x-on:keydown.escape="menuOpen = false; $refs.menu.focus()"
    class="sticky top-0 z-40 border-b border-line bg-surface">
    <div class="shell flex min-h-16 flex-wrap items-center justify-between gap-x-8 md:flex-nowrap">
        <a href="{{ route('home') }}" class="flex min-h-16 shrink-0 items-center gap-2 text-xl font-extrabold tracking-tight"
            wire:navigate>
            <img src="{{ asset('favicon.svg') }}" alt="" class="size-8">
            Everest
        </a>

        <button type="button" x-ref="menu" x-on:click="menuOpen = !menuOpen" :aria-expanded="menuOpen"
            aria-expanded="false" aria-controls="menu" aria-label="Menu" class="btn btn-quiet btn-icon -mr-2 md:hidden">
            <span class="icon" aria-hidden="true" x-text="menuOpen ? 'close' : 'menu'">menu</span>
        </button>

        {{-- No celular abre pelo botão; a partir de 768 px fica sempre no topo. --}}
        <div id="menu" class="hidden w-full flex-col gap-2 pb-4 md:flex md:flex-row md:items-center md:justify-between md:pb-0"
            :class="menuOpen && 'max-md:flex!'">
            <nav aria-label="Principal" class="flex flex-col md:flex-row md:gap-7">
                @foreach ($links as [$label, $url, $isActive])
                    <a href="{{ $url }}" @if ($isActive) aria-current="page" @endif class="nav-link"
                        wire:navigate>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="flex flex-col gap-2 md:flex-row">
                @auth
                    @hasanyrole('Administrador|Suporte')
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-quiet" wire:navigate>Painel admin</a>
                    @endhasanyrole
                    <livewire:auth.logout class="btn btn-quiet w-full md:w-auto" />
                    <a href="{{ route('dashboard') }}" class="btn btn-primary" wire:navigate>Ir para o app</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-secondary" wire:navigate>Entrar</a>
                    <a href="{{ route('register') }}" class="btn btn-primary" wire:navigate>Criar conta</a>
                @endauth
            </div>
        </div>
    </div>
</header>
