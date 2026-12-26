<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

@include('layouts._head')

<body class="min-h-dvh bg-paper pb-20 font-sans text-base text-ink antialiased md:pb-0">
    <a href="#conteudo" class="btn btn-dark sr-only z-[120] focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:px-5 focus:py-2">Pular para o conteúdo</a>
    <x-navbar-app />

    <main id="conteudo" tabindex="-1" class="shell py-6 outline-none md:py-10">
        {{ $slot }}
    </main>

    <x-toast />
    @livewireScripts
</body>

</html>
