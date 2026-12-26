<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\SocialPostUpdated;
use App\Livewire\Auth\LoginRegister;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Social\Discovery;
use App\Livewire\Social\Feed;
use App\Livewire\Social\Profile;
use App\Livewire\Support\MyTickets;
use App\Livewire\Support\TicketDetails;
use App\Livewire\Support\VerifyAccess;
use App\Models\File;
use App\Models\Friendship;
use App\Models\SocialPost;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\SocialService;
use App\Services\WebPushService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Minishlink\WebPush\WebPush;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

final class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private const string STRONG_PASSWORD = 'Escalada#2026';

    public function test_only_the_administrator_opens_the_log_viewer(): void
    {
        $this->seed(RoleSeeder::class);

        $this->get('/log-viewer')->assertForbidden();
        $this->getJson('/log-viewer/api/files')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/log-viewer')->assertForbidden();
        $this->actingAs($this->createUserWithRole('Suporte'))->get('/log-viewer')->assertForbidden();
        $this->actingAs($this->createUserWithRole('Administrador'))->get('/log-viewer')->assertOk();
    }

    public function test_profile_and_admin_send_the_visitor_to_login(): void
    {
        $this->seed(RoleSeeder::class);

        $this->get('/perfil')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/perfil')->assertOk();
        $this->get('/admin')->assertForbidden();
    }

    public function test_admin_role_is_checked_again_on_livewire_requests(): void
    {
        $this->seed(RoleSeeder::class);
        $support = $this->createUserWithRole('Suporte');

        $html = $this->actingAs($support)->get(route('admin.users.index'))->assertOk()->getContent();
        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);
        $snapshot = collect($matches[1])->map(fn (string $match): string => html_entity_decode($match, ENT_QUOTES))->first(fn (string $snapshot): bool => str_contains($snapshot, '"name":"admin.users"'));
        $this->assertNotNull($snapshot);

        $update = fn () => $this->withHeader('X-Livewire', '1')->postJson(app('livewire')->getUpdateUri(), [
            'components' => [['snapshot' => $snapshot, 'updates' => [], 'calls' => []]],
        ]);

        $update()->assertOk();
        $support->removeRole('Suporte');
        $this->actingAs($support->fresh());
        $update()->assertForbidden();
    }

    public function test_nobody_changes_the_avatar_of_another_user(): void
    {
        Storage::fake(config('filesystems.default'));
        $owner = User::factory()->create(['nickname' => 'dona_do_perfil']);

        Livewire::actingAs(User::factory()->create())->test(Profile::class, ['identifier' => 'dona_do_perfil'])
            ->set('avatar', UploadedFile::fake()->image('avatar.png'))
            ->assertForbidden();
        $this->assertNull($owner->fresh()->avatar);

        Livewire::actingAs($owner)->test(Profile::class)
            ->set('avatar', UploadedFile::fake()->image('avatar.png'))
            ->assertDispatched('toast', message: 'Avatar atualizado!', type: 'success');
        $this->assertNotNull($owner->fresh()->avatar);
    }

    #[DataProvider('verifiedSupportState')]
    public function test_visitor_does_not_forge_the_verified_support_email(string $property, mixed $value): void
    {
        $this->createTicket('vitima@example.test');

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(MyTickets::class)->set($property, $value);
    }

    public static function verifiedSupportState(): array
    {
        return ['isVerified' => ['isVerified', true], 'email' => ['email', 'vitima@example.test']];
    }

    public function test_asking_a_code_for_another_email_does_not_open_its_tickets(): void
    {
        Mail::fake();
        $own = $this->createTicket('visitante@example.test');
        $other = $this->createTicket('vitima@example.test');
        session(['support_email' => 'visitante@example.test', 'support_verified' => true]);

        Livewire::test(MyTickets::class)->assertSee($own->protocol)->assertDontSee($other->protocol)
            ->set('requestedEmail', 'vitima@example.test')
            ->assertDontSee($other->protocol)
            ->call('requestAccess')
            ->assertRedirect(route('support.verify.view'));

        $this->assertFalse(session('support_verified', false));
        Livewire::test(MyTickets::class)->assertDontSee($other->protocol);
        Livewire::test(TicketDetails::class, ['protocol' => $other->protocol])->assertRedirect(route('support.my-tickets'));
    }

    public function test_the_right_code_opens_the_tickets_of_the_requested_email(): void
    {
        Mail::fake();
        $ticket = $this->createTicket('visitante@example.test');

        Livewire::test(MyTickets::class)->set('requestedEmail', 'visitante@example.test')->call('requestAccess');
        Livewire::test(VerifyAccess::class)
            ->assertSee('visitante@example.test')
            ->set('code', (string) session('support_access_code'))
            ->call('submit')
            ->assertRedirect(route('support.my-tickets'));

        Livewire::test(MyTickets::class)->assertSee($ticket->protocol);
        Livewire::test(TicketDetails::class, ['protocol' => $ticket->protocol])->assertOk()->assertNoRedirect();
        $this->assertNull(session('support_access_code'));
    }

    public function test_support_code_expires_after_fifteen_minutes(): void
    {
        Mail::fake();
        Livewire::test(MyTickets::class)->set('requestedEmail', 'visitante@example.test')->call('requestAccess');
        $code = (string) session('support_access_code');

        $this->travel(16)->minutes();

        Livewire::test(VerifyAccess::class)->set('code', $code)->call('submit')
            ->assertHasErrors('code')->assertSee('Código expirado')->assertNoRedirect();
        $this->assertNull(session('support_verified'));
    }

    public function test_failed_upload_keeps_the_previous_avatar(): void
    {
        Storage::fake(config('filesystems.default'));
        $user = User::factory()->create();
        $page = Livewire::actingAs($user)->test(Profile::class, ['identifier' => $user->nickname]);
        $page->set('avatar', UploadedFile::fake()->image('first.png'));
        $previous = $user->fresh()->avatar;
        $this->assertNotNull($previous);

        File::creating(fn () => throw new \RuntimeException('disco cheio'));
        $page->set('avatar', UploadedFile::fake()->image('second.png'));

        $this->assertTrue($previous->is($user->fresh()->avatar));
        Storage::disk($previous->disk)->assertExists($previous->path);
    }

    public function test_account_with_unconfirmed_email_opens_its_tickets_only_with_the_code(): void
    {
        Mail::fake();
        $ticket = $this->createTicket('visitante@example.test');
        Livewire::test(LoginRegister::class)
            ->set('nickname', 'conta_nova')
            ->set('email', 'visitante@example.test')
            ->set('password', self::STRONG_PASSWORD)
            ->set('password_confirmation', self::STRONG_PASSWORD)
            ->call('register')
            ->assertHasNoErrors();
        $user = auth()->user();
        $this->assertFalse($user->hasVerifiedEmail());
        $authorize = Broadcast::driver()->getChannels()['support.{ticketId}'];

        $page = Livewire::test(MyTickets::class)
            ->assertDontSee($ticket->protocol)
            ->assertSet('isVerified', false)
            ->assertSet('requestedEmail', 'visitante@example.test');
        Livewire::test(TicketDetails::class, ['protocol' => $ticket->protocol])->assertRedirect(route('support.my-tickets'));
        $this->assertFalse($authorize($user, $ticket->id));

        $page->call('requestAccess')->assertRedirect(route('support.verify.view'));
        Livewire::test(VerifyAccess::class)->set('code', (string) session('support_access_code'))->call('submit')->assertHasNoErrors();

        Livewire::test(MyTickets::class)->assertSee($ticket->protocol);
        Livewire::test(TicketDetails::class, ['protocol' => $ticket->protocol])->assertOk()->assertNoRedirect()->assertSee('Mensagem de teste.');
    }

    public function test_ticket_owner_ignores_the_case_of_the_email_but_not_the_accents(): void
    {
        $ticket = $this->createTicket('Joao@Example.test');
        $accented = $this->createTicket('joão@example.test');
        $owner = User::factory()->create(['email' => 'joao@example.test']);
        $authorize = Broadcast::driver()->getChannels()['support.{ticketId}'];

        Livewire::actingAs($owner)->test(MyTickets::class)->assertSee($ticket->protocol)->assertDontSee($accented->protocol);
        Livewire::test(TicketDetails::class, ['protocol' => $ticket->protocol])->assertOk();
        Livewire::test(TicketDetails::class, ['protocol' => $accented->protocol])->assertForbidden();
        $this->assertTrue($authorize($owner, $ticket->id));
        $this->assertFalse($authorize($owner, $accented->id));
    }

    public function test_sixth_support_code_attempt_is_blocked_even_when_right(): void
    {
        session(['support_pending_email' => 'visitante@example.test', 'support_access_code' => '123456', 'support_code_expires_at' => now()->addMinutes(15)->timestamp]);
        $page = Livewire::test(VerifyAccess::class);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $page->set('code', '000000')->call('submit')->assertHasErrors('code')->assertSee('Código inválido.');
        }

        $page->set('code', '123456')->call('submit')->assertHasErrors('code')->assertSee('Muitas tentativas')->assertNoRedirect();
        $this->assertFalse(session('support_verified', false));
    }

    public function test_fourth_support_code_in_ten_minutes_is_not_sent(): void
    {
        for ($request = 1; $request <= 3; $request++) {
            Livewire::test(MyTickets::class)->set('requestedEmail', 'visitante@example.test')->call('requestAccess')->assertHasNoErrors();
        }

        Livewire::test(MyTickets::class)->set('requestedEmail', 'VISITANTE@example.test')->call('requestAccess')
            ->assertHasErrors('requestedEmail')
            ->assertNoRedirect();
        $this->assertCount(3, app('mailer')->getSymfonyTransport()->messages());

        $this->travel(11)->minutes();
        Livewire::test(MyTickets::class)->set('requestedEmail', 'visitante@example.test')->call('requestAccess')->assertHasNoErrors();
    }

    public function test_sixth_login_attempt_is_blocked_even_with_the_right_password(): void
    {
        $user = User::factory()->create(['password' => self::STRONG_PASSWORD]);
        $page = Livewire::test(LoginRegister::class)->set('email', $user->email);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $page->set('password', 'errada')->call('login')->assertHasErrors('email');
        }

        $page->set('password', self::STRONG_PASSWORD)->call('login')->assertHasErrors('email')->assertSee('Muitas tentativas');
        $this->assertGuest();
        $this->assertDatabaseHas('security_events', ['event_type' => 'lockout', 'details->email' => $user->email]);

        $this->travel(2)->minutes();
        $page->call('login')->assertHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_client_does_not_inject_a_social_user(): void
    {
        Mail::fake();
        $page = Livewire::test(LoginRegister::class)->set('nickname', 'invasor')->set('email', 'vitima@example.test');

        try {
            $page->set('socialUser', ['google_id' => '1', 'email' => 'vitima@example.test'])->call('register');
            $this->fail('A propriedade aceitou o valor do cliente.');
        } catch (CannotUpdateLockedPropertyException) {
            $this->assertDatabaseCount('users', 0);
        }

        Livewire::test(LoginRegister::class)->set('nickname', 'invasor')->set('email', 'vitima@example.test')
            ->call('register')
            ->assertHasErrors('password');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_registration_uses_the_email_from_the_session(): void
    {
        Mail::fake();
        session(['social_user' => ['google_id' => '42', 'name' => 'João da Silva', 'email' => 'joao@example.test', 'avatar_url' => null]]);

        Livewire::test(LoginRegister::class)
            ->assertSet('nickname', 'joao_da_silva')
            ->set('email', 'vitima@example.test')
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $user = User::query()->sole();
        $this->assertSame('joao@example.test', $user->email);
        $this->assertSame('42', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_registration_survives_a_failure_to_send_the_welcome_email(): void
    {
        Mail::shouldReceive('to->send')->once()->andThrow(new TransportException('Falha de teste.'));

        Livewire::test(LoginRegister::class)
            ->set('nickname', 'alpinista_1')
            ->set('email', 'nova@example.test')
            ->set('password', self::STRONG_PASSWORD)
            ->set('password_confirmation', self::STRONG_PASSWORD)
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs(User::query()->sole());
    }

    public function test_register_and_reset_refuse_a_weak_password(): void
    {
        Mail::fake();
        $register = Livewire::test(LoginRegister::class)
            ->set('nickname', 'alpinista_1')
            ->set('email', 'nova@example.test')
            ->set('password', 'senhafraca')
            ->set('password_confirmation', 'senhafraca')
            ->call('register')
            ->assertHasErrors('password');
        $register->set('password', self::STRONG_PASSWORD)
            ->set('password_confirmation', self::STRONG_PASSWORD)
            ->call('register')
            ->assertHasNoErrors();

        $user = User::query()->sole();
        $this->assertNull($user->email_verified_at);
        Livewire::test(ResetPassword::class, ['token' => Password::createToken($user), 'email' => $user->email])
            ->set('password', 'senhafraca')
            ->set('password_confirmation', 'senhafraca')
            ->call('submit')
            ->assertHasErrors('password')
            ->set('password', 'Cume#Novo2026')
            ->set('password_confirmation', 'Cume#Novo2026')
            ->call('submit')
            ->assertHasNoErrors();
    }

    #[DataProvider('invalidNicknames')]
    public function test_register_refuses_an_invalid_nickname(string $nickname): void
    {
        Livewire::test(LoginRegister::class)->set('nickname', $nickname)->call('register')->assertHasErrors('nickname');
    }

    public static function invalidNicknames(): array
    {
        return [
            'curto' => ['ab'],
            'longo' => [str_repeat('a', 31)],
            'só números' => ['12345'],
            'espaço' => ['ana maria'],
            'barra' => ['ana/maria'],
            'acento' => ['joão'],
        ];
    }

    public function test_feed_event_and_serialized_user_do_not_carry_personal_data(): void
    {
        $user = User::factory()->create([
            'last_ip' => '203.0.113.7',
            'google_id' => 'google-42',
            'location_metadata' => ['bairro' => 'Centro'],
        ]);
        $post = SocialPost::create(['user_id' => $user->id, 'content' => 'Trilha.']);

        $this->assertSame(['post_id' => $post->id], (new SocialPostUpdated($post->id))->broadcastWith());
        $this->assertEmpty(array_intersect(['email', 'last_ip', 'google_id', 'location_metadata'], array_keys($user->toArray())));
    }

    public function test_push_only_reaches_valid_subscriptions_of_the_user(): void
    {
        config(['webpush.vapid.public_key' => 'teste', 'webpush.vapid.private_key' => 'teste']);
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->createPushSubscription($user, 'proprio', now()->addDay());
        $this->createPushSubscription($user, 'vencido', now()->subDay());
        $this->createPushSubscription($other, 'alheio', now()->addDay());

        $endpoints = [];
        $webPush = Mockery::mock(WebPush::class);
        $webPush->shouldReceive('queueNotification')->andReturnUsing(function ($subscription) use (&$endpoints): void {
            $endpoints[] = $subscription->getEndpoint();
        });
        $webPush->shouldReceive('flush')->andReturnUsing(fn () => yield from []);
        $service = new WebPushService();
        (new ReflectionProperty($service, 'webPush'))->setValue($service, $webPush);

        $service->sendToUser($user, ['title' => 'Teste', 'body' => 'Teste']);

        $this->assertSame(['https://push.example.test/proprio'], $endpoints);
    }

    public function test_ticket_channel_authorizes_staff_and_the_ticket_owner(): void
    {
        $this->seed(RoleSeeder::class);
        $owner = User::factory()->create();
        $ticket = $this->createTicket($owner->email);
        $authorize = Broadcast::driver()->getChannels()['support.{ticketId}'];

        $this->assertTrue($authorize($this->createUserWithRole('Administrador'), $ticket->id));
        $this->assertTrue($authorize($this->createUserWithRole('Suporte'), $ticket->id));
        $this->assertTrue($authorize($owner, $ticket->id));
        $this->assertFalse($authorize(User::factory()->create(), $ticket->id));
        $this->assertFalse($authorize($owner, $ticket->id + 1));
    }

    public function test_friend_request_refuses_self_and_unknown_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $page = Livewire::actingAs($user)->test(Discovery::class);

        foreach ([$user->id, 999_999] as $invalidId) {
            $page->call('sendRequest', $invalidId)->assertDispatched('toast', type: 'error');
        }
        $this->assertDatabaseCount('friendships', 0);

        $page->call('sendRequest', $other->id)->assertDispatched('toast', message: 'Convite enviado!', type: 'success');
        $this->assertDatabaseCount('friendships', 1);
    }

    public function test_only_author_and_accepted_friends_interact_with_a_post(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create();
        $post = SocialPost::create(['user_id' => $author->id, 'content' => 'Trilha.']);
        $friendship = Friendship::create(['user_id' => $author->id, 'friend_id' => $reader->id, 'status' => 'pending']);
        $service = app(SocialService::class);
        $this->actingAs($reader);
        $tables = ['social_post_likes', 'social_post_comments', 'social_post_hides', 'social_post_reports'];

        $this->assertFalse($service->toggleLike($post->id));
        $this->assertNull($service->addComment($post->id, 'Oi.'));
        $this->assertNull($service->hidePost($post->id));
        $this->assertNull($service->reportPost($post->id, 'spam'));
        $this->assertFalse($service->toggleLike(999_999));
        foreach ($tables as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        Livewire::test(Profile::class, ['identifier' => (string) $author->id])
            ->assertSee('Trilha.')
            ->assertDontSeeHtml("submitComment({$post->id})")
            ->assertDontSeeHtml("startReport({$post->id})");

        $friendship->update(['status' => 'accepted']);

        $this->assertTrue($service->toggleLike($post->id));
        $this->assertNotNull($service->addComment($post->id, 'Oi.'));
        $this->assertNotNull($service->hidePost($post->id));
        $this->assertNotNull($service->reportPost($post->id, 'spam'));
        Livewire::test(Profile::class, ['identifier' => (string) $author->id])
            ->assertSeeHtml("submitComment({$post->id})")
            ->assertSeeHtml("startReport({$post->id})");

        $this->actingAs($author);
        $this->assertTrue($service->toggleLike($post->id));
    }

    #[DataProvider('postComponents')]
    public function test_comment_is_limited_to_500_characters(string $component): void
    {
        $user = User::factory()->create();
        $post = SocialPost::create(['user_id' => $user->id, 'content' => 'Trilha.']);

        Livewire::actingAs($user)->test($component)
            ->set("commentContent.{$post->id}", str_repeat('a', 501))
            ->call('submitComment', $post->id)
            ->assertHasErrors("commentContent.{$post->id}")
            ->set("commentContent.{$post->id}", str_repeat('a', 500))
            ->call('submitComment', $post->id)
            ->assertHasNoErrors();
        $this->assertDatabaseCount('social_post_comments', 1);
    }

    public static function postComponents(): array
    {
        return ['feed' => [Feed::class], 'perfil' => [Profile::class]];
    }

    public function test_user_search_escapes_wildcards_and_matches_the_whole_email(): void
    {
        $this->actingAs(User::factory()->create());
        $found = User::factory()->create(['name' => 'Carla Modelo', 'nickname' => 'carla_modelo', 'email' => 'carla@example.test']);
        User::factory(25)->create(['name' => 'Pessoa Repetida']);
        $service = app(SocialService::class);
        $search = fn (string $query): array => $service->searchUsers($query)->pluck('id')->all();

        $this->assertSame([$found->id], $search('arla Mod'));
        $this->assertSame([$found->id], $search('carla_'));
        $this->assertSame([$found->id], $search('carla@example.test'));
        $this->assertSame([], $search('carla@example'));
        $this->assertSame([], $search('%'));
        $this->assertCount(20, $search('Pessoa'));
    }

    public function test_file_is_streamed_with_private_cache_and_without_the_uploaded_name(): void
    {
        Storage::fake(config('filesystems.default'));
        Storage::disk('local')->put('uploads/foto.png', 'conteudo');
        $user = User::factory()->create();
        $file = $user->avatar()->create([
            'path' => 'uploads/foto.png',
            'disk' => 'local',
            'filename' => 'nome "enviado".png',
            'mime_type' => 'image/png',
        ]);

        $response = $this->get(route('files.show', $file->uuid))->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->assertSame('conteudo', $response->streamedContent());
        $this->assertTrue($response->baseResponse->headers->hasCacheControlDirective('private'));
        $this->assertSame('86400', $response->baseResponse->headers->getCacheControlDirective('max-age'));
        $this->assertStringNotContainsString('enviado', $response->headers->get('Content-Disposition'));
        $this->get(route('files.show', '00000000-0000-4000-8000-000000000000'))->assertNotFound();

        // Exclusão em cascata no banco, sem passar pelo model.
        User::query()->whereKey($user->id)->delete();
        $this->get(route('files.show', $file->uuid))->assertNotFound();
    }

    private function createUserWithRole(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    private function createTicket(string $email): SupportTicket
    {
        return SupportTicket::create([
            'name' => 'Visitante',
            'email' => $email,
            'subject' => 'Dúvida Técnica',
            'message' => 'Mensagem de teste.',
            'status' => 'pending',
        ]);
    }

    private function createPushSubscription(User $user, string $device, mixed $expiresAt): void
    {
        $user->pushSubscriptions()->create([
            'endpoint' => "https://push.example.test/{$device}",
            'public_key' => 'chave',
            'auth_token' => 'token',
            'expires_at' => $expiresAt,
        ]);
    }
}
