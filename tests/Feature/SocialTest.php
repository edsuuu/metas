<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Social\Discovery;
use App\Livewire\Social\Feed;
use App\Livewire\Social\Profile;
use App\Models\Friendship;
use App\Models\SocialPost;
use App\Models\User;
use App\Services\SocialService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

final class SocialTest extends TestCase
{
    use RefreshDatabase;

    public function test_refusing_the_request_of_another_person_leaves_no_open_transaction(): void
    {
        [$sender, $receiver, $stranger] = User::factory(3)->create()->all();
        $friendship = Friendship::create(['user_id' => $sender->id, 'friend_id' => $receiver->id, 'status' => 'pending']);
        $level = DB::transactionLevel();
        $service = app(SocialService::class);

        $this->actingAs($stranger);
        $this->assertFalse($service->acceptRequest($friendship->id));
        $this->assertFalse($service->acceptRequest(999_999));
        $this->assertSame($level, DB::transactionLevel());
        $this->assertSame('pending', $friendship->fresh()->status);

        $this->actingAs($receiver);
        $this->assertTrue($service->acceptRequest($friendship->id));
        $this->assertSame($level, DB::transactionLevel());
        $this->assertSame('accepted', $friendship->fresh()->status);
    }

    public function test_either_side_ends_the_friendship(): void
    {
        [$sender, $receiver] = User::factory(2)->create()->all();

        foreach ([[$sender, $receiver], [$receiver, $sender]] as [$user, $friend]) {
            Friendship::create(['user_id' => $sender->id, 'friend_id' => $receiver->id, 'status' => 'accepted']);

            Livewire::actingAs($user)->test(Profile::class, ['identifier' => (string) $friend->id])
                ->assertSee('Parar de seguir')
                ->call('toggleFollow')
                ->assertSee('Adicionar amigo');
            $this->assertDatabaseCount('friendships', 0);
        }
    }

    public function test_feed_does_not_write_location_to_the_user(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Feed::class)->assertOk();

        $this->assertNull($user->fresh()->city);
        $this->assertNull($user->fresh()->last_ip);
    }

    public function test_post_needs_text_or_photo_and_has_a_limit(): void
    {
        Storage::fake(config('filesystems.default'));
        $page = Livewire::actingAs(User::factory()->create())->test(Feed::class);

        $page->set('content', '   ')->call('submitPost')->assertHasErrors('content');
        $page->set('content', str_repeat('a', 1001))->call('submitPost')->assertHasErrors('content');
        $page->set('content', 'Texto')->set('image', UploadedFile::fake()->create('nota.pdf', 10, 'application/pdf'))
            ->call('submitPost')
            ->assertHasErrors('image')
            ->assertSee('imagem');
        $this->assertDatabaseCount('social_posts', 0);

        $page->set('content', '')->set('image', UploadedFile::fake()->image('trilha.png'))->call('submitPost')->assertHasNoErrors();
        $page->set('content', str_repeat('a', 1000))->call('submitPost')->assertHasNoErrors()
            ->assertDispatched('toast', message: 'Postagem publicada!', type: 'success');
        $this->assertDatabaseCount('social_posts', 2);
        $this->assertDatabaseCount('files', 1);
    }

    public function test_feed_with_ten_posts_of_five_authors_uses_at_most_twelve_queries(): void
    {
        $user = User::factory()->create();
        $friends = User::factory(5)->create();
        User::factory(3)->create();
        foreach ($friends as $friend) {
            Friendship::create(['user_id' => $friend->id, 'friend_id' => $user->id, 'status' => 'accepted']);
            for ($number = 1; $number <= 2; $number++) {
                $post = SocialPost::create(['user_id' => $friend->id, 'content' => "Post {$number} de {$friend->id}"]);
                foreach ($friends as $commenter) {
                    $post->comments()->create(['user_id' => $commenter->id, 'content' => 'Boa!']);
                }
            }
        }

        DB::enableQueryLog();
        $page = Livewire::actingAs($user->fresh())->test(Feed::class);
        DB::flushQueryLog();
        $page->call('loadMore');
        $queries = array_column(DB::getQueryLog(), 'query');

        $this->assertCount(10, $page->viewData('posts'));
        $this->assertLessThanOrEqual(12, count($queries), implode(PHP_EOL, $queries));
    }

    public function test_explore_does_not_query_the_avatar_or_friendship_of_each_person(): void
    {
        $user = User::factory()->create();
        $countQueries = function (string $search) use ($user): int {
            DB::flushQueryLog();
            Livewire::actingAs($user->fresh())->test(Discovery::class, ['search' => $search])->assertOk();

            return count(DB::getQueryLog());
        };

        DB::enableQueryLog();
        User::factory()->create(['name' => 'Pessoa Um']);
        $suggestions = $countQueries('');
        $search = $countQueries('Pessoa');
        User::factory(8)->create(['name' => 'Pessoa Igual']);

        $this->assertSame($suggestions, $countQueries(''));
        $this->assertSame($search, $countQueries('Pessoa'));
    }

    public function test_explore_offers_the_invite_only_to_who_was_not_invited(): void
    {
        $user = User::factory()->create();
        $invited = User::factory()->create(['name' => 'Pessoa Convidada']);
        $other = User::factory()->create(['name' => 'Pessoa Nova']);
        Friendship::create(['user_id' => $user->id, 'friend_id' => $invited->id, 'status' => 'pending']);

        Livewire::actingAs($user)->test(Discovery::class, ['search' => 'Pessoa'])
            ->assertDontSeeHtml("sendRequest({$invited->id})")
            ->assertSeeHtml("sendRequest({$other->id})")
            ->assertSee('Já adicionado');
    }

    public function test_profile_loads_ten_posts_at_a_time_and_keeps_the_goal_count(): void
    {
        $user = User::factory()->create();
        $user->goals()->create(['title' => 'Feita', 'category' => 'saude', 'status' => 'completed']);
        for ($number = 1; $number <= 12; $number++) {
            SocialPost::create(['user_id' => $user->id, 'content' => "Post {$number}"]);
        }

        $page = Livewire::actingAs($user)->test(Profile::class)->assertSeeInOrder(['1', 'Metas batidas']);
        $this->assertCount(10, $page->viewData('posts'));
        $this->assertSame(1, $page->viewData('stats')['completedGoals']);

        $page->call('loadMore');
        $this->assertCount(12, $page->viewData('posts'));
        $this->assertFalse($page->viewData('posts')->hasMorePages());
        $this->assertSame(1, $page->viewData('stats')['completedGoals']);
    }
}
