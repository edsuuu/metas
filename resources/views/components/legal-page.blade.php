@props(['title', 'intro', 'sections'])

@php
    $documents = [
        'legal.terms.index' => 'Termos de Uso',
        'legal.terms.intro' => 'Introdução detalhada',
        'legal.privacy' => 'Coleta de dados',
        'legal.terms.security' => 'Segurança',
        'legal.terms.responsibilities' => 'Responsabilidades',
    ];
@endphp

<div class="shell grid gap-8 py-8 md:py-14 lg:grid-cols-12 lg:gap-10">
    <article class="lg:col-span-8 xl:col-span-9">
        <h1 class="page-title">{{ $title }}</h1>
        <p class="mt-3 mb-10 max-w-[60ch] text-lg text-muted">{{ $intro }}</p>

        <div class="prose-legal">
            {{ $slot }}
        </div>

        <p class="mt-12 max-w-[70ch] rounded-xl bg-primary-soft p-5">
            Ficou com dúvida sobre este documento?
            <a href="{{ route('support.index') }}" class="link">Fale com o suporte</a>
        </p>
    </article>

    <aside class="lg:order-first lg:col-span-4 xl:col-span-3">
        <div class="space-y-6 lg:sticky lg:top-24">
            <nav aria-label="Documentos">
                <ul class="card overflow-hidden py-2">
                    @foreach ($documents as $route => $label)
                        <li>
                            <a href="{{ route($route) }}" class="menu-item aria-[current=page]:bg-ink aria-[current=page]:text-white"
                                @if (url()->current() === route($route)) aria-current="page" @endif>{{ $label }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>
            <nav aria-labelledby="page-topics" class="hidden lg:block">
                <h2 id="page-topics" class="text-base font-bold">Nesta página</h2>
                <ul class="mt-1">
                    @foreach ($sections as $id => $label)
                        <li><a href="#{{ $id }}" class="flex min-h-11 items-center text-muted hover:text-ink hover:underline">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>
        </div>
    </aside>
</div>
