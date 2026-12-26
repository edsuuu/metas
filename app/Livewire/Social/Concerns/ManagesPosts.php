<?php

declare(strict_types=1);

namespace App\Livewire\Social\Concerns;

use App\Models\SocialPost;
use App\Services\SocialService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;

/**
 * Ações de post iguais no Feed e no Perfil. A view delas é livewire.social.post-modals.
 */
trait ManagesPosts
{
    public array $commentContent = [];

    #[Locked]
    public ?int $reportingPostId = null;

    public string $reportReason = '';

    public string $reportDetails = '';

    public bool $showReportModal = false;

    #[Locked]
    public ?int $editingPostId = null;

    public string $editContent = '';

    public bool $showEditModal = false;

    #[Locked]
    public ?int $deletingPostId = null;

    public bool $showDeleteModal = false;

    #[Locked]
    public ?int $fullscreenPostId = null;

    public function toggleLike(int $postId, SocialService $socialService): void
    {
        if (! $socialService->toggleLike($postId)) {
            $this->dispatch('toast', message: 'Erro ao curtir post.', type: 'error');
        }
    }

    public function submitComment(int $postId, SocialService $socialService): void
    {
        $field = "commentContent.{$postId}";

        $this->validate(
            [$field => ['required', 'string', 'max:500']],
            ["{$field}.required" => 'Escreva um comentário.'],
            [$field => 'comentário'],
        );

        if (! $socialService->addComment($postId, $this->commentContent[$postId])) {
            $this->dispatch('toast', message: 'Erro ao enviar comentário.', type: 'error');

            return;
        }

        unset($this->commentContent[$postId]);
        $this->dispatch('toast', message: 'Incentivo enviado!', type: 'success');
    }

    public function hidePost(int $postId, SocialService $socialService): void
    {
        if ($socialService->hidePost($postId)) {
            $this->dispatch('toast', message: 'Post ocultado!', type: 'success');
        } else {
            $this->dispatch('toast', message: 'Erro ao ocultar post.', type: 'error');
        }
    }

    public function openImage(int $postId): void
    {
        $this->fullscreenPostId = $postId;
    }

    public function closeImage(): void
    {
        $this->fullscreenPostId = null;
    }

    public function startEditing(int $postId): void
    {
        $post = SocialPost::query()->where('user_id', Auth::id())->findOrFail($postId);

        $this->resetValidation();
        $this->editingPostId = $post->id;
        $this->editContent = $post->content;
        $this->showEditModal = true;
    }

    public function updatePost(SocialService $socialService): void
    {
        $this->validateOnly('editContent');

        if ($this->editingPostId && $socialService->editPost($this->editingPostId, $this->editContent)) {
            $this->dispatch('toast', message: 'Post atualizado!', type: 'success');
        } else {
            $this->dispatch('toast', message: 'Erro ao atualizar post.', type: 'error');
        }

        $this->reset(['editingPostId', 'editContent', 'showEditModal']);
    }

    public function confirmDelete(int $postId): void
    {
        $this->deletingPostId = $postId;
        $this->showDeleteModal = true;
    }

    public function deletePost(SocialService $socialService): void
    {
        if ($this->deletingPostId && $socialService->deletePost($this->deletingPostId)) {
            $this->dispatch('toast', message: 'Post excluído!', type: 'success');
        } else {
            $this->dispatch('toast', message: 'Erro ao excluir post.', type: 'error');
        }

        $this->reset(['deletingPostId', 'showDeleteModal']);
    }

    public function startReport(int $postId): void
    {
        $this->resetValidation();
        $this->reset(['reportReason', 'reportDetails']);
        $this->reportingPostId = $postId;
        $this->showReportModal = true;
    }

    public function reportPost(SocialService $socialService): void
    {
        $this->validateOnly('reportReason');

        if ($this->reportingPostId && $socialService->reportPost($this->reportingPostId, $this->reportReason, $this->reportDetails)) {
            $this->dispatch('toast', message: 'Denúncia enviada!', type: 'success');
        } else {
            $this->dispatch('toast', message: 'Erro ao enviar denúncia.', type: 'error');
        }

        $this->reset(['reportingPostId', 'reportReason', 'reportDetails', 'showReportModal']);
    }
}
