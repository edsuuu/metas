<div class="space-y-8 lg:space-y-10">
    <section class="contours on-ink rounded-xl bg-ink text-white">
        <div class="flex flex-col gap-6 p-5 sm:p-8 md:flex-row md:items-start md:justify-between lg:p-10">
            <div>
                <h1 class="page-title">Olá, {{ explode(' ', Auth::user()->name)[0] }}</h1>
                <p class="mt-2 text-white/80">
                    @if ($todayCompletions > 0)
                        {{ $todayCompletions }} {{ $todayCompletions === 1 ? 'ofensiva confirmada' : 'ofensivas confirmadas' }} hoje.
                    @else
                        Nenhuma ofensiva confirmada hoje.
                    @endif
                </p>
            </div>
            <div class="md:text-right">
                <p class="text-2xl font-extrabold lg:text-[2rem]">Nível {{ $level }}</p>
                <p class="mt-1 text-white/80">{{ $levelXp }} de {{ $levelTarget }} XP, faltam {{ $levelTarget - $levelXp }} para o nível {{ $level + 1 }}</p>
            </div>
        </div>
        <div class="altitude h-20 bg-white/15 sm:h-28" role="progressbar" aria-label="Progresso do nível {{ $level }}"
            aria-valuenow="{{ $progressPercentage }}" aria-valuemin="0" aria-valuemax="100">
            <div class="bg-primary" style="width: {{ $progressPercentage }}%"></div>
        </div>
    </section>

    <div class="grid gap-8 lg:grid-cols-12 lg:gap-10">
        <section class="lg:col-span-8">
            <div class="mb-5 flex flex-wrap items-center gap-3">
                <h2 class="section-title mr-auto">Metas ativas</h2>
                <x-text-input wire:model.live.debounce.300ms="search" type="search" aria-label="Pesquisar metas ativas"
                    placeholder="Pesquisar" class="order-last sm:order-none sm:w-64!" />
                <a href="{{ route('goals.form') }}" class="btn btn-primary" wire:navigate>
                    <span class="icon" aria-hidden="true">add</span>
                    Nova meta
                </a>
            </div>

            @if ($activeGoals->isNotEmpty())
                <div class="grid items-start gap-4 md:grid-cols-2 lg:gap-6">
                    @foreach ($activeGoals as $goal)
                        @include('livewire.goals.card', ['withActions' => true])
                    @endforeach
                </div>
            @else
                <div class="card px-6 py-12 text-center">
                    @if ($search)
                        <p class="text-lg font-bold">Nenhuma meta com "{{ $search }}"</p>
                        <p class="mt-1 text-muted">Tente outra palavra do título.</p>
                    @else
                        <p class="text-lg font-bold">Nenhuma meta ativa</p>
                        <p class="mx-auto mt-1 mb-5 max-w-sm text-muted">Crie uma meta e divida em tarefas pequenas, ou ligue a ofensiva para um hábito diário.</p>
                        <a href="{{ route('goals.form') }}" class="btn btn-dark" wire:navigate>Criar minha primeira meta</a>
                    @endif
                </div>
            @endif
        </section>

        <aside class="lg:col-span-4">
            <h2 class="section-title mb-5 flex min-h-11 items-center">Ranking entre amigos</h2>
            <ol class="card divide-y divide-line overflow-hidden">
                @foreach ($ranking as $rankUser)
                    <li wire:key="rank-{{ $rankUser->id }}">
                        <a href="{{ route('social.profile', $rankUser->nickname ?: $rankUser->id) }}" wire:navigate
                            @class([
                                'flex min-h-16 items-center gap-3 px-4 py-2 transition-colors',
                                'bg-primary-soft' => $rankUser->id === auth()->id(),
                                'hover:bg-paper' => $rankUser->id !== auth()->id(),
                            ])>
                            <span class="w-6 text-center font-extrabold tabular-nums">{{ $loop->iteration }}</span>
                            <x-avatar :user="$rankUser" class="size-10 text-base" />
                            <span class="min-w-0 flex-1 truncate font-bold">{{ $rankUser->id === auth()->id() ? 'Você' : $rankUser->name }}</span>
                            <span class="text-sm text-muted tabular-nums">{{ (int) $rankUser->experiences_sum_amount }} XP</span>
                        </a>
                    </li>
                @endforeach
            </ol>
            @if ($ranking->count() <= 1)
                <p class="mt-4 text-muted">
                    Seus amigos aparecem aqui.
                    <a href="{{ route('social.index') }}" class="link" wire:navigate>Procurar amigos</a>
                </p>
            @endif
        </aside>
    </div>
</div>
