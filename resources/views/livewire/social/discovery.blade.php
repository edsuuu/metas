<div class="grid items-start gap-8 lg:grid-cols-12 lg:gap-10">
    <div class="lg:col-span-8">
        <h1 class="page-title">Explorar</h1>
        <p class="mt-2 text-muted">Encontre amigos por nome, apelido ou e-mail completo.</p>

        <x-text-input type="search" wire:model.live.debounce.300ms="search" class="mt-6"
            aria-label="Buscar amigos" placeholder="Nome, apelido ou e-mail" />

        <div class="mt-4 grid grid-cols-3 border-b border-line" role="group" aria-label="Listas">
            @foreach ([
                'discovery' => 'Descobrir',
                'sent' => 'Enviados' . ($pendingSent->isEmpty() ? '' : " ({$pendingSent->count()})"),
                'received' => 'Recebidos' . ($pendingReceived->isEmpty() ? '' : " ({$pendingReceived->count()})"),
            ] as $value => $label)
                <button type="button" wire:click="$set('tab', '{{ $value }}')"
                    aria-pressed="{{ $tab === $value ? 'true' : 'false' }}"
                    class="-mb-px min-h-12 border-b-4 border-transparent text-sm font-bold text-muted transition-colors hover:text-ink aria-pressed:border-primary-ink aria-pressed:text-ink sm:text-base">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <section class="mt-6">
            @if ($tab === 'discovery')
                <h2 class="section-title mb-4">{{ $search ? 'Resultado da busca' : 'Sugestões para você' }}</h2>
                <ul class="grid gap-4 md:grid-cols-2">
                    @forelse ($users as $user)
                        <li wire:key="user-{{ $user->id }}" class="card flex flex-col gap-3 p-4">
                            @include('livewire.social.person', ['person' => $user, 'detail' => $user->nickname ? '@' . $user->nickname : null])
                            @if ($user->is_following)
                                <p class="flex min-h-11 items-center justify-center font-bold text-muted">Já adicionado</p>
                            @else
                                <button type="button" wire:click="sendRequest({{ $user->id }})" wire:loading.attr="disabled"
                                    wire:target="sendRequest({{ $user->id }})" class="btn btn-primary">Adicionar</button>
                            @endif
                        </li>
                    @empty
                        <li class="card px-6 py-10 text-center text-muted md:col-span-2">Ninguém encontrado.</li>
                    @endforelse
                </ul>
            @elseif ($tab === 'sent')
                <h2 class="section-title mb-4">Pedidos enviados</h2>
                <ul class="grid gap-4 md:grid-cols-2">
                    @forelse ($pendingSent as $friendship)
                        <li wire:key="sent-{{ $friendship->id }}" class="card p-4">
                            @include('livewire.social.person', ['person' => $friendship->friend, 'detail' => 'Aguardando resposta'])
                        </li>
                    @empty
                        <li class="card px-6 py-10 text-center text-muted md:col-span-2">Nenhum pedido enviado.</li>
                    @endforelse
                </ul>
            @else
                <h2 class="section-title mb-4">Pedidos recebidos</h2>
                <ul class="grid gap-4 md:grid-cols-2">
                    @forelse ($pendingReceived as $friendship)
                        <li wire:key="received-{{ $friendship->id }}" class="card flex flex-col gap-3 p-4">
                            @include('livewire.social.person', ['person' => $friendship->user, 'detail' => 'Quer ser seu amigo'])
                            <div class="grid grid-cols-2 gap-3">
                                <button type="button" wire:click="declineRequest({{ $friendship->id }})" class="btn btn-secondary">Recusar</button>
                                <button type="button" wire:click="acceptRequest({{ $friendship->id }})" class="btn btn-primary">Aceitar</button>
                            </div>
                        </li>
                    @empty
                        <li class="card px-6 py-10 text-center text-muted md:col-span-2">Nenhum pedido recebido.</li>
                    @endforelse
                </ul>
            @endif
        </section>
    </div>

    <aside class="space-y-6 lg:col-span-4 lg:mt-16">
        @if (!$hasReceivedBonus)
            <section class="contours on-ink rounded-xl bg-ink p-5 text-white sm:p-6">
                <h2 class="section-title">Bônus de 200 XP</h2>
                <p class="mt-2 text-white/80">Vale uma vez, quando você chegar a 3 amigos.</p>
            </section>
        @endif

        <section class="card p-5 sm:p-6">
            <h2 class="section-title">Convide por link</h2>
            <p class="mt-2 mb-4 text-muted">Quem abrir o link chega ao seu perfil e pode adicionar você.</p>
            <button type="button" class="btn btn-secondary w-full" data-link="{{ route('social.profile', Auth::user()->nickname ?: Auth::id()) }}"
                x-data x-on:click="navigator.clipboard.writeText($el.dataset.link).then(() => $dispatch('toast', { message: 'Link copiado!', type: 'success' }))">
                <span class="icon" aria-hidden="true">link</span>
                Copiar link
            </button>
        </section>
    </aside>
</div>
