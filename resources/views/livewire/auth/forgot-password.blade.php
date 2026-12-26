<div>
    <h1 class="page-title">Esqueci a senha</h1>
    <p class="mt-2 text-muted">Informe seu e-mail e enviaremos um link para criar uma senha nova.</p>

    @if ($status)
        <p role="status" class="mt-6 rounded-xl bg-primary-soft p-4 font-bold text-primary-ink">{{ $status }}</p>
    @endif

    <form wire:submit="submit" class="mt-8 space-y-5">
        <div>
            <x-input-label for="email" value="E-mail" />
            <x-text-input wire:model="email" id="email" type="email" autocomplete="email" required />
            @error('email')
                <p role="alert" class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <x-primary-button wire:loading.attr="disabled" class="w-full">Enviar link</x-primary-button>
    </form>

    <a href="{{ route('login') }}" class="link-block mt-4" wire:navigate>Voltar para o login</a>
</div>
