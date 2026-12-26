<div>
    <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <h1 class="page-title">Chamados</h1>
        <x-text-input wire:model.live.debounce.300ms="search" type="search" aria-label="Buscar chamados"
            placeholder="Protocolo, nome ou assunto" class="md:w-96!" />
    </div>

    @if ($tickets->isEmpty())
        <div class="card px-6 py-12 text-center">
            <p class="text-lg font-bold">Nenhum chamado{{ $search ? ' encontrado' : '' }}</p>
        </div>
    @else
        <div class="card hidden overflow-x-auto md:block">
            <table class="w-full text-left">
                <thead class="border-b border-line text-sm text-muted">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-bold">Assunto</th>
                        <th scope="col" class="px-5 py-3 font-bold">Pessoa</th>
                        <th scope="col" class="px-5 py-3 font-bold">Aberto em</th>
                        <th scope="col" class="px-5 py-3 font-bold">Situação</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($tickets as $ticket)
                        <tr wire:key="row-{{ $ticket->id }}" class="transition-colors hover:bg-paper">
                            <td class="px-5 py-2">
                                <a href="{{ route('admin.tickets.show', $ticket->protocol) }}" wire:navigate
                                    class="flex min-h-11 flex-col justify-center hover:underline">
                                    <span class="font-bold">{{ $ticket->subject }}</span>
                                    <span class="text-sm text-muted">{{ $ticket->protocol }}</span>
                                </a>
                            </td>
                            <td class="px-5 py-2 break-words">
                                {{ $ticket->name }}
                                <span class="block text-sm wrap-anywhere text-muted"><x-email :address="$ticket->email" /></span>
                            </td>
                            <td class="px-5 py-2 whitespace-nowrap text-muted">{{ $ticket->created_at->format('d/m/Y') }}</td>
                            <td class="px-5 py-2"><span class="tag {{ $ticket->status_color }}">{{ $ticket->status_label }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <ul class="space-y-3 md:hidden">
            @foreach ($tickets as $ticket)
                <li wire:key="card-{{ $ticket->id }}">
                    <a href="{{ route('admin.tickets.show', $ticket->protocol) }}" wire:navigate class="card block p-4">
                        <span class="flex items-center justify-between gap-3">
                            <span class="tag {{ $ticket->status_color }}">{{ $ticket->status_label }}</span>
                            <span class="text-sm text-muted">{{ $ticket->created_at->format('d/m/Y') }}</span>
                        </span>
                        <span class="mt-3 block text-lg leading-snug font-bold">{{ $ticket->subject }}</span>
                        <span class="mt-1 block">{{ $ticket->name }}</span>
                        <span class="block text-sm wrap-anywhere text-muted"><x-email :address="$ticket->email" /></span>
                        <span class="block text-sm text-muted">{{ $ticket->protocol }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="mt-6">{{ $tickets->links() }}</div>
    @endif
</div>
