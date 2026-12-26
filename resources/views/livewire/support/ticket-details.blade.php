<div class="shell py-8 md:py-12">
    <a class="btn btn-quiet mb-4 -ml-3" href="{{ route('support.my-tickets') }}" wire:navigate>
        <span class="icon" aria-hidden="true">arrow_back</span>
        Meus chamados
    </a>

    <div class="grid items-start gap-8 lg:grid-cols-12 lg:gap-10">
        <header class="lg:col-span-4">
            <span class="tag {{ $ticket['status_color'] }}">{{ $ticket['status_label'] }}</span>
            <h1 class="page-title mt-3">{{ $ticket['subject'] }}</h1>
            <dl class="mt-5 divide-y divide-line border-y border-line">
                <div class="py-3">
                    <dt class="text-sm text-muted">Protocolo</dt>
                    <dd class="font-bold wrap-anywhere">{{ $ticket['protocol'] }}</dd>
                </div>
                <div class="py-3">
                    <dt class="text-sm text-muted">Aberto em</dt>
                    <dd class="font-bold">{{ $ticket['created_at_formatted'] }}</dd>
                </div>
            </dl>
        </header>

        <div class="space-y-5 lg:col-span-8">
            @if (session()->has('success'))
                <p role="status" class="rounded-xl bg-primary-soft p-4 font-bold text-primary-ink">{{ session('success') }}</p>
            @endif
            @if (session()->has('error'))
                <p role="alert" class="rounded-xl bg-danger-soft p-4 font-bold text-danger">{{ session('error') }}</p>
            @endif

            <h2 class="sr-only">Conversa</h2>
            <div class="max-h-[70dvh] space-y-5 overflow-y-auto" tabindex="0" role="region" aria-label="Mensagens do chamado"
                x-data="{ scrollToBottom() { this.$el.scrollTop = this.$el.scrollHeight } }" x-init="scrollToBottom()"
                x-on:message-sent.window="setTimeout(() => scrollToBottom(), 100)"
                @echo:support.{{ $ticket['id'] }},SupportTicketReplySent="setTimeout(() => scrollToBottom(), 100)"
                wire:poll.15s.keep-alive>
                @foreach ($messages as $msg)
                    @include('livewire.support.message', [
                        'isMine' => !$msg['is_admin'],
                        'sender' => $msg['sender_name'],
                        'time' => $msg['created_at_time'],
                        'text' => $msg['message'],
                        'attachment' => $msg['attachment'] ?? null,
                    ])
                @endforeach
            </div>

            @if (!in_array($ticket['status'], ['resolved', 'closed'], true))
                @include('livewire.support.reply-form')
            @else
                <p class="card p-6 text-center text-muted">
                    Este chamado está finalizado.
                    <a href="{{ route('support.index') }}" class="link" wire:navigate>Abrir outro</a>
                </p>
            @endif
        </div>
    </div>
</div>
