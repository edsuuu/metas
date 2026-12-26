<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

@include('layouts._head')

<body class="min-h-dvh bg-paper font-sans text-base text-ink antialiased" x-data="{ sidebarOpen: false }"
    x-on:keydown.escape.window="sidebarOpen = false">
    <a href="#conteudo" class="btn btn-dark sr-only z-[120] focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:px-5 focus:py-2">Pular para o conteúdo</a>
    <div x-show="sidebarOpen" x-on:click="sidebarOpen = false" x-transition.opacity.duration.150ms
        class="fixed inset-0 z-40 bg-ink/60 lg:hidden" style="display: none;"></div>

    <x-admin-sidebar />

    <div class="lg:ml-64">
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-line bg-surface px-4 lg:hidden">
            <span class="flex items-center gap-2 text-xl font-extrabold tracking-tight">
                <img src="{{ asset('favicon.svg') }}" alt="" class="size-8">
                Admin
            </span>
            <button type="button" x-on:click="sidebarOpen = true" :aria-expanded="sidebarOpen" aria-expanded="false"
                aria-controls="admin-menu" aria-label="Abrir menu" class="btn btn-quiet btn-icon">
                <span class="icon" aria-hidden="true">menu</span>
            </button>
        </header>

        <main id="conteudo" tabindex="-1" class="mx-auto max-w-[90rem] px-4 py-6 outline-none md:px-8 md:py-10">
            {{ $slot }}
        </main>
    </div>

    <x-toast />
    @livewireScripts
</body>

</html>
