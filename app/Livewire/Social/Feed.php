<?php

namespace App\Livewire\Social;

use App\Livewire\Social\Concerns\ManagesPosts;
use App\Services\SocialService;
use App\Services\FileService;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class Feed extends Component
{
    use ManagesPosts;
    use WithFileUploads;
    use WithPagination;

    public string $content = '';
    public $image;
    public int $perPage = 5;

    public array $commentContent = [];

    public function getListeners(): array
    {
        return [
            'loadMore' => 'loadMore',
            "echo:social-feed,SocialPostUpdated" => 'handlePostUpdated',
        ];
    }

    public function handlePostUpdated(array $event): void
    {
        // When a post is updated (like, comment, etc.), we refresh to get latest counts
        // Livewire will only re-render affected parts.
    }

    protected function rules(): array
    {
        return [
            'content' => 'required|string|max:1000',
            'image' => 'nullable|image|max:10240',

            'editContent' => 'required|string|max:1000',
            'reportReason' => 'required|string',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'content' => 'conteúdo da postagem',
            'image' => 'imagem',

            'editContent' => 'conteúdo editado',
            'reportReason' => 'motivo da denúncia',
        ];
    }

    protected function messages(): array
    {
        return [
            'content.required' => 'O que você está pensando? Escreva algo!',
            'image.max' => 'A imagem deve ter no máximo 10MB.',
            'editContent.required' => 'O conteúdo não pode ficar vazio.',
            'reportReason.required' => 'Por favor, selecione um motivo.',
        ];
    }

    public function loadMore(): void
    {
        $this->perPage += 5;
    }

    public function submitPost(SocialService $socialService, FileService $fileService): void
    {
        if (empty($this->content) && empty($this->image)) return;

        if ($this->image) {
            $this->validateOnly('image');
        }

        try {
            $post = $socialService->createPost($this->content);

            if ($post && $this->image) {
                $fileService->upload($this->image, $post, 'feed_images');
            }

            $this->reset(['content', 'image']);
            $this->dispatch('toast', message: 'Postagem publicada!', type: 'success');
        } catch (\Exception $e) {
            Log::error('Erro ao criar post no Livewire: ' . $e->getMessage());
            $this->dispatch('toast', message: 'Erro ao criar post.', type: 'error');
        }
    }

    public function submitComment(int $postId, SocialService $socialService): void
    {
        if (empty($this->commentContent[$postId] ?? '')) return;

        $socialService->addComment($postId, $this->commentContent[$postId]);
        
        // Reset specific comment input
        unset($this->commentContent[$postId]);
        $this->dispatch('toast', message: 'Incentivo enviado!', type: 'success');
    }

    public function render(SocialService $socialService): View
    {
        $user = Auth::user();

        $feed = $socialService->getFeed($this->perPage);

        return view('livewire.social.feed', [
            'posts' => $feed['paginator'],
            'fullscreenPost' => $feed['paginator']->firstWhere('id', $this->fullscreenPostId),
            'suggestions' => $socialService->getSuggestions(),
            'isAdmin' => $user->hasAnyRole(['Administrador', 'Suporte']),
        ]);
    }
}
