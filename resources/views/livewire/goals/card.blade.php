{{-- Cartão de meta de Início e de Minhas metas. Com $withActions mostra confirmar ofensiva e concluir. --}}
<article wire:key="goal-{{ $goal->id }}" x-data="{ expanded: false }"
    class="card mb-4 inline-block w-full break-inside-avoid overflow-hidden align-top lg:mb-6">
    <div class="flex items-start gap-3 px-4 pt-4 sm:px-5">
        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl {{ $goal->styles['bg'] }} {{ $goal->styles['color'] }}">
            <span class="icon" aria-hidden="true">{{ $goal->styles['icon'] }}</span>
        </span>
        <div class="min-w-0 flex-1">
            <h3>
                <a href="{{ route('goals.show', $goal->uuid) }}" wire:navigate
                    class="flex min-h-11 items-center text-lg leading-snug font-extrabold hover:underline">{{ $goal->title }}</a>
            </h3>
            <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted">
                <span class="font-bold {{ $goal->styles['color'] }}">{{ $goal->styles['label'] }}</span>
                @if ($goal->deadline)
                    <span class="inline-flex items-center gap-1">
                        <span class="icon text-lg" aria-hidden="true">event</span>
                        Prazo: {{ $goal->deadline->format('d/m/Y') }}
                    </span>
                @endif
                @if ($goal->status !== 'active')
                    <span class="tag bg-paper text-muted">{{ $goal->status_label }}</span>
                @endif
            </p>
        </div>
    </div>

    <div class="space-y-3 px-4 py-4 sm:px-5">
        @if ($goal->is_streak_enabled)
            <p class="flex items-center gap-2 font-bold text-streak">
                <span class="icon icon-fill" aria-hidden="true">local_fire_department</span>
                {{ $goal->current_streak }} {{ $goal->current_streak === 1 ? 'dia' : 'dias' }} de ofensiva
            </p>
        @endif

        @if ($goal->total_tasks > 0)
            <div class="-mx-2">
                @foreach ($goal->microTasks->take(3) as $task)
                    <x-task-check wire:key="task-{{ $task->id }}" wire:click="toggleMicroTask({{ $task->id }})"
                        :checked="$task->is_completed">{{ $task->title }}</x-task-check>
                @endforeach

                @if ($goal->total_tasks > 3)
                    <div x-show="expanded" x-collapse.duration.150ms style="display: none;">
                        @foreach ($goal->microTasks->skip(3) as $task)
                            <x-task-check wire:key="task-{{ $task->id }}" wire:click="toggleMicroTask({{ $task->id }})"
                                :checked="$task->is_completed">{{ $task->title }}</x-task-check>
                        @endforeach
                    </div>
                    <button type="button" x-on:click="expanded = !expanded" :aria-expanded="expanded"
                        aria-expanded="false" class="btn btn-quiet w-full justify-between px-2">
                        <span x-text="expanded ? 'Ver menos' : 'Ver mais {{ $goal->total_tasks - 3 }}'">Ver mais {{ $goal->total_tasks - 3 }}</span>
                        <span class="icon transition-transform" :class="expanded && 'rotate-180'" aria-hidden="true">keyboard_arrow_down</span>
                    </button>
                @endif
            </div>
        @endif

        @if ($withActions && $goal->is_streak_enabled && $goal->can_complete_streak)
            <button type="button" wire:click="confirmStreak({{ $goal->id }})" wire:loading.attr="disabled"
                wire:target="confirmStreak({{ $goal->id }})" class="btn btn-streak w-full">
                Confirmar ofensiva de hoje
            </button>
        @elseif ($withActions && $goal->is_streak_enabled)
            <p class="flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary-soft px-4 font-bold text-primary-ink">
                <span class="icon" aria-hidden="true">check_circle</span>
                Ofensiva de hoje confirmada
            </p>
        @endif

        @if ($withActions && $goal->deadline)
            <button type="button" wire:click="completeGoal({{ $goal->id }})" wire:loading.attr="disabled"
                wire:target="completeGoal({{ $goal->id }})" class="btn btn-secondary w-full">
                Concluir meta (+500 XP)
            </button>
        @endif
    </div>

    @if ($goal->total_tasks > 0)
        <p class="flex items-baseline gap-2 px-4 sm:px-5">
            <span class="text-2xl font-extrabold">{{ $goal->progress }}%</span>
            <span class="text-sm text-muted">{{ $goal->microTasks->where('is_completed', true)->count() }} de {{ $goal->total_tasks }}</span>
        </p>
        <div class="altitude -mt-4 h-16" role="progressbar" aria-label="Progresso de {{ $goal->title }}"
            aria-valuenow="{{ $goal->progress }}" aria-valuemin="0" aria-valuemax="100">
            <div class="{{ $goal->styles['bar'] }}" style="width: {{ $goal->progress }}%"></div>
        </div>
    @endif
</article>
