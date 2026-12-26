{{-- Modais de post do Feed e do Perfil. Estado e ações em App\Livewire\Social\Concerns\ManagesPosts. --}}
<div>
    <x-modal wire:model="showReportModal" aria-labelledby="report-title">
        <form wire:submit="reportPost">
            <h2 id="report-title" class="section-title">Denunciar postagem</h2>
            <div class="mt-5 space-y-5">
                <div>
                    <x-input-label for="report-reason" value="Motivo" />
                    <select id="report-reason" wire:model="reportReason" class="field" required>
                        <option value="">Selecione</option>
                        <option value="spam">Spam ou propaganda</option>
                        <option value="harassment">Assédio ou ofensa</option>
                        <option value="inappropriate">Conteúdo inadequado</option>
                        <option value="hate_speech">Discurso de ódio</option>
                        <option value="other">Outro</option>
                    </select>
                    @error('reportReason')
                        <p role="alert" class="field-error">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <x-input-label for="report-details" value="O que aconteceu? (opcional)" />
                    <textarea id="report-details" wire:model="reportDetails" class="field" rows="3"></textarea>
                </div>
            </div>
            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">Cancelar</x-secondary-button>
                <x-primary-button wire:loading.attr="disabled">Enviar denúncia</x-primary-button>
            </div>
        </form>
    </x-modal>

    <x-modal wire:model="showEditModal" aria-labelledby="edit-title">
        <form wire:submit="updatePost">
            <h2 id="edit-title" class="section-title">Editar postagem</h2>
            <x-input-label for="edit-content" value="Texto" class="mt-5" />
            <textarea id="edit-content" wire:model="editContent" class="field" rows="4" maxlength="1000" required></textarea>
            @error('editContent')
                <p role="alert" class="field-error">{{ $message }}</p>
            @enderror
            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">Cancelar</x-secondary-button>
                <x-primary-button wire:loading.attr="disabled">Salvar</x-primary-button>
            </div>
        </form>
    </x-modal>

    <x-modal wire:model="showDeleteModal" aria-labelledby="delete-title">
        <h2 id="delete-title" class="section-title">Excluir postagem</h2>
        <p class="mt-3 text-muted">A postagem, as curtidas e os comentários serão apagados. Não dá para desfazer.</p>
        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <x-secondary-button x-on:click="$dispatch('close')">Cancelar</x-secondary-button>
            <x-danger-button wire:click="deletePost" wire:loading.attr="disabled">Excluir postagem</x-danger-button>
        </div>
    </x-modal>

    @if ($fullscreenPost && $fullscreenPost->files->isNotEmpty())
        <div class="fixed inset-0 z-[100] flex flex-col bg-ink md:flex-row" role="dialog" aria-modal="true"
            aria-label="Foto da postagem" x-data x-init="$refs.close.focus()"
            x-on:keydown.escape.window="$wire.closeImage()">
            <div class="on-ink relative flex min-h-0 flex-1 items-center justify-center p-4 md:p-12">
                <button type="button" x-ref="close" wire:click="closeImage" aria-label="Fechar foto"
                    class="btn btn-dark btn-icon absolute top-4 left-4 z-10 border-white/40">
                    <span class="icon" aria-hidden="true">close</span>
                </button>
                <img src="{{ route('files.show', $fullscreenPost->files->first()->uuid) }}"
                    class="max-h-full max-w-full object-contain" alt="Foto publicada por {{ $fullscreenPost->user->name }}">
            </div>

            <div class="flex h-1/2 w-full flex-col overflow-hidden bg-surface md:h-full md:w-[400px]">
                <div class="flex items-center gap-3 border-b border-line p-4">
                    <x-avatar :user="$fullscreenPost->user" class="size-11 text-lg" />
                    <div class="min-w-0 flex-1">
                        <h2 class="truncate font-bold">{{ $fullscreenPost->user->name }}</h2>
                        <p class="text-sm text-muted">{{ $fullscreenPost->created_at->diffForHumans() }}</p>
                    </div>
                    <button type="button" wire:click="toggleLike({{ $fullscreenPost->id }})"
                        @disabled(! ($canInteract ?? true))
                        aria-pressed="{{ $fullscreenPost->is_liked ? 'true' : 'false' }}"
                        aria-label="Curtir, {{ $fullscreenPost->likes_count }} {{ $fullscreenPost->likes_count === 1 ? 'curtida' : 'curtidas' }}"
                        @class(['btn btn-quiet', 'text-danger' => $fullscreenPost->is_liked])>
                        <span @class(['icon', 'icon-fill' => $fullscreenPost->is_liked]) aria-hidden="true">favorite</span>
                        {{ $fullscreenPost->likes_count }}
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-4" tabindex="0" role="region" aria-label="Texto e comentários">
                    <p class="whitespace-pre-wrap">{{ $fullscreenPost->content }}</p>
                    <ul class="mt-5 space-y-3 border-t border-line pt-5">
                        @forelse ($fullscreenPost->comments as $comment)
                            <li wire:key="fullscreen-comment-{{ $comment->id }}" class="rounded-xl bg-paper px-3 py-2">
                                <p class="font-bold">{{ $comment->user->name }}
                                    <span class="ml-1 text-sm font-normal text-muted">{{ $comment->created_at->diffForHumans() }}</span>
                                </p>
                                <p>{{ $comment->content }}</p>
                            </li>
                        @empty
                            <li class="text-muted">Nenhum comentário ainda.</li>
                        @endforelse
                    </ul>
                </div>

                @if ($canInteract ?? true)
                    <form wire:submit="submitComment({{ $fullscreenPost->id }})" class="flex gap-2 border-t border-line p-4">
                        <x-text-input type="text" wire:model="commentContent.{{ $fullscreenPost->id }}" maxlength="500"
                            aria-label="Escreva um incentivo" placeholder="Mande um incentivo" />
                        <button type="submit" aria-label="Enviar incentivo" wire:loading.attr="disabled"
                            class="btn btn-primary btn-icon size-12">
                            <span class="icon" aria-hidden="true">send</span>
                        </button>
                    </form>
                    @error("commentContent.{$fullscreenPost->id}")
                        <p role="alert" class="field-error px-4 pb-4">{{ $message }}</p>
                    @enderror
                @else
                    <p class="border-t border-line p-4 text-sm text-muted">Só amigos podem curtir e comentar.</p>
                @endif
            </div>
        </div>
    @endif
</div>
