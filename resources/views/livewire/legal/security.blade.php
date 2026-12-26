<x-legal-page title="Segurança"
    intro="Entenda como protegemos suas metas e sua privacidade, e o que você pode fazer pela sua conta."
    :sections="[
        'infraestrutura' => 'Infraestrutura e firewalls',
        'criptografia' => 'Criptografia',
        'backup' => 'Backups e resiliência',
        'boas-praticas' => 'Como manter sua conta segura',
    ]">
    <section id="infraestrutura">
        <h2>1. Infraestrutura e firewalls</h2>
        <p>Nossa infraestrutura é hospedada em centros de dados que possuem certificações rigorosas de segurança (ISO 27001, SOC 2). Utilizamos múltiplas camadas de proteção perimetral para garantir que apenas tráfego legítimo chegue aos nossos servidores.</p>
        <h3>Firewalls inteligentes (WAF)</h3>
        <p>Proteção ativa contra ataques de negação de serviço (DDoS) e injeções de código em tempo real.</p>
        <h3>Isolamento de redes</h3>
        <p>Seus dados sensíveis residem em redes isoladas, sem acesso direto pela internet pública.</p>
    </section>

    <section id="criptografia">
        <h2>2. Criptografia</h2>
        <ul>
            <li><strong>Trânsito:</strong> toda comunicação entre seu dispositivo e nossos servidores é protegida via TLS 1.3 de 256 bits.</li>
            <li><strong>Senhas:</strong> nunca são armazenadas em texto simples; utilizamos algoritmos de hashing com salt individual.</li>
        </ul>
    </section>

    <section id="backup">
        <h2>3. Backups e resiliência</h2>
        <p>Realizamos backups incrementais a cada 15 minutos e backups completos diariamente. Todos os backups são replicados geograficamente em três regiões distintas para garantir a continuidade do serviço mesmo em desastres em larga escala.</p>
    </section>

    <section id="boas-praticas">
        <h2>4. Como manter sua conta segura</h2>
        <h3>Use senhas fortes e únicas</h3>
        <p>Evite datas de aniversário ou sequências simples. Recomendamos o uso de um gerenciador de senhas para criar combinações complexas.</p>
        <h3>Identificou algo suspeito?</h3>
        <p>Escreva para <a class="link" href="mailto:security@everest.app">security@everest.app</a>.</p>
    </section>
</x-legal-page>
