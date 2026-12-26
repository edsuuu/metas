<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

@include('layouts._head')

<body class="flex min-h-dvh flex-col bg-paper font-sans text-base text-ink antialiased">
    <a href="#conteudo" class="btn btn-dark sr-only z-[120] focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:px-5 focus:py-2">Pular para o conteúdo</a>
    <x-navbar-guest />

    <main id="conteudo" tabindex="-1" class="grid flex-1 outline-none lg:grid-cols-2">
        <div class="contours on-ink hidden bg-ink text-white lg:flex lg:flex-col lg:justify-between">
            <p class="max-w-xl p-12 text-[2.5rem] leading-tight font-extrabold tracking-tight">
                Toda subida é feita de trechos curtos.
            </p>
            <div class="altitude h-72 bg-white/10" aria-hidden="true">
                <div class="w-1/2 bg-primary"></div>
            </div>
        </div>

        <div class="flex items-center justify-center px-4 py-10 md:py-16">
            <div class="card w-full max-w-lg p-6 sm:p-10">
                {{ $slot }}
            </div>
        </div>
    </main>

    <x-footer />
    <x-toast />
    @livewireScripts
</body>

</html>
