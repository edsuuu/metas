<div>
    <h1 class="page-title">
        @if ($socialUser)
            Escolha seu apelido
        @elseif ($isLogin)
            Entre na sua conta
        @else
            Crie sua conta
        @endif
    </h1>
    <p class="mt-2 text-muted">
        @if ($socialUser)
            É assim que seus amigos vão encontrar você.
        @elseif ($isLogin)
            Suas metas e sua ofensiva estão esperando.
        @else
            É grátis. Você só precisa de um apelido, um e-mail e uma senha.
        @endif
    </p>

    @error('message')
        <p role="alert" class="mt-6 rounded-xl bg-danger-soft p-4 font-bold text-danger">{{ $message }}</p>
    @enderror

    <form wire:submit="{{ $isLogin ? 'login' : 'register' }}" class="mt-8 space-y-5">
        @if (!$isLogin || $socialUser)
            <div>
                <x-input-label for="nickname" value="Apelido" />
                <x-text-input wire:model="nickname" id="nickname" type="text" autocomplete="username" maxlength="30"
                    placeholder="alpinista_urbano" aria-describedby="nickname-help" />
                <p id="nickname-help" class="mt-2 text-sm text-muted">De 3 a 30 letras sem acento, números ou _.</p>
                @error('nickname')
                    <p role="alert" class="field-error">{{ $message }}</p>
                @enderror
            </div>
        @endif

        @if (!$socialUser)
            <div>
                <x-input-label for="email" value="E-mail" />
                <x-text-input wire:model="email" id="email" type="email" autocomplete="email" />
                @error('email')
                    <p role="alert" class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <x-input-label for="password" value="Senha" />
                <x-text-input wire:model="password" id="password" type="password"
                    autocomplete="{{ $isLogin ? 'current-password' : 'new-password' }}" />
                @if (!$isLogin)
                    <p class="mt-2 text-sm text-muted">Mínimo de 8 caracteres, com letra maiúscula, minúscula, número e símbolo.</p>
                @endif
                @error('password')
                    <p role="alert" class="field-error">{{ $message }}</p>
                @enderror
                @if ($isLogin)
                    <a href="{{ route('password.request') }}" class="link-block mt-1" wire:navigate>Esqueci a senha</a>
                @endif
            </div>

            @if (!$isLogin)
                <div>
                    <x-input-label for="password_confirmation" value="Repita a senha" />
                    <x-text-input wire:model="password_confirmation" id="password_confirmation" type="password"
                        autocomplete="new-password" />
                </div>
            @endif
        @endif

        <x-primary-button wire:loading.attr="disabled" class="w-full">
            {{ $socialUser ? 'Concluir cadastro' : ($isLogin ? 'Entrar' : 'Criar conta') }}
        </x-primary-button>
    </form>

    @if (!$socialUser)
        <a href="{{ route('auth.google') }}" class="btn btn-secondary mt-3 w-full px-3">
            <svg class="size-5" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4" />
                <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853" />
                <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05" />
                <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335" />
            </svg>
            Continuar com Google
        </a>

        <p class="mt-6 flex flex-wrap items-center gap-x-2">
            {{ $isLogin ? 'Ainda não tem conta?' : 'Já tem conta?' }}
            <button type="button" wire:click="toggleMode" class="link-block">
                {{ $isLogin ? 'Cadastre-se' : 'Fazer login' }}
            </button>
        </p>
    @endif

    <p class="mt-6 border-t border-line pt-5 text-sm text-muted">
        Ao continuar, você concorda com os
        <a href="{{ route('legal.terms.index') }}" class="link">Termos de Uso</a>
        e a
        <a href="{{ route('legal.privacy') }}" class="link">Política de Privacidade</a>.
    </p>
</div>
