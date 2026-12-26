<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Profile\Edit;
use App\Models\File;
use App\Models\SocialPost;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\FileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    public function test_account_deletion_removes_every_file_of_the_user(): void
    {
        config(['filesystems.default' => 'local']);
        Storage::fake('local');
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $other = User::factory()->create();
        $reply = SupportTicket::create(['name' => 'Ana', 'email' => $user->email, 'subject' => 'Outros', 'message' => 'Teste.', 'status' => 'pending'])
            ->replies()->create(['user_id' => $user->id, 'message' => 'Segue a foto.']);
        $owners = [$user, SocialPost::create(['user_id' => $user->id, 'content' => 'Trilha.']), $reply, $other];
        foreach ([...$owners, SocialPost::create(['user_id' => $other->id, 'content' => 'Serra.'])] as $owner) {
            app(FileService::class)->upload(UploadedFile::fake()->image('foto.png'), $owner);
        }
        [$avatar, $photo, $attachment, $otherAvatar, $otherPhoto] = File::query()->orderBy('id')->get()->all();

        Livewire::actingAs($user)->test(Edit::class)->set('password', self::PASSWORD)->call('deleteAccount')->assertRedirect('/');

        $this->assertModelMissing($user);
        foreach ([$avatar, $photo, $attachment] as $file) {
            $this->assertModelMissing($file);
            Storage::disk('local')->assertMissing($file->path);
        }
        foreach ([$otherAvatar, $otherPhoto] as $file) {
            $this->assertModelExists($file);
            Storage::disk('local')->assertExists($file->path);
        }
    }
}
