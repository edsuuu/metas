<div class="shell py-10 md:py-16">
    <div class="grid items-start gap-8 lg:grid-cols-12 lg:gap-10">
        <div class="lg:col-span-5">
            <h1 class="page-title">O Everest é gratuito</h1>
            <p class="mt-3 max-w-[50ch] text-lg text-muted">Existe um plano só, com tudo o que o app faz hoje. Não pedimos cartão.</p>
        </div>

        <section class="contours on-ink rounded-xl bg-ink p-6 text-white sm:p-10 lg:col-span-7">
            <h2 class="text-2xl font-extrabold">Plano gratuito</h2>
            <p class="mt-2 text-[3.5rem] leading-none font-extrabold tracking-tight">R$ 0</p>
            <ul class="mt-8 grid gap-x-8 gap-y-3 sm:grid-cols-2">
                @foreach ([
                    'Metas e tarefas sem limite',
                    'Ofensiva diária com lembrete por e-mail',
                    'XP e níveis',
                    'Amigos, postagens e comentários',
                    'Ranking entre amigos',
                    'Suporte com protocolo',
                ] as $feature)
                    <li class="flex gap-3">
                        <span class="icon text-primary" aria-hidden="true">check</span>
                        {{ $feature }}
                    </li>
                @endforeach
            </ul>
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-primary mt-8 w-full sm:w-auto" wire:navigate>Ir para o app</a>
            @else
                <a href="{{ route('register') }}" class="btn btn-primary mt-8 w-full sm:w-auto" wire:navigate>Criar conta grátis</a>
            @endauth
        </section>
    </div>

    <section class="mt-14 grid gap-6 lg:mt-20 lg:grid-cols-12 lg:gap-10">
        <h2 class="text-2xl font-extrabold tracking-tight lg:col-span-5">Perguntas comuns</h2>
        <dl class="divide-y divide-line border-y border-line lg:col-span-7">
            @foreach ([
                'Vou ser cobrado depois?' => 'Não há cobrança no app: nenhuma tela pede cartão ou pagamento.',
                'O que preciso para criar a conta?' => 'Apelido, e-mail e senha, ou sua conta Google.',
                'Quem vê minhas metas?' => 'Metas e tarefas só aparecem para você. Confirmar a ofensiva ou concluir uma meta com prazo publica uma postagem no seu perfil.',
                'Consigo apagar minha conta?' => 'Sim, em Editar perfil, confirmando com a sua senha. Metas, tarefas, postagens e amizades são apagadas junto.',
            ] as $question => $answer)
                <div class="py-5">
                    <dt class="text-lg font-bold">{{ $question }}</dt>
                    <dd class="mt-1 max-w-[65ch] text-muted">{{ $answer }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
</div>
