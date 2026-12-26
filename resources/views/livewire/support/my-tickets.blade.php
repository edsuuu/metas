<div class="shell py-10 md:py-16">
    <h1 class="page-title">Meus chamados</h1>

    @if (!$isVerified)
        <div class="mt-8 grid items-start gap-8 lg:grid-cols-12 lg:gap-10">
            <form wire:submit="requestAccess" class="card p-5 sm:p-8 lg:col-span-7">
                <x-input-label for="requested-email" value="E-mail" />
                <x-text-input id="requested-email" required type="email" autocomplete="email" wire:model="requestedEmail" />
                @error('requestedEmail')
                    <p role="alert" class="field-error">{{ $message }}</p>
                @enderror
                <x-primary-button wire:loading.attr="disabled" class="mt-5 w-full sm:w-auto">Buscar chamados</x-primary-button>
            </form>
            <div class="lg:col-span-5">
                <h2 class="section-title">Como funciona</h2>
                <p class="mt-2 text-muted">Use o e-mail com que você abriu o chamado. Enviaremos um código de 6 dígitos para confirmar que ele é seu.</p>
                <a href="{{ route('support.index') }}" class="link-block mt-3" wire:navigate>Abrir um novo chamado</a>
            </div>
        </div>
    @else
        <p class="mt-2 text-muted">Chamados de <strong class="wrap-anywhere text-ink">{{ $email }}</strong></p>

        <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:justify-between">
            <x-text-input wire:model.live.debounce.300ms="search" type="search" aria-label="Buscar por protocolo"
                placeholder="Buscar por protocolo" class="sm:w-80!" />
            <a href="{{ route('support.index') }}" class="btn btn-primary" wire:navigate>Abrir novo chamado</a>
        </div>

        <h2 class="sr-only">Lista de chamados</h2>
        @if (count($tickets) > 0)
            <ul class="card mt-6 divide-y divide-line overflow-hidden">
                @foreach ($tickets as $ticket)
                    <li wire:key="ticket-{{ $ticket['protocol'] }}">
                        <a href="{{ route('support.ticket.show', $ticket['protocol']) }}"
                            class="grid gap-2 p-4 transition-colors hover:bg-paper sm:px-6 md:grid-cols-[1fr_auto_auto] md:items-center md:gap-8">
                            <span class="min-w-0">
                                <span class="block text-lg font-bold">{{ $ticket['subject'] }}</span>
                                <span class="block text-sm wrap-anywhere text-muted">{{ $ticket['protocol'] }}</span>
                            </span>
                            <span class="text-sm text-muted">{{ $ticket['created_at_formatted'] }}</span>
                            <span class="tag justify-self-start {{ $ticket['status_color'] }}">{{ $ticket['status_label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="card mt-6 px-6 py-12 text-center">
                <p class="text-lg font-bold">Nenhum chamado encontrado</p>
                <p class="mt-1 text-muted">Não há chamados deste e-mail{{ $search ? ' com esse protocolo' : '' }}.</p>
            </div>
        @endif
    @endif
</div>
