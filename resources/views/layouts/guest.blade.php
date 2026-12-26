<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

@include('layouts._head')

<body class="flex min-h-dvh flex-col bg-paper font-sans text-base text-ink antialiased">
    <a href="#conteudo" class="btn btn-dark sr-only z-[120] focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:px-5 focus:py-2">Pular para o conteúdo</a>
    <x-navbar-guest />

    <main id="conteudo" tabindex="-1" class="flex-1 outline-none">
        {{ $slot }}
    </main>

    <x-footer />
    <x-toast />
    @livewireScripts
</body>

</html>
