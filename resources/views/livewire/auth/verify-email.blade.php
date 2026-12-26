<div>
    <h1 class="page-title">Verifique seu e-mail</h1>
    <p class="mt-2 text-muted">Abra o link que enviamos no cadastro. Se não chegou, olhe o spam ou peça outro.</p>

    @if (session('status') === 'verification-link-sent')
        <p role="status" class="mt-6 rounded-xl bg-primary-soft p-4 font-bold text-primary-ink">Enviamos um novo link.</p>
    @endif

    <div class="mt-8 space-y-3">
        <x-primary-button type="button" wire:click="sendVerification" wire:loading.attr="disabled" class="w-full">
            Reenviar link
        </x-primary-button>
        <button type="button" wire:click="logout" class="btn btn-quiet w-full">Sair</button>
    </div>
</div>
