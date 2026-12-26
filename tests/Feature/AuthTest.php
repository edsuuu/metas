<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\Auth\ConfirmPassword;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\LoginRegister;
use App\Livewire\Auth\Logout;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Auth\UpdatePassword;
use App\Livewire\Auth\VerifyEmail;
use App\Mail\WelcomeEmail;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Auth\Notifications\VerifyEmail as VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const string PASSWORD = 'Escalada#2026';

    private const string NEW_PASSWORD = 'Cume#Novo2026';

    #[DataProvider('entryScreens')]
    public function test_each_entry_address_opens_its_own_form(string $path, string $title): void
    {
        $this->get($path)->assertOk()->assertSee($title);
    }

    public static function entryScreens(): array
    {
        return [
            'login' => ['/login', 'Entre na sua conta'],
            'register' => ['/register', 'Crie sua conta'],
            'cadastro' => ['/cadastro', 'Crie sua conta'],
        ];
    }

    public function test_user_logs_in_and_out(): void
    {
        $user = $this->createUser();

        Livewire::test(LoginRegister::class)
            ->set('email', $user->email)
            ->set('password', self::PASSWORD)
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        Livewire::test(Logout::class)->call('logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_wrong_password_does_not_log_in(): void
    {
        $user = $this->createUser();

        Livewire::test(LoginRegister::class)
            ->set('email', $user->email)
            ->set('password', 'errada')
            ->call('login')
            ->assertHasErrors('email')
            ->assertNoRedirect();
        $this->assertGuest();
    }

    public function test_visitor_registers_and_receives_the_welcome_email(): void
    {
        Mail::fake();

        Livewire::test(LoginRegister::class)
            ->set('nickname', 'Alpinista_1')
            ->set('email', 'nova@example.test')
            ->set('password', self::PASSWORD)
            ->set('password_confirmation', self::PASSWORD)
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $user = User::query()->sole();
        $this->assertSame('alpinista_1', $user->nickname);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->assertAuthenticatedAs($user);
        Mail::assertSent(WelcomeEmail::class, 'nova@example.test');
    }

    public function test_register_refuses_a_taken_email_and_a_different_confirmation(): void
    {
        $user = $this->createUser();

        Livewire::test(LoginRegister::class)
            ->set('nickname', 'alpinista_1')
            ->set('email', $user->email)
            ->set('password', self::PASSWORD)
            ->set('password_confirmation', self::NEW_PASSWORD)
            ->call('register')
            ->assertHasErrors(['email' => 'unique', 'password' => 'confirmed']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_forgotten_password_is_reset_by_the_emailed_link(): void
    {
        Notification::fake();
        $user = $this->createUser();

        Livewire::test(ForgotPassword::class)->set('email', $user->email)->call('submit')->assertHasNoErrors();

        $token = '';
        Notification::assertSentTo($user, function (ResetPasswordNotification $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk()->assertSee('Crie uma senha nova');

        Livewire::test(ResetPassword::class, ['token' => $token, 'email' => $user->email])
            ->set('password', self::NEW_PASSWORD)
            ->set('password_confirmation', self::NEW_PASSWORD)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertRedirect(route('login'));
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->refresh()->password));
    }

    public function test_reset_refuses_an_invalid_token(): void
    {
        $user = $this->createUser();
        Password::createToken($user);

        Livewire::test(ResetPassword::class, ['token' => 'invalido', 'email' => $user->email])
            ->set('password', self::NEW_PASSWORD)
            ->set('password_confirmation', self::NEW_PASSWORD)
            ->call('submit')
            ->assertHasErrors('email');
        $this->assertTrue(Hash::check(self::PASSWORD, $user->refresh()->password));
    }

    public function test_password_change_asks_for_the_current_one(): void
    {
        $user = $this->createUser();
        $page = Livewire::actingAs($user)->test(UpdatePassword::class)
            ->set('current_password', 'errada')
            ->set('password', self::NEW_PASSWORD)
            ->set('password_confirmation', self::NEW_PASSWORD)
            ->call('update')
            ->assertHasErrors('current_password');
        $this->assertTrue(Hash::check(self::PASSWORD, $user->refresh()->password));

        $page->set('current_password', self::PASSWORD)->call('update')->assertHasNoErrors()->assertSee('Senha trocada.');
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->refresh()->password));
    }

    public function test_password_confirmation_accepts_only_the_right_one(): void
    {
        Livewire::actingAs($this->createUser())->test(ConfirmPassword::class)
            ->set('password', 'errada')
            ->call('confirm')
            ->assertHasErrors('password')
            ->set('password', self::PASSWORD)
            ->call('confirm')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));
        $this->assertNotNull(session('auth.password_confirmed_at'));
    }

    public function test_email_is_verified_only_by_the_right_link(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $link = fn (string $email): string => URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($email)]);

        Livewire::actingAs($user)->test(VerifyEmail::class)->call('sendVerification')->assertHasNoErrors();
        Notification::assertSentTo($user, VerifyEmailNotification::class);

        $this->get($link('outro@example.test'))->assertForbidden();
        $this->assertFalse($user->refresh()->hasVerifiedEmail());

        $this->get($link($user->email))->assertRedirect(route('dashboard') . '?verified=1');
        $this->assertTrue($user->refresh()->hasVerifiedEmail());
    }

    private function createUser(): User
    {
        return User::factory()->create(['password' => self::PASSWORD]);
    }
}
