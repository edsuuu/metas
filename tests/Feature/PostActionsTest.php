<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Goals\Show;
use App\Livewire\Social\Feed;
use App\Livewire\Social\Profile;
use App\Models\SocialPost;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class PostActionsTest extends TestCase
{
    use RefreshDatabase;

    private const string CONTENT = "Primeira linha.\nSegunda com \"aspas\" e 'apóstrofo'.";

    public static function components(): array
    {
        return ['feed' => [Feed::class], 'perfil' => [Profile::class]];
    }

    #[DataProvider('components')]
    public function test_owner_edits_and_deletes_a_multiline_post(string $component): void
    {
        $user = User::factory()->create();
        $post = SocialPost::create(['user_id' => $user->id, 'content' => self::CONTENT]);

        $page = Livewire::actingAs($user)->test($component)
            ->call('startEditing', $post->id)
            ->assertSet('editContent', self::CONTENT)
            ->assertSet('showEditModal', true)
            ->set('editContent', '')
            ->call('updatePost')
            ->assertHasErrors('editContent')
            ->assertSet('showEditModal', true)
            ->set('editContent', 'Texto novo.')
            ->call('updatePost')
            ->assertSet('showEditModal', false)
            ->assertDispatched('toast', message: 'Post atualizado!', type: 'success');
        $this->assertSame('Texto novo.', $post->fresh()->content);

        $page->call('confirmDelete', $post->id)->call('deletePost')->assertSet('showDeleteModal', false);
        $this->assertNull($post->fresh());
    }

    #[DataProvider('components')]
    public function test_nobody_edits_or_deletes_the_post_of_another_user(string $component): void
    {
        $post = SocialPost::create(['user_id' => User::factory()->create()->id, 'content' => self::CONTENT]);
        $page = Livewire::actingAs(User::factory()->create())->test($component);

        $page->call('confirmDelete', $post->id)
            ->call('deletePost')
            ->assertDispatched('toast', message: 'Erro ao excluir post.', type: 'error');
        $this->assertNotNull($post->fresh());

        $this->expectException(ModelNotFoundException::class);
        $page->call('startEditing', $post->id);
    }

    public function test_notice_survives_the_redirect_after_deleting_a_goal(): void
    {
        $user = User::factory()->create();
        $goal = $user->goals()->create(['title' => 'Meta de teste', 'category' => 'saude']);

        Livewire::actingAs($user)->test(Show::class, ['uuid' => $goal->uuid])
            ->call('deleteGoal')
            ->assertRedirect(route('goals.index'));

        $this->assertNull($goal->fresh());
        $this->get(route('goals.index'))->assertSee('data-toast', false)->assertSee('da com sucesso!', false);
    }
}
