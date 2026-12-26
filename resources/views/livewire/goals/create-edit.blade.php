<div class="grid items-start gap-8 lg:grid-cols-12 lg:gap-10">
    <div class="lg:col-span-8">
        <h1 class="page-title">{{ $isEditing ? 'Editar meta' : 'Nova meta' }}</h1>

        <ol class="mt-6 grid grid-cols-2 gap-3" aria-label="Etapas">
            @foreach ([1 => ['Objetivo', "\$set('step', 1)"], 2 => ['Tarefas', 'nextStep']] as $number => [$label, $action])
                <li>
                    <button type="button" wire:click="{{ $action }}" @if ($step === $number) aria-current="step" @endif
                        class="flex min-h-12 w-full items-center gap-2 border-b-4 border-line text-left font-bold text-muted transition-colors hover:text-ink aria-[current=step]:border-primary-ink aria-[current=step]:text-ink">
                        {{ $number }}. {{ $label }}
                    </button>
                </li>
            @endforeach
        </ol>

        <form wire:submit="save" class="card mt-6 p-5 sm:p-8">
            @if ($step === 1)
                <div wire:key="step-1" class="grid gap-6 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <x-input-label for="title" value="Qual é a meta?" />
                        <x-text-input id="title" wire:model="title" type="text" maxlength="50"
                            placeholder="Ex.: Correr 5 km sem parar" />
                        @error('title')
                            <p role="alert" class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <x-input-label for="category" value="Categoria" />
                        <select id="category" wire:model="category" class="field">
                            <option value="saude">Saúde</option>
                            <option value="financeiro">Financeiro</option>
                            <option value="carreira">Carreira</option>
                            <option value="pessoal">Pessoal</option>
                        </select>
                        @error('category')
                            <p role="alert" class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <x-input-label for="deadline" value="Prazo (opcional)" />
                        <x-text-input id="deadline" type="date" wire:model.live="deadline" />
                        @error('deadline')
                            <p role="alert" class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <label for="enable-streak"
                        class="flex cursor-pointer items-center gap-4 rounded-xl border border-line p-4 transition-colors has-checked:border-streak has-checked:bg-streak-soft md:col-span-2">
                        <span class="icon icon-fill text-[2rem] text-streak" aria-hidden="true">local_fire_department</span>
                        <span class="flex-1">
                            <span class="block font-bold">Ofensiva diária</span>
                            <span class="block text-sm text-muted">Confirme todo dia e conte os dias seguidos. Não combina com prazo: ligar um desliga o outro.</span>
                        </span>
                        <input id="enable-streak" type="checkbox" wire:model.live="is_streak_enabled" class="size-6 shrink-0 accent-streak">
                    </label>
                </div>
            @else
                <div wire:key="step-2">
                    <x-input-label for="new-task" value="Divida em tarefas pequenas" />
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <x-text-input id="new-task" wire:model="new_task_title" type="text" maxlength="255"
                            placeholder="Ex.: Caminhar 30 minutos" wire:keydown.enter.prevent="addMicroTask" />
                        <x-secondary-button wire:click="addMicroTask">
                            <span class="icon" aria-hidden="true">add</span>
                            Adicionar
                        </x-secondary-button>
                    </div>
                    @error('new_task_title')
                        <p role="alert" class="field-error">{{ $message }}</p>
                    @enderror

                    @if (!empty($micro_tasks))
                        <ul class="mt-6 divide-y divide-line border-y border-line">
                            @foreach ($micro_tasks as $index => $task)
                                <li class="flex items-center gap-3 py-1.5">
                                    <span class="min-w-0 flex-1 font-bold">{{ $task['title'] }}</span>
                                    <button type="button" wire:click="removeMicroTask({{ $index }})"
                                        aria-label="Remover {{ $task['title'] }}"
                                        class="btn btn-icon text-danger hover:bg-danger-soft">
                                        <span class="icon" aria-hidden="true">delete</span>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-6 text-muted">
                            {{ $is_streak_enabled ? 'Com a ofensiva ligada, as tarefas são opcionais.' : 'Sem ofensiva, a meta precisa de pelo menos uma tarefa.' }}
                        </p>
                    @endif
                </div>
            @endif

            @if ($errors->hasAny(['title', 'category', 'is_streak_enabled', 'micro_tasks', 'micro_tasks.*', 'deadline']) && $step === 2)
                <div role="alert" class="mt-6 rounded-xl bg-danger-soft p-4 font-bold text-danger">
                    @foreach ($errors->all() as $message)
                        <p>{{ $message }}</p>
                    @endforeach
                </div>
            @endif

            <div class="mt-8 flex flex-col-reverse gap-3 border-t border-line pt-6 sm:flex-row sm:justify-between">
                @if ($step === 1)
                    <a href="{{ route('goals.index') }}" class="btn btn-quiet" wire:navigate>Cancelar</a>
                    <x-primary-button type="button" wire:click="nextStep" wire:key="next">Continuar</x-primary-button>
                @else
                    <button type="button" wire:click="prevStep" class="btn btn-quiet">Voltar</button>
                    <x-primary-button wire:loading.attr="disabled" wire:target="save" wire:key="save">
                        {{ $isEditing ? 'Salvar alterações' : 'Criar meta' }}
                    </x-primary-button>
                @endif
            </div>
        </form>
    </div>

    <aside class="contours on-ink rounded-xl bg-ink p-5 text-white sm:p-8 lg:col-span-4 lg:mt-16">
        <h2 class="section-title">Ofensiva ou prazo?</h2>
        <dl class="mt-5 space-y-5">
            <div>
                <dt class="font-bold">Ofensiva</dt>
                <dd class="mt-1 text-white/80">Para hábitos. Cada dia confirmado vale 12 XP, mais 1% por dia seguido.</dd>
            </div>
            <div>
                <dt class="font-bold">Prazo</dt>
                <dd class="mt-1 text-white/80">Para metas com fim. Concluir vale 500 XP.</dd>
            </div>
            <div>
                <dt class="font-bold">Nenhum dos dois</dt>
                <dd class="mt-1 text-white/80">Vale também: o progresso é contado pelas tarefas.</dd>
            </div>
        </dl>
    </aside>
</div>
