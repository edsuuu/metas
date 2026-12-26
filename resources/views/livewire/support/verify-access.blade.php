<div>
    <h1 class="page-title">Digite o código</h1>
    <p class="mt-2 text-muted">Enviamos um código de acesso para <strong class="wrap-anywhere text-ink">{{ $email }}</strong>.</p>

    <form wire:submit="submit" class="mt-8 space-y-5">
        <div>
            <x-input-label for="code" value="Código de 6 dígitos" />
            <x-text-input id="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6"
                wire:model="code" x-data x-mask="999999" class="text-center text-2xl! font-extrabold tracking-[0.4em]" />
            @error('code')
                <p role="alert" class="field-error">{{ $message }}</p>
            @enderror
        </div>
        <x-primary-button wire:loading.attr="disabled" class="w-full">Confirmar acesso</x-primary-button>
    </form>

    <p class="mt-4 flex flex-wrap items-center gap-x-2">
        Não recebeu?
        <a href="{{ route('support.my-tickets') }}" class="link-block" wire:navigate>Tentar de novo</a>
    </p>
</div>
