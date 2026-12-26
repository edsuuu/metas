<div>
    <a href="{{ route('goals.index') }}" class="btn btn-quiet mb-4 -ml-3" wire:navigate>
        <span class="icon" aria-hidden="true">arrow_back</span>
        Minhas metas
    </a>

    <section class="contours on-ink rounded-xl bg-ink text-white">
        <div class="flex flex-col gap-6 p-5 sm:p-8 md:flex-row md:items-start md:justify-between lg:p-10">
            <div class="min-w-0">
                <h1 class="page-title">{{ $goal->title }}</h1>
                <p class="mt-3 flex flex-wrap items-center gap-2">
                    <span class="tag {{ $goal->styles['bg'] }} {{ $goal->styles['color'] }}">
                        <span class="icon text-base" aria-hidden="true">{{ $goal->styles['icon'] }}</span>
                        {{ $goal->styles['label'] }}
                    </span>
                    <span class="tag bg-white/15">{{ $goal->status_label }}</span>
                    @if ($goal->deadline)
                        <span class="tag bg-white/15">Prazo: {{ $goal->deadline->format('d/m/Y') }}</span>
                    @endif
                </p>
            </div>
            @if ($goal->total_tasks > 0)
                <p class="shrink-0 md:text-right">
                    <span class="block text-[2.5rem] leading-none font-extrabold lg:text-[3.5rem]">{{ $goal->progress }}%</span>
                    <span class="mt-2 block text-white/80">{{ $goal->microTasks->where('is_completed', true)->count() }} de {{ $goal->total_tasks }} {{ $goal->total_tasks === 1 ? 'tarefa' : 'tarefas' }}</span>
                </p>
            @endif
        </div>
        @if ($goal->total_tasks > 0)
            <div class="altitude h-20 bg-white/15 sm:h-32" role="progressbar" aria-label="Progresso da meta"
                aria-valuenow="{{ $goal->progress }}" aria-valuemin="0" aria-valuemax="100">
                <div class="bg-primary" style="width: {{ $goal->progress }}%"></div>
            </div>
        @endif
    </section>

    <div class="mt-8 grid items-start gap-8 lg:grid-cols-12 lg:gap-10">
        <section class="lg:col-span-8">
            <h2 class="section-title mb-4">Tarefas</h2>
            @if ($goal->total_tasks > 0)
                <div class="card divide-y divide-line px-2 sm:px-4">
                    @foreach ($goal->microTasks as $task)
                        <x-task-check wire:key="task-{{ $task->id }}" wire:click="toggleMicroTask({{ $task->id }})"
                            :checked="$task->is_completed" class="min-h-14 rounded-none!">{{ $task->title }}</x-task-check>
                    @endforeach
                </div>
            @else
                <div class="card px-6 py-10 text-center">
                    <p class="font-bold">Esta meta não tem tarefas</p>
                    <p class="mt-1 text-muted">
                        Se quiser dividir em etapas,
                        <a href="{{ route('goals.form', $goal->uuid) }}" class="link" wire:navigate>adicione tarefas</a>.
                    </p>
                </div>
            @endif
        </section>

        <aside class="space-y-6 lg:col-span-4">
            @if ($goal->is_streak_enabled)
                <section class="card border-streak bg-streak-soft p-5 sm:p-6">
                    <h2 class="text-base font-bold text-streak">Ofensiva</h2>
                    <p class="mt-1 flex items-center gap-2 text-[2rem] leading-tight font-extrabold">
                        <span class="icon icon-fill text-[2rem] text-streak" aria-hidden="true">local_fire_department</span>
                        {{ $goal->current_streak }} {{ $goal->current_streak === 1 ? 'dia' : 'dias' }}
                    </p>
                    @if ($canCompleteStreak)
                        <p class="mt-2 mb-4">Confirme hoje para não quebrar a sequência.</p>
                        <button type="button" wire:click="confirmStreak" wire:loading.attr="disabled"
                            class="btn btn-streak w-full">Confirmar hoje</button>
                    @else
                        <p class="mt-2 flex items-center gap-2 font-bold text-primary-ink">
                            <span class="icon" aria-hidden="true">check_circle</span>
                            Confirmada hoje
                        </p>
                    @endif
                </section>
            @endif

            @if ($goal->deadline)
                <section class="card p-5 sm:p-6">
                    <h2 class="section-title">{{ $goal->status === 'completed' ? 'Meta concluída' : 'Chegou ao cume?' }}</h2>
                    @if ($goal->status === 'completed')
                        <p class="mt-2 text-muted">Concluída em {{ $goal->completed_at?->format('d/m/Y') }}.</p>
                    @else
                        <p class="mt-2 mb-4 text-muted">Concluir a meta vale 500 XP e publica um post no seu perfil.</p>
                        <button type="button" wire:click="completeGoal" wire:loading.attr="disabled"
                            class="btn btn-primary w-full">Concluir meta</button>
                    @endif
                </section>
            @endif

            <section class="card p-5 sm:p-6">
                <h2 class="section-title">Sobre a meta</h2>
                <dl class="mt-3 divide-y divide-line">
                    <div class="flex justify-between gap-4 py-3">
                        <dt class="text-muted">Criada em</dt>
                        <dd class="font-bold">{{ $goal->created_at->format('d/m/Y') }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-3">
                        <dt class="text-muted">Última mudança</dt>
                        <dd class="font-bold">{{ $goal->updated_at->format('d/m/Y') }}</dd>
                    </div>
                </dl>

                <div class="mt-3 grid gap-2">
                    <a href="{{ route('goals.form', $goal->uuid) }}" class="btn btn-secondary" wire:navigate>Editar meta</a>
                    @if (!($goal->deadline && $goal->status === 'completed'))
                        <button type="button" wire:click="$set('showDeactivateModal', true)" class="btn btn-quiet">Desativar meta</button>
                        <button type="button" wire:click="$set('showDeleteModal', true)"
                            class="btn text-danger hover:bg-danger-soft">Excluir meta</button>
                    @else
                        <p class="text-sm text-muted">Metas concluídas ficam no histórico e não podem ser excluídas.</p>
                    @endif
                </div>
            </section>
        </aside>
    </div>

    <x-modal wire:model="showDeactivateModal" aria-labelledby="deactivate-title">
        <h2 id="deactivate-title" class="section-title">Desativar meta</h2>
        <p class="mt-3 text-muted">A meta sai do Início e deixa de receber lembretes. Ela continua em Minhas metas, mas não dá para reativar.</p>
        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-secondary-button x-on:click="$dispatch('close')">Cancelar</x-secondary-button>
            <button type="button" wire:click="deactivateGoal" wire:loading.attr="disabled" class="btn btn-dark">Confirmar desativação</button>
        </div>
    </x-modal>

    <x-modal wire:model="showDeleteModal" aria-labelledby="delete-title">
        <h2 id="delete-title" class="section-title">Excluir meta</h2>
        <p class="mt-3 text-muted">A meta, as tarefas e o histórico da ofensiva serão apagados. Não dá para desfazer.</p>
        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-secondary-button x-on:click="$dispatch('close')">Cancelar</x-secondary-button>
            <x-danger-button wire:click="deleteGoal" wire:loading.attr="disabled">Excluir permanentemente</x-danger-button>
        </div>
    </x-modal>
</div>
