{{-- Modais de post do Feed e do Perfil. Estado e ações em App\Livewire\Social\Concerns\ManagesPosts. --}}
<div>
    <x-modal wire:model="showReportModal" aria-labelledby="report-title">
        <form wire:submit="reportPost" class="p-6">
            <h2 id="report-title" class="text-lg font-black mb-4 uppercase tracking-tighter">Denunciar Postagem</h2>
            <div class="space-y-4">
                <div>
                    <x-input-label for="report-reason" value="Motivo Principal" />
                    <select id="report-reason" wire:model="reportReason"
                        class="w-full mt-1 border-gray-100 focus:border-primary focus:ring-primary rounded-xl shadow-inner font-bold text-sm"
                        required>
                        <option value="">Selecione...</option>
                        <option value="spam">Spam / Propaganda</option>
                        <option value="harassment">Assédio / Ofensa</option>
                        <option value="inappropriate">Inadequado</option>
                        <option value="hate_speech">Discurso de Ódio</option>
                        <option value="other">Outro</option>
                    </select>
                    @error('reportReason')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <x-input-label for="report-details" value="O que aconteceu? (opcional)" />
                    <textarea id="report-details" wire:model="reportDetails"
                        class="w-full mt-1 border-gray-100 focus:border-primary focus:ring-primary rounded-xl shadow-inner text-sm font-medium"
                        rows="3"></textarea>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">Cancelar</x-secondary-button>
                <x-primary-button wire:loading.attr="disabled">Enviar Agora</x-primary-button>
            </div>
        </form>
    </x-modal>

    <x-modal wire:model="showEditModal" aria-labelledby="edit-title">
        <form wire:submit="updatePost" class="p-6">
            <h2 id="edit-title" class="text-lg font-black mb-4 uppercase tracking-tighter">Ajustar Conquista</h2>
            <x-input-label for="edit-content" value="Texto da Postagem" />
            <textarea id="edit-content" wire:model="editContent"
                class="w-full mt-1 border-gray-100 focus:border-primary focus:ring-primary rounded-xl shadow-inner font-bold text-sm"
                rows="4" maxlength="1000" required></textarea>
            @error('editContent')
                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
            @enderror
            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">Voltar</x-secondary-button>
                <x-primary-button wire:loading.attr="disabled">Atualizar</x-primary-button>
            </div>
        </form>
    </x-modal>

    <x-modal wire:model="showDeleteModal" aria-labelledby="delete-title">
        <div class="p-6 text-center">
            <h2 id="delete-title" class="text-xl font-black mb-2 uppercase tracking-tighter">Remover do Everest?</h2>
            <p class="text-gray-500 text-sm font-medium mb-6">Esta conquista será removida permanentemente de sua
                trilha.</p>
            <div class="flex justify-center gap-4">
                <x-secondary-button x-on:click="$dispatch('close')">Manter Post</x-secondary-button>
                <x-danger-button wire:click="deletePost" wire:loading.attr="disabled">Excluir Agora</x-danger-button>
            </div>
        </div>
    </x-modal>

    @if ($fullscreenPost && $fullscreenPost->files->isNotEmpty())
        <div class="fixed inset-0 z-[100] flex flex-col md:flex-row bg-black/95" role="dialog" aria-modal="true"
            aria-label="Foto da postagem" x-data x-init="$refs.close.focus()"
            x-on:keydown.escape.window="$wire.closeImage()">
            <div class="flex-1 min-h-0 relative flex items-center justify-center p-4 md:p-12">
                <button type="button" x-ref="close" wire:click="closeImage" aria-label="Fechar foto"
                    class="absolute top-4 left-4 size-11 flex items-center justify-center text-white bg-black/50 hover:bg-white/10 rounded-full z-10 transition-colors">
                    <span class="material-symbols-outlined" aria-hidden="true">close</span>
                </button>
                <img src="{{ route('files.show', $fullscreenPost->files->first()->uuid) }}"
                    class="max-w-full max-h-full object-contain" alt="Foto publicada por {{ $fullscreenPost->user->name }}" />
            </div>

            <div class="w-full md:w-[400px] h-1/2 md:h-full bg-white flex flex-col overflow-hidden">
                <div class="p-4 border-b border-gray-100 flex items-center gap-3">
                    <div
                        class="w-10 h-10 rounded-full bg-primary/10 border-2 border-primary/20 flex items-center justify-center overflow-hidden shrink-0">
                        @if ($fullscreenPost->user->avatar_url)
                            <img src="{{ $fullscreenPost->user->avatar_url }}" alt="" class="w-full h-full object-cover">
                        @else
                            <span
                                class="font-black text-sm uppercase">{{ mb_substr($fullscreenPost->user->name, 0, 2) }}</span>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="text-sm font-black text-gray-900 truncate">{{ $fullscreenPost->user->name }}</h3>
                        <p class="text-xs text-gray-500">{{ $fullscreenPost->created_at->diffForHumans() }}</p>
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto p-4 custom-scrollbar">
                    <p class="mb-6 text-sm font-medium leading-relaxed text-gray-800 whitespace-pre-wrap">{{ $fullscreenPost->content }}</p>

                    <button type="button" wire:click="toggleLike({{ $fullscreenPost->id }})"
                        @disabled(! ($canInteract ?? true))
                        aria-pressed="{{ $fullscreenPost->is_liked ? 'true' : 'false' }}"
                        @class([
                            'w-full min-h-11 mb-4 flex items-center justify-center gap-2 rounded-xl text-sm font-bold transition-colors',
                            'bg-secondary/10 text-red-700' => $fullscreenPost->is_liked,
                            'bg-gray-50 text-gray-600 hover:bg-gray-100' => ! $fullscreenPost->is_liked,
                        ])>
                        <span class="material-symbols-outlined text-base!" aria-hidden="true">favorite</span>
                        <span>Incentivar</span>
                        <span>({{ $fullscreenPost->likes_count }})</span>
                    </button>

                    <p class="text-xs font-bold text-gray-500 pb-4 mb-4 border-b border-gray-100">
                        {{ $fullscreenPost->comments_count }}
                        {{ $fullscreenPost->comments_count === 1 ? 'comentário' : 'comentários' }}
                    </p>

                    <ul class="space-y-4">
                        @foreach ($fullscreenPost->comments as $comment)
                            <li wire:key="fullscreen-comment-{{ $comment->id }}">
                                <div class="bg-gray-50 rounded-2xl px-3 py-2">
                                    <h4 class="text-xs font-black text-gray-900">{{ $comment->user->name }}</h4>
                                    <p class="text-sm text-gray-700">{{ $comment->content }}</p>
                                </div>
                                <p class="text-xs text-gray-500 ml-3 mt-1">{{ $comment->created_at->diffForHumans() }}</p>
                            </li>
                        @endforeach
                    </ul>
                </div>

                @if ($canInteract ?? true)
                    <form wire:submit="submitComment({{ $fullscreenPost->id }})"
                        class="p-4 bg-gray-50 border-t border-gray-100 flex gap-2">
                        <x-text-input wire:model="commentContent.{{ $fullscreenPost->id }}" aria-label="Escreva um incentivo" maxlength="500"
                            placeholder="Dê um incentivo..." class="h-11!" />
                        <button type="submit" aria-label="Enviar incentivo" wire:loading.attr="disabled"
                            class="size-11 shrink-0 flex items-center justify-center rounded-xl bg-primary text-gray-900 disabled:opacity-50">
                            <span class="material-symbols-outlined" aria-hidden="true">send</span>
                        </button>
                    </form>
                    @error("commentContent.{$fullscreenPost->id}")
                        <p role="alert" class="px-4 pb-4 bg-gray-50 text-red-700 text-sm">{{ $message }}</p>
                    @enderror
                @else
                    <p class="p-4 border-t border-gray-100 text-sm text-gray-600">Só amigos podem curtir e comentar.</p>
                @endif
            </div>
        </div>
    @endif
</div>
