<div>
    <h1 class="page-title">Crie uma senha nova</h1>

    <form wire:submit="submit" class="mt-8 space-y-5">
        <div>
            <x-input-label for="email" value="E-mail" />
            <x-text-input wire:model="email" id="email" type="email" disabled />
            @error('email')
                <p role="alert" class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <x-input-label for="password" value="Senha nova" />
            <x-text-input wire:model="password" id="password" type="password" autocomplete="new-password" required />
            <p class="mt-2 text-sm text-muted">Mínimo de 8 caracteres, com letra maiúscula, minúscula, número e símbolo.</p>
            @error('password')
                <p role="alert" class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Repita a senha nova" />
            <x-text-input wire:model="password_confirmation" id="password_confirmation" type="password"
                autocomplete="new-password" required />
        </div>

        <x-primary-button wire:loading.attr="disabled" class="w-full">Salvar senha</x-primary-button>
    </form>
</div>
