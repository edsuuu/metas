{{-- Paginação do Livewire no desenho do Everest. A da biblioteca fica em vendor/, fora do que o Tailwind lê. --}}
<div>
    @if ($paginator->hasPages())
        <nav aria-label="Páginas" class="flex items-center justify-between gap-3">
            <button type="button" class="btn btn-secondary" wire:click="previousPage('{{ $paginator->getPageName() }}')"
                wire:loading.attr="disabled" @disabled($paginator->onFirstPage())>Anterior</button>
            <p class="text-center text-sm text-muted">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</p>
            <button type="button" class="btn btn-secondary" wire:click="nextPage('{{ $paginator->getPageName() }}')"
                wire:loading.attr="disabled" @disabled(!$paginator->hasMorePages())>Próxima</button>
        </nav>
    @endif
</div>
