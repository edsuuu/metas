<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Profile\Edit;
use App\Models\SocialPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class ProfileTest extends TestCase
{
    use RefreshDatabase;

    private const string PASSWORD = 'Escalada#2026';

    public function test_user_changes_the_name(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Edit::class)
            ->assertSet('name', $user->name)
            ->set('name', '')
            ->call('updateProfile')
            ->assertHasErrors('name')
            ->set('name', 'Ana Exemplo')
            ->call('updateProfile')
            ->assertHasNoErrors()
            ->assertDispatched('toast', type: 'success');

        $this->assertSame('Ana Exemplo', $user->refresh()->name);
    }

    public function test_account_deletion_asks_for_the_password_and_removes_the_data(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $other = User::factory()->create();
        $user->goals()->create(['title' => 'Correr 5 km', 'category' => 'saude'])->microTasks()->create(['title' => 'Correr 1 km']);
        SocialPost::create(['user_id' => $user->id, 'content' => 'Trilha.']);

        $page = Livewire::actingAs($user)->test(Edit::class)
            ->set('password', 'errada')
            ->call('deleteAccount')
            ->assertHasErrors('password');
        $this->assertModelExists($user);

        $page->set('password', self::PASSWORD)->call('deleteAccount')->assertHasNoErrors()->assertRedirect('/');
        $this->assertGuest();
        $this->assertModelMissing($user);
        $this->assertModelExists($other);
        foreach (['goals', 'micro_tasks', 'social_posts'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }
}
