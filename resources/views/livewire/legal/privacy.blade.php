<x-legal-page title="Coleta de dados"
    intro="Entenda exatamente quais informações o Everest processa para ajudar você a atingir seus objetivos."
    :sections="[
        'tipos-dados' => 'Quais dados coletamos',
        'finalidade' => 'Finalidade da coleta',
        'exclusao' => 'Exclusão e portabilidade',
    ]">
    <section id="tipos-dados">
        <h2>1. Quais dados coletamos?</h2>
        <p>Para o funcionamento pleno do Everest, dividimos a coleta em quatro categorias. A transparência sobre o que acessamos é fundamental para a confiança entre o usuário e a plataforma.</p>
        <dl class="mb-4 divide-y divide-line border-y border-line">
            @foreach ([
                ['Dados pessoais', 'Nome completo, endereço de e-mail, foto de perfil e fuso horário.', 'Necessário'],
                ['Dados de metas', 'Títulos de objetivos, prazos, sub-tarefas, anotações de progresso e frequência.', 'Necessário'],
                ['Dados de uso', 'Endereço IP, tipo de navegador e logs de erro.', 'Opcional*'],
                ['Dados sociais', 'Interações em metas compartilhadas (comentários e curtidas).', 'Opcional'],
            ] as [$category, $examples, $need])
                <div class="py-4 md:grid md:grid-cols-[11rem_1fr] md:gap-4">
                    <dt class="font-bold">{{ $category }}</dt>
                    <dd>{{ $examples }} <span class="block text-base text-muted">{{ $need }}</span></dd>
                </div>
            @endforeach
        </dl>
        <p class="text-base text-muted">* Dados de uso essenciais para segurança não podem ser desabilitados.</p>
    </section>

    <section id="finalidade">
        <h2>2. Finalidade da coleta</h2>
        <p>O Everest não comercializa seus dados. Cada informação coletada tem um propósito específico voltado para sua produtividade:</p>
        <ul>
            <li><strong>Personalização:</strong> ajustamos o algoritmo de lembretes baseados no seu fuso horário e histórico de conclusão.</li>
            <li><strong>Insights:</strong> geramos gráficos de desempenho baseados exclusivamente nos seus dados de metas.</li>
            <li><strong>Segurança:</strong> utilizamos dados de acesso para identificar tentativas de login suspeitas e proteger sua conta.</li>
            <li><strong>Suporte:</strong> dados técnicos nos ajudam a resolver bugs específicos que você possa encontrar na plataforma.</li>
        </ul>
    </section>

    <section id="exclusao">
        <h2>3. Exclusão e portabilidade</h2>
        <p>Acreditamos que você é o único dono dos seus dados. Por isso, oferecemos autonomia total sobre suas informações:</p>
        <h3>Exportar meus dados</h3>
        <p>Você pode solicitar um arquivo .JSON com todas as suas metas e histórico entrando em contato com nosso suporte via e-mail.</p>
        <h3>Excluir conta</h3>
        <p>Ao excluir sua conta, todos os dados são removidos de nossos servidores em até 30 dias, sem possibilidade de recuperação.</p>
        <p>Para tirar dúvidas sobre o processo, você pode entrar em contato através do e-mail <a class="link" href="mailto:privacy@everest.app">privacy@everest.app</a>.</p>
    </section>
</x-legal-page>
