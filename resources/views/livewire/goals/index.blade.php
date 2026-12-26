<div>
    <div class="mb-8 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="page-title">Minhas metas</h1>
            <p class="mt-2 text-muted">Ativas, concluídas e desativadas.</p>
        </div>
        <div class="flex flex-col gap-3 sm:flex-row">
            <x-text-input wire:model.live.debounce.300ms="search" type="search" aria-label="Buscar metas"
                placeholder="Título ou categoria" class="sm:w-72!" />
            <a href="{{ route('goals.form') }}" class="btn btn-primary" wire:navigate>
                <span class="icon" aria-hidden="true">add</span>
                Nova meta
            </a>
        </div>
    </div>

    <h2 class="sr-only">Lista de metas</h2>

    @if ($goals->isNotEmpty())
        <div class="grid items-start gap-4 md:grid-cols-2 lg:gap-6 xl:grid-cols-3">
            @foreach ($goals as $goal)
                @include('livewire.goals.card', ['withActions' => false])
            @endforeach
        </div>
    @elseif ($search)
        <div class="card px-6 py-16 text-center">
            <p class="text-lg font-bold">Nenhuma meta com "{{ $search }}"</p>
            <p class="mt-1 text-muted">Tente outra palavra do título ou o nome da categoria.</p>
        </div>
    @else
        <div class="card px-6 py-16 text-center">
            <p class="text-lg font-bold">Você ainda não tem metas</p>
            <p class="mx-auto mt-1 mb-5 max-w-sm text-muted">Comece com uma só e divida em tarefas pequenas.</p>
            <a href="{{ route('goals.form') }}" class="btn btn-dark" wire:navigate>Criar minha primeira meta</a>
        </div>
    @endif
</div>
