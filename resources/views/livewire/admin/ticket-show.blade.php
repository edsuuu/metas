<div wire:poll.15s.keep-alive>
    <a class="btn btn-quiet mb-4 -ml-3" href="{{ route('admin.tickets.index') }}" wire:navigate>
        <span class="icon" aria-hidden="true">arrow_back</span>
        Chamados
    </a>

    <div class="grid items-start gap-8 xl:grid-cols-12">
        <header class="xl:col-span-4">
            <span class="tag {{ $ticket->status_color }}">{{ $ticket->status_label }}</span>
            <h1 class="page-title mt-3">{{ $ticket->subject }}</h1>
            <dl class="mt-5 divide-y divide-line border-y border-line">
                @foreach ([
                    'Protocolo' => $ticket->protocol,
                    'Pessoa' => $ticket->name,
                    'E-mail' => $ticket->email,
                    'Aberto em' => $ticket->created_at->format('d/m/Y H:i'),
                ] as $label => $value)
                    <div class="py-3">
                        <dt class="text-sm text-muted">{{ $label }}</dt>
                        <dd class="font-bold break-words">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
            @if (!in_array($ticket->status, ['resolved', 'closed'], true))
                <x-secondary-button wire:click="$set('showCloseModal', true)" class="mt-5 w-full">Finalizar chamado</x-secondary-button>
            @endif
        </header>

        <div class="space-y-5 xl:col-span-8">
            <h2 class="sr-only">Conversa</h2>
            <div class="max-h-[70dvh] space-y-5 overflow-y-auto" tabindex="0" role="region" aria-label="Mensagens do chamado"
                x-data="{ scrollToBottom() { this.$el.scrollTop = this.$el.scrollHeight } }" x-init="scrollToBottom()"
                x-on:message-sent.window="setTimeout(() => scrollToBottom(), 200)"
                @echo:support.{{ $ticket->id }},SupportTicketReplySent="setTimeout(() => scrollToBottom(), 200)">
                @include('livewire.support.message', [
                    'isMine' => false,
                    'sender' => $ticket->name,
                    'time' => $ticket->created_at->format('d/m H:i'),
                    'text' => $ticket->message,
                    'attachment' => null,
                ])
                @foreach ($ticket->replies as $reply)
                    @include('livewire.support.message', [
                        'isMine' => $reply->is_admin,
                        'sender' => $reply->is_admin ? 'Suporte' : ($reply->user->name ?? $ticket->name),
                        'time' => $reply->created_at->format('d/m H:i'),
                        'text' => $reply->message,
                        'attachment' => $reply->file ? route('files.show', $reply->file->uuid) : null,
                    ])
                @endforeach
            </div>

            @if (!in_array($ticket->status, ['resolved', 'closed'], true))
                @include('livewire.support.reply-form')
            @else
                <p class="card p-6 text-center text-muted">Este chamado está finalizado.</p>
            @endif
        </div>
    </div>

    <x-modal wire:model="showCloseModal" aria-labelledby="close-title">
        <h2 id="close-title" class="section-title">Finalizar chamado</h2>
        <p class="mt-3 text-muted">Ninguém poderá mais responder nele. Não dá para desfazer.</p>
        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-secondary-button x-on:click="$dispatch('close')">Cancelar</x-secondary-button>
            <x-primary-button type="button" wire:click="closeTicket" x-on:click="$dispatch('close')">Finalizar</x-primary-button>
        </div>
    </x-modal>
</div>
