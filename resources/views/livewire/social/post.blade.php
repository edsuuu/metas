{{-- Post do Feed e do Perfil. Ações em App\Livewire\Social\Concerns\ManagesPosts. --}}
<article wire:key="post-{{ $post->id }}" x-data="{ commentsOpen: true }" class="card">
    <header class="flex items-center gap-3 px-4 pt-4 sm:px-5">
        <a href="{{ route('social.profile', $post->user->nickname ?: $post->user->id) }}" wire:navigate
            class="flex min-h-11 min-w-0 flex-1 items-center gap-3">
            <x-avatar :user="$post->user" class="size-11 text-lg" />
            <span class="min-w-0">
                <span class="block truncate font-bold hover:underline">{{ $post->user->name }}</span>
                <span class="block text-sm text-muted">{{ $post->created_at->diffForHumans() }}</span>
            </span>
        </a>

        @if (($canInteract || $isAdmin) && !($post->user_id === Auth::id() && in_array($post->type, ['goal_completed', 'streak_maintained'], true)))
            <x-dropdown label="Opções da postagem de {{ $post->user->name }}">
                <x-slot:trigger>
                    <span class="icon" aria-hidden="true">more_horiz</span>
                </x-slot:trigger>

                @if ($post->user_id === Auth::id())
                    <button type="button" wire:click="startEditing({{ $post->id }})" class="menu-item">Editar</button>
                    <button type="button" wire:click="confirmDelete({{ $post->id }})" class="menu-item text-danger">Excluir</button>
                @else
                    @if ($canInteract)
                        <button type="button" wire:click="hidePost({{ $post->id }})" class="menu-item">Ocultar postagem</button>
                        <button type="button" wire:click="startReport({{ $post->id }})" class="menu-item text-danger">Denunciar postagem</button>
                    @endif
                    @if ($isAdmin)
                        <button type="button" wire:click="confirmDelete({{ $post->id }})" class="menu-item text-danger">Excluir (equipe)</button>
                    @endif
                @endif
            </x-dropdown>
        @endif
    </header>

    @if ($post->content || $post->type === 'goal_completed')
        <div class="px-4 pt-3 sm:px-5">
            @if ($post->type === 'goal_completed')
                <p class="tag mb-2 bg-primary-soft text-primary-ink">
                    <span class="icon text-base" aria-hidden="true">flag</span>
                    Avanço em meta
                </p>
            @endif
            <p class="whitespace-pre-wrap">{{ $post->content }}</p>
        </div>
    @endif

    @if ($post->files->isNotEmpty())
        <button type="button" wire:click="openImage({{ $post->id }})" aria-label="Abrir foto da postagem"
            class="mt-4 block aspect-video w-full border-y border-line bg-paper">
            <img src="{{ route('files.show', $post->files->first()->uuid) }}" alt="" loading="lazy" class="size-full object-cover">
        </button>
    @endif

    <div class="flex items-center gap-1 px-2 pt-2 sm:px-3">
        <button type="button" wire:click="toggleLike({{ $post->id }})" @disabled(!$canInteract)
            aria-pressed="{{ $post->is_liked ? 'true' : 'false' }}"
            @class(['btn btn-quiet', 'text-danger' => $post->is_liked])>
            <span @class(['icon', 'icon-fill' => $post->is_liked]) aria-hidden="true">favorite</span>
            {{ $post->likes_count }}<span class="sr-only"> {{ $post->likes_count === 1 ? 'curtida' : 'curtidas' }}</span>
        </button>
        <button type="button" x-on:click="commentsOpen = !commentsOpen" :aria-expanded="commentsOpen" aria-expanded="true"
            class="btn btn-quiet">
            <span class="icon" aria-hidden="true">chat_bubble</span>
            {{ $post->comments_count }}<span class="sr-only"> {{ $post->comments_count === 1 ? 'comentário' : 'comentários' }}</span>
        </button>
    </div>

    <div x-show="commentsOpen" class="space-y-3 px-4 pt-1 pb-4 sm:px-5">
        @foreach ($post->comments as $comment)
            <div wire:key="comment-{{ $comment->id }}" class="flex gap-3">
                <x-avatar :user="$comment->user" class="mt-1 size-9 text-sm" />
                <div class="min-w-0 flex-1 rounded-xl bg-paper px-3 pb-2">
                    <p class="flex flex-wrap items-center gap-x-3">
                        <a href="{{ route('social.profile', $comment->user->nickname ?: $comment->user->id) }}" wire:navigate
                            class="inline-flex min-h-11 min-w-11 items-center font-bold hover:underline">{{ $comment->user->name }}</a>
                        <span class="text-sm text-muted">{{ $comment->created_at->diffForHumans() }}</span>
                    </p>
                    <p>{{ $comment->content }}</p>
                </div>
            </div>
        @endforeach

        @if ($canInteract)
            <div class="flex gap-2">
                <x-text-input type="text" wire:model="commentContent.{{ $post->id }}"
                    wire:keydown.enter="submitComment({{ $post->id }})" maxlength="500" aria-label="Comentário"
                    placeholder="Mande um incentivo" />
                <button type="button" wire:click="submitComment({{ $post->id }})"
                    :disabled="!$wire.commentContent[{{ $post->id }}]?.trim()" aria-label="Enviar comentário"
                    wire:loading.attr="disabled" wire:target="submitComment({{ $post->id }})"
                    class="btn btn-primary btn-icon size-12">
                    <span class="icon" aria-hidden="true">send</span>
                </button>
            </div>
            @error("commentContent.{$post->id}")
                <p role="alert" class="field-error">{{ $message }}</p>
            @enderror
        @else
            <p class="text-sm text-muted">Só amigos podem curtir e comentar.</p>
        @endif
    </div>
</article>
