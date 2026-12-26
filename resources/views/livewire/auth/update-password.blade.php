<div class="lg:max-w-2xl">
    <a href="{{ route('profile.edit') }}" class="btn btn-quiet mb-4 -ml-3" wire:navigate>
        <span class="icon" aria-hidden="true">arrow_back</span>
        Editar perfil
    </a>
    <h1 class="page-title">Trocar senha</h1>

    <form wire:submit="update" class="card mt-6 space-y-5 p-5 sm:p-8">
        @error('message')
            <p role="alert" class="rounded-xl bg-danger-soft p-4 font-bold text-danger">{{ $message }}</p>
        @enderror

        <div>
            <x-input-label for="current_password" value="Senha atual" />
            <x-text-input wire:model="current_password" id="current_password" type="password" autocomplete="current-password" />
            @error('current_password')
                <p role="alert" class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <x-input-label for="password" value="Senha nova" />
            <x-text-input wire:model="password" id="password" type="password" autocomplete="new-password" />
            <p class="mt-2 text-sm text-muted">Mínimo de 8 caracteres, com letra maiúscula, minúscula, número e símbolo.</p>
            @error('password')
                <p role="alert" class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Repita a senha nova" />
            <x-text-input wire:model="password_confirmation" id="password_confirmation" type="password" autocomplete="new-password" />
        </div>

        <div class="flex flex-wrap items-center gap-4">
            <x-primary-button wire:loading.attr="disabled" class="w-full sm:w-auto">Salvar senha</x-primary-button>
            @if (session('status') === 'password-updated')
                <p role="status" class="font-bold text-primary-ink">Senha trocada.</p>
            @endif
        </div>
    </form>
</div>
