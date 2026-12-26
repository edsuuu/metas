<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use App\Services\FileService;
use App\Mail\WelcomeEmail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class LoginRegister extends Component
{
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $nickname = ''; // Used for registration
    public string $name = ''; // Mapped to nickname
    public bool $remember = false;

    public bool $isLogin = true;

    #[Locked]
    public ?array $socialUser = null;

    protected $listeners = ['toggleAuthMode' => 'toggleMode'];

    public function mount()
    {
        $this->socialUser = session('social_user');

        if (request()->routeIs('register') || request()->routeIs('register.*')) {
            $this->isLogin = false;
        }

        if ($this->socialUser) {
            $this->isLogin = false;
            $this->email = $this->socialUser['email'] ?? '';
            $this->name = $this->socialUser['name'] ?? '';
            
            // Suggest nickname from name if available
            if (!empty($this->socialUser['name'])) {
                $this->nickname = Str::limit(Str::slug($this->socialUser['name'], '_'), 30, '');
            }
        }
    }

    public function toggleMode()
    {
        $this->isLogin = !$this->isLogin;
        $this->resetErrorBag();
    }

    public function login()
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($this->email) . '|' . request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            event(new Lockout(request()->merge(['email' => $this->email])));

            throw ValidationException::withMessages([
                'email' => trans('auth.throttle', ['seconds' => RateLimiter::availableIn($throttleKey)]),
            ]);
        }

        if (! Auth::attempt($this->only(['email', 'password']), $this->remember)) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($throttleKey);
        session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function register()
    {
        // Só a sessão diz quem o Google confirmou; o e-mail do formulário não vale nesse caso.
        $this->socialUser = session('social_user');
        $this->email = $this->socialUser['email'] ?? $this->email;
        $this->nickname = Str::lower(trim($this->nickname));
        $this->name = $this->nickname; // Sync name with nickname

        $rules = [
            'nickname' => ['required', 'string', 'regex:/^(?=.*[a-z])[a-z0-9_]{3,30}$/D', 'unique:users'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
        ];

        if (!$this->socialUser) {
            $rules['password'] = ['required', 'string', 'confirmed', Password::defaults()];
        }

        $this->validate($rules, [
            'nickname.regex' => 'Use de 3 a 30 caracteres: letras sem acento, números e _, com ao menos uma letra.',
        ]);

        DB::beginTransaction();

        try {
            Log::info('Tentativa de registro Livewire', [
                'has_social_user' => (bool) $this->socialUser,
                'email' => $this->email,
                'nickname' => $this->nickname
            ]);

            $userData = [
                'name' => $this->nickname,
                'nickname' => $this->nickname,
                'email' => $this->email,
                'password' => $this->socialUser ? null : Hash::make($this->password),
            ];

            if ($this->socialUser) {
                $userData['google_id'] = $this->socialUser['google_id'];
            }

            $user = User::query()->create($userData);

            if ($this->socialUser) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            if ($this->socialUser && !empty($this->socialUser['avatar_url'])) {
                app(FileService::class)->saveFromUrl($this->socialUser['avatar_url'], $user, 'avatar');
            }

            if ($this->socialUser) {
                session()->forget('social_user');
            }

            event(new Registered($user));

            Auth::login($user);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Erro ao registrar usuário Livewire: ' . $e->getMessage(), [
                'email' => $this->email,
                'nickname' => $this->nickname,
                'exception' => $e
            ]);

            $this->addError('message', 'Ocorreu um erro ao realizar o cadastro.');
            return;
        }

        try {
            Mail::to($user)->send(new WelcomeEmail($user));
        } catch (Throwable $exception) {
            Log::error('Erro ao enviar e-mail de boas-vindas.', ['user_id' => $user->id, 'exception' => $exception]);
        }

        return redirect(route('dashboard'));
    }

    public function render()
    {
        return view('livewire.auth.login-register');
    }
}
