<div>
    {{-- O exemplo do cartão move a montanha: cada tarefa marcada faz a altitude subir. --}}
    <section class="contours overflow-hidden" x-data="{
        done: [true, true, false, false],
        get progress() { return this.done.filter(Boolean).length / this.done.length * 100 },
    }">
        <div class="shell pt-6 md:pt-8">
            <p class="flex min-h-11 items-center justify-center gap-2 rounded-xl border border-ink bg-highlight px-4 py-2 text-center font-bold">
                <span class="icon" aria-hidden="true">rocket_launch</span>
                Gestão de metas reimaginada
            </p>
        </div>

        <div class="shell grid items-center gap-10 py-10 md:py-14 lg:grid-cols-12 lg:gap-12">
            <div class="lg:col-span-7">
                <h1 class="text-[2.5rem] leading-[1.05] font-extrabold tracking-tight md:text-[3.5rem] xl:text-[4.5rem]">
                    Conquiste seus maiores objetivos, um passo de cada vez
                </h1>
                <p class="mt-5 max-w-[52ch] text-lg text-muted lg:text-xl">
                    Divida a meta em micro-tarefas, confirme sua ofensiva todo dia e suba de nível junto com seus amigos.
                </p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-primary min-h-14 px-7 text-lg" wire:navigate>Ir para o app</a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-primary min-h-14 px-7 text-lg" wire:navigate>Criar conta grátis</a>
                    @endauth
                    <a href="#como-funciona" class="btn btn-secondary min-h-14 px-7 text-lg">Como funciona</a>
                </div>
            </div>

            <div class="card p-5 shadow-xl sm:p-6 lg:col-span-5">
                <div class="flex items-start justify-between gap-4">
                    <h2 class="text-xl leading-snug font-extrabold">Correr 5 km sem parar</h2>
                    <span class="tag bg-highlight">Exemplo</span>
                </div>
                <p class="mt-1 mb-3 text-muted">Marque uma tarefa e veja a montanha.</p>
                <div class="-mx-2">
                    @foreach (['Caminhar 30 minutos', 'Alternar corrida e caminhada', 'Correr 2 km', 'Correr 5 km'] as $index => $task)
                        <x-task-check :checked="$index < 2" x-on:click="done[{{ $index }}] = !done[{{ $index }}]"
                            ::aria-checked="done[{{ $index }}].toString()">{{ $task }}</x-task-check>
                    @endforeach
                </div>
                <p class="mt-3 flex items-baseline gap-2 border-t border-line pt-4">
                    <span class="text-[2rem] leading-none font-extrabold tabular-nums" x-text="progress + '%'">50%</span>
                    <span class="text-muted">do caminho</span>
                </p>
            </div>
        </div>

        <div class="altitude h-32 md:h-48 lg:h-64" aria-hidden="true">
            <div class="bg-primary" style="width: 50%" :style="{ width: progress + '%' }"></div>
        </div>
    </section>

    <section id="como-funciona" class="scroll-mt-16 bg-surface">
        <div class="shell py-14 md:py-20 lg:py-24">
            <h2 class="max-w-[18ch] text-[2rem] leading-tight font-extrabold tracking-tight md:text-[3rem]">Como funciona</h2>

            <div class="mt-8 divide-y divide-line border-y border-line md:mt-12">
                @foreach ([
                    ['checklist', 'text-primary-ink', 'Micro-tarefas', 'Quebre a meta em tarefas pequenas. A porcentagem sobe a cada uma que você marca.'],
                    ['local_fire_department', 'text-streak', 'Ofensiva diária', 'Para hábitos: confirme uma vez por dia e conte os dias seguidos. Se esquecer um dia, a contagem recomeça.'],
                    ['trending_up', 'text-primary-ink', 'XP e níveis', 'Cada ofensiva confirmada vale 12 XP, mais 1% por dia seguido. Concluir uma meta com prazo vale 500 XP. O nível 2 chega com 200 XP.'],
                    ['group', 'text-primary-ink', 'Amigos e ranking', 'Adicione amigos, comente as conquistas deles e veja quem tem mais XP no ranking do grupo.'],
                ] as [$icon, $color, $title, $text])
                    <div class="grid gap-x-10 gap-y-2 py-7 md:grid-cols-12 md:items-baseline md:py-9">
                        <h3 class="flex items-center gap-4 text-2xl font-extrabold tracking-tight md:col-span-5 lg:text-[2rem]">
                            <span class="icon icon-fill text-[2rem] {{ $color }}" aria-hidden="true">{{ $icon }}</span>
                            {{ $title }}
                        </h3>
                        <p class="max-w-[60ch] text-lg text-muted md:col-span-7">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="contours on-ink bg-ink text-white">
        <div class="shell flex flex-col gap-8 py-14 md:py-20 lg:flex-row lg:items-end lg:justify-between lg:py-24">
            <div>
                <h2 class="max-w-[16ch] text-[2.5rem] leading-[1.05] font-extrabold tracking-tight md:text-[3.5rem]">Comece pela primeira tarefa</h2>
                <p class="mt-4 text-lg text-white/80">O Everest é gratuito e não pede cartão.</p>
            </div>
            <a href="{{ auth()->check() ? route('goals.form') : route('register') }}"
                class="btn btn-primary min-h-14 px-7 text-lg" wire:navigate>{{ auth()->check() ? 'Criar uma meta' : 'Criar conta grátis' }}</a>
        </div>
    </section>
</div>
