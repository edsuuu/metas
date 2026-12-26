<div>
    <h1 class="page-title">Confirme sua senha</h1>
    <p class="mt-2 text-muted">Pedimos a senha de novo antes de abrir esta parte da conta.</p>

    <form wire:submit="confirm" class="mt-8 space-y-5">
        <div>
            <x-input-label for="password" value="Senha" />
            <x-text-input wire:model="password" id="password" type="password" autocomplete="current-password" required />
            @error('password')
                <p role="alert" class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <x-primary-button wire:loading.attr="disabled" class="w-full">Confirmar</x-primary-button>
        <livewire:auth.logout class="btn btn-quiet w-full" />
    </form>
</div>
