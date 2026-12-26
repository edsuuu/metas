<?php

namespace App\Livewire\Social;

use App\Livewire\Social\Concerns\ManagesPosts;
use App\Services\SocialService;
use App\Services\FileService;
use Livewire\Component;
use Livewire\Attributes\Locked;
use Livewire\WithFileUploads;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class Feed extends Component
{
    use ManagesPosts;
    use WithFileUploads;

    public string $content = '';
    public $image;

    #[Locked]
    public int $perPage = 5;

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
            'content' => 'required_without:image|string|max:1000',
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
            'content.required_without' => 'O que você está pensando? Escreva algo!',
            'image.image' => 'O arquivo deve ser uma imagem.',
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
        $this->validate(Arr::only($this->rules(), ['content', 'image']));

        try {
            $post = $socialService->createPost($this->content);

            if (is_null($post)) {
                $this->dispatch('toast', message: 'Erro ao criar post.', type: 'error');
                return;
            }

            if ($this->image) {
                $fileService->upload($this->image, $post, 'feed_images');
            }

            $this->reset(['content', 'image']);
            $this->dispatch('toast', message: 'Postagem publicada!', type: 'success');
        } catch (\Exception $e) {
            Log::error('Erro ao criar post no Livewire: ' . $e->getMessage());
            $this->dispatch('toast', message: 'Erro ao criar post.', type: 'error');
        }
    }

    public function render(SocialService $socialService): View
    {
        $user = Auth::user();

        $posts = $socialService->getFeed($this->perPage);

        return view('livewire.social.feed', [
            'posts' => $posts,
            'fullscreenPost' => $posts->firstWhere('id', $this->fullscreenPostId),
            'suggestions' => $socialService->getSuggestions(),
            'isAdmin' => $user->hasAnyRole(['Administrador', 'Suporte']),
        ]);
    }
}
