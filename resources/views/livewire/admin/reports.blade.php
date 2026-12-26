<div>
    <h1 class="page-title">Denúncias</h1>
    <p class="mt-2 mb-6 text-muted">{{ count($reports) }} {{ count($reports) === 1 ? 'pendente' : 'pendentes' }}</p>

    <div class="space-y-4">
        @forelse ($reports as $report)
            <article wire:key="report-{{ $report->id }}" class="card grid gap-5 p-4 sm:p-6 lg:grid-cols-12">
                <div class="lg:col-span-4">
                    <h2 class="text-lg font-bold">{{ $reasonLabels[$report->reason] ?? $report->reason }}</h2>
                    <p class="mt-1 text-muted">{{ $report->user->name }} denunciou em {{ $report->created_at->format('d/m/Y H:i') }}</p>
                    <p class="mt-3">{{ $report->details ?: 'Sem detalhes adicionais.' }}</p>
                </div>
                <div class="rounded-xl bg-paper p-4 lg:col-span-5">
                    <p class="text-sm text-muted">Postagem de {{ $report->post->user->name }}</p>
                    <p class="mt-1 whitespace-pre-wrap">{{ $report->post->content }}</p>
                    @if ($report->post->files->isNotEmpty())
                        <img src="{{ route('files.show', $report->post->files->first()->uuid) }}"
                            alt="Foto da postagem denunciada" class="mt-3 max-h-48 rounded-lg">
                    @endif
                </div>
                <div class="flex flex-col gap-3 lg:col-span-3">
                    <x-danger-button wire:click="resolve({{ $report->id }}, 'resolved', true)"
                        wire:confirm="Apagar esta postagem e resolver a denúncia? Não dá para desfazer.">Apagar postagem</x-danger-button>
                    <x-secondary-button wire:click="resolve({{ $report->id }}, 'dismissed', false)"
                        wire:confirm="Ignorar esta denúncia e manter a postagem?">Ignorar denúncia</x-secondary-button>
                </div>
            </article>
        @empty
            <div class="card px-6 py-12 text-center">
                <p class="text-lg font-bold">Nenhuma denúncia pendente</p>
            </div>
        @endforelse
    </div>
</div>
