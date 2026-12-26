<div>
    <h1 class="page-title">Editar perfil</h1>

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-12 lg:gap-10">
        <form wire:submit="updateProfile" class="card space-y-5 p-5 sm:p-8 lg:col-span-7">
            <h2 class="section-title">Seus dados</h2>
            <div>
                <x-input-label for="name" value="Nome" />
                <x-text-input id="name" type="text" wire:model="name" required maxlength="255" autocomplete="name" />
                @error('name')
                    <p role="alert" class="field-error">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <x-input-label for="email" value="E-mail" />
                <x-text-input id="email" type="email" value="{{ Auth::user()->email }}" disabled aria-describedby="email-help" />
                <p id="email-help" class="mt-2 text-sm text-muted">O e-mail não pode ser alterado.</p>
                @if ($mustVerifyEmail && !Auth::user()->hasVerifiedEmail())
                    <p class="mt-2 font-bold text-streak">
                        Seu e-mail ainda não foi verificado.
                        <a href="{{ route('verification.notice') }}" class="link">Verificar agora</a>
                    </p>
                @endif
            </div>
            <x-primary-button wire:loading.attr="disabled" class="w-full sm:w-auto">Salvar alterações</x-primary-button>
        </form>

        <div class="space-y-6 lg:col-span-5">
            <section class="card p-5 sm:p-8">
                <h2 class="section-title">Senha</h2>
                <p class="mt-2 mb-5 text-muted">Você vai precisar da senha atual.</p>
                <a href="{{ route('password.update') }}" class="btn btn-secondary" wire:navigate>Trocar senha</a>
            </section>

            <section class="card p-5 sm:p-8">
                <h2 class="section-title text-danger">Excluir conta</h2>
                <p class="mt-2 mb-5 text-muted">Metas, tarefas, postagens e amizades são apagadas junto. Não dá para desfazer.</p>
                <button type="button" wire:click="$set('showDeleteModal', true)"
                    class="btn border-danger text-danger hover:bg-danger-soft">Excluir minha conta</button>
            </section>
        </div>
    </div>

    <x-modal wire:model="showDeleteModal" aria-labelledby="delete-title">
        <form wire:submit="deleteAccount">
            <h2 id="delete-title" class="section-title">Excluir sua conta?</h2>
            <p class="mt-3 mb-5 text-muted">Digite sua senha para confirmar. Não dá para desfazer.</p>
            <x-input-label for="password" value="Senha" />
            <x-text-input id="password" type="password" wire:model="password" autocomplete="current-password" required />
            @error('password')
                <p role="alert" class="field-error">{{ $message }}</p>
            @enderror
            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">Cancelar</x-secondary-button>
                <x-danger-button type="submit" wire:loading.attr="disabled">Excluir permanentemente</x-danger-button>
            </div>
        </form>
    </x-modal>
</div>
