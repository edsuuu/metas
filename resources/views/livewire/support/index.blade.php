<div class="shell py-10 md:py-16">
    <h1 class="page-title">Ajuda e contato</h1>
    <p class="mt-2 max-w-[60ch] text-muted">Conte o que aconteceu. A resposta fica em Meus chamados, com o protocolo que você recebe ao enviar.</p>

    <div class="mt-8 grid items-start gap-8 lg:grid-cols-12 lg:gap-10">
        <div class="card p-5 sm:p-8 lg:col-span-8">
            @if ($sent)
                <div role="status">
                    <h2 class="text-2xl font-extrabold tracking-tight">Mensagem enviada!</h2>
                    <p class="mt-3 text-muted">
                        Guarde o protocolo. A resposta da equipe aparece em
                        <a href="{{ route('support.my-tickets') }}" class="link" wire:navigate>Meus chamados</a>.
                    </p>
                    <p class="mt-6 rounded-xl bg-primary-soft p-5">
                        Protocolo
                        <strong class="block text-2xl font-extrabold wrap-anywhere">{{ $protocol }}</strong>
                    </p>
                    <x-secondary-button wire:click="sendNew" class="mt-6">Enviar nova mensagem</x-secondary-button>
                </div>
            @else
                <h2 class="section-title">Escreva para a equipe</h2>
                <form wire:submit="submit" class="mt-6 grid gap-5 md:grid-cols-2">
                    <div>
                        <x-input-label for="name" value="Seu nome" />
                        <x-text-input type="text" id="name" wire:model="name" autocomplete="name" />
                        @error('name')
                            <p role="alert" class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <x-input-label for="email" value="Seu e-mail" />
                        <x-text-input type="email" id="email" wire:model="email" autocomplete="email" />
                        @error('email')
                            <p role="alert" class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="md:col-span-2">
                        <x-input-label for="subject" value="Assunto" />
                        <select id="subject" wire:model="subject" class="field">
                            <option value="Dúvida Técnica">Dúvida técnica</option>
                            <option value="Sugestão de Melhoria">Sugestão de melhoria</option>
                            <option value="Outros">Outros</option>
                        </select>
                        @error('subject')
                            <p role="alert" class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="md:col-span-2">
                        <x-input-label for="message" value="Mensagem" />
                        <textarea id="message" wire:model="message" rows="7" maxlength="5000" class="field"></textarea>
                        <p class="mt-2 text-right text-sm text-muted tabular-nums"><span x-text="$wire.message.length">{{ mb_strlen($message) }}</span> de 5000</p>
                        @error('message')
                            <p role="alert" class="field-error">{{ $message }}</p>
                        @enderror
                    </div>
                    <x-primary-button wire:loading.attr="disabled" class="md:col-span-2 md:justify-self-start">Enviar mensagem</x-primary-button>
                </form>
            @endif
        </div>

        <aside class="lg:col-span-4">
            <h2 class="section-title">Atalhos</h2>
            <ul class="mt-3 divide-y divide-line border-y border-line">
                <li class="py-4">
                    <a href="{{ route('support.my-tickets') }}" class="link-block" wire:navigate>Meus chamados</a>
                    <p class="text-muted">Acompanhe um pedido que você já abriu.</p>
                </li>
                <li class="py-4">
                    <a href="{{ route('password.request') }}" class="link-block" wire:navigate>Esqueci a senha</a>
                    <p class="text-muted">Receba um link para criar outra.</p>
                </li>
                <li class="py-4">
                    <a href="mailto:suporte@everest.app" class="link-block">suporte@everest.app</a>
                    <p class="text-muted">Assuntos gerais e parcerias.</p>
                </li>
            </ul>
        </aside>
    </div>
</div>
