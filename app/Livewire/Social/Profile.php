<?php

namespace App\Livewire\Social;

use App\Livewire\Social\Concerns\ManagesPosts;
use App\Models\User;
use App\Models\SocialPost;
use App\Models\Friendship;
use App\Services\ExperienceService;
use App\Services\SocialService;
use App\Services\StreakService;
use App\Services\FileService;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class Profile extends Component
{
    use ManagesPosts;
    use WithFileUploads;

    public ?string $identifier = null;
    public ?User $profileUser = null;
    public $avatar;

    // Post interaction states
    public array $commentContent = [];

    public function mount(?string $identifier = null): void
    {
        $this->identifier = $identifier ?: (Auth::user()->nickname ?: Auth::id());
        $this->loadUser();
    }

    public function loadUser(): void
    {
        $query = User::query()
            ->with(['experiences', 'goals.microTasks'])
            ->withCount(['goals' => function($q) {
                $q->where('status', 'completed');
            }]);

        if (is_numeric($this->identifier)) {
            $this->profileUser = $query->find($this->identifier);
        } else {
            $this->profileUser = $query->where('nickname', $this->identifier)->first();
        }

        if (!$this->profileUser && Auth::check() && !$this->identifier) {
            $this->profileUser = $query->find(Auth::id());
        }

        if (!$this->profileUser) {
            abort(404);
        }
    }

    protected function rules(): array
    {
        return [
            'editContent' => 'required|string|max:1000',
            'reportReason' => 'required|string',
            'avatar' => 'nullable|image|max:2048',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'editContent' => 'conteúdo do post',
            'reportReason' => 'motivo da denúncia',
            'avatar' => 'foto de perfil',
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => 'O campo :attribute é obrigatório.',
            'max' => 'O campo :attribute não pode ter mais que :max caracteres.',
            'image' => 'O arquivo deve ser uma imagem.',
        ];
    }

    public function submitComment(int $postId, SocialService $socialService): void
    {
        if (empty($this->commentContent[$postId] ?? '')) return;

        $content = $this->commentContent[$postId];
        $socialService->addComment($postId, $content);

        unset($this->commentContent[$postId]);
        $this->dispatch('toast', message: 'Comentário adicionado!', type: 'success');
    }

    public function toggleFollow(SocialService $socialService): void
    {
        if ($this->profileUser->id === Auth::id()) return;

        $isFollowing = Friendship::query()
            ->where(function($q) {
                $q->where('user_id', Auth::id())->where('friend_id', $this->profileUser->id);
            })
            ->orWhere(function($q) {
                $q->where('user_id', $this->profileUser->id)->where('friend_id', Auth::id());
            })
            ->where('status', 'accepted')
            ->exists();

        if ($isFollowing) {
            $socialService->removeFriend($this->profileUser->id);
            $this->dispatch('toast', message: 'Você parou de seguir este usuário.', type: 'success');
        } else {
            $socialService->sendRequest($this->profileUser->id);
            $this->dispatch('toast', message: 'Convite enviado!', type: 'success');
        }

        $this->loadUser(); // Refresh user data to update is_following
    }

    public function updatedAvatar(FileService $fileService): void
    {
        $this->validate([
            'avatar' => 'image|max:2048', // 2MB
        ]);

        try {
            if ($this->profileUser->avatar) {
                $fileService->delete($this->profileUser->avatar);
            }

            $fileService->upload($this->avatar, $this->profileUser, 'avatars');
            
            $this->dispatch('toast', message: 'Avatar atualizado!', type: 'success');
            $this->loadUser();
        } catch (\Exception $e) {
            Log::error('Erro ao atualizar avatar no Livewire: ' . $e->getMessage());
            $this->dispatch('toast', message: 'Erro ao atualizar avatar.', type: 'error');
        }
    }

    public function render(SocialService $socialService, StreakService $streakService, ExperienceService $experienceService): \Illuminate\View\View
    {
        $userId = Auth::id();
        $isOwnProfile = $userId === $this->profileUser->id;

        // Streak info
        $streak = $streakService->getGlobalStreak($this->profileUser);

        // XP info (Aligned with Dashboard)
        $currentXp = $this->profileUser->current_xp ?? 0;
        $level = $experienceService->calculateLevel($currentXp);
        $nextLevelThreshold = $experienceService->getNextLevelXp($level);
        $previousLevelThreshold = $level > 1 ? $experienceService->getNextLevelXp($level - 1) : 0;

        $levelXp = $currentXp - $previousLevelThreshold;
        $levelTarget = $nextLevelThreshold - $previousLevelThreshold;
        $progressPercentage = $levelTarget > 0 ? (int) min(100, round(($levelXp / $levelTarget) * 100)) : 0;

        $xpInfo = [
            'current' => $currentXp,
            'level' => $level,
            'levelXp' => $levelXp,
            'levelTarget' => $levelTarget,
            'progressPercentage' => $progressPercentage,
        ];

        // Is following
        $isFollowing = Friendship::query()
            ->where(function($q) {
                $q->where('user_id', Auth::id())->where('friend_id', $this->profileUser->id);
            })
            ->orWhere(function($q) {
                $q->where('user_id', $this->profileUser->id)->where('friend_id', Auth::id());
            })
            ->where('status', 'accepted')
            ->orWhere(function($q) {
                $q->where('user_id', Auth::id())->where('friend_id', $this->profileUser->id)->where('status', 'pending');
            })
            ->exists();

        // Posts
        $posts = SocialPost::query()
            ->with(['user', 'files', 'comments.user'])
            ->withCount(['likes', 'comments'])
            ->withExists(['likes as is_liked' => function($q) use ($userId) {
                $q->where('user_id', $userId);
            }])
            ->where('user_id', $this->profileUser->id)
            ->latest()
            ->get();

        return view('livewire.social.profile', [
            'isOwnProfile' => $isOwnProfile,
            'posts' => $posts,
            'fullscreenPost' => $posts->firstWhere('id', $this->fullscreenPostId),
            'streak' => $streak,
            'xpInfo' => $xpInfo,
            'isFollowing' => $isFollowing,
            'stats' => [
                'following' => $socialService->getFollowingCount($this->profileUser->id),
                'followers' => $socialService->getFollowersCount($this->profileUser->id),
            ],
            'isAdmin' => Auth::user()->hasAnyRole(['Administrador', 'Suporte']),
        ]);
    }
}
