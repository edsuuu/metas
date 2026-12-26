<x-legal-page title="Termos de Serviço e Política de Privacidade"
    intro="Transparência é a base da nossa jornada. Saiba como protegemos seus dados e quais são nossos compromissos mútuos."
    :sections="[
        'introducao' => 'Introdução',
        'coleta' => 'Coleta de dados',
        'cookies' => 'Uso de cookies',
        'seguranca' => 'Segurança da informação',
        'responsabilidades' => 'Responsabilidades',
    ]">
    <p class="text-base text-muted">Última atualização: 24 de maio de 2024</p>

    <section id="introducao">
        <h2>1. Introdução</h2>
        <p>Bem-vindo ao Everest. Ao utilizar nossa plataforma de gestão de metas pessoais, você concorda em cumprir estes termos. O Everest foi projetado para ajudá-lo a alcançar seu potencial máximo, respeitando sua privacidade e garantindo a segurança de sua jornada.</p>
        <p>Estes termos regem o uso do nosso site, aplicativos móveis e serviços relacionados. Se você não concordar com qualquer parte destes termos, recomendamos não utilizar os nossos serviços.</p>
        <a href="{{ route('legal.terms.intro') }}" class="link-block">Ver introdução detalhada</a>
    </section>

    <section id="coleta">
        <h2>2. Coleta de dados</h2>
        <p>Para fornecer a melhor experiência de acompanhamento de metas, coletamos informações essenciais que você nos fornece:</p>
        <ul>
            <li>Informações de conta (nome, <span class="whitespace-nowrap">e-mail</span>, apelido e senha criptografada).</li>
            <li>Conteúdo de metas, prazos e métricas de progresso inseridos por você.</li>
            <li>Dados técnicos de acesso, como endereço IP e tipo de dispositivo, para otimização de performance.</li>
        </ul>
        <p>Seus dados de progresso pessoal nunca são vendidos a terceiros. Eles existem apenas para alimentar o seu painel.</p>
        <a href="{{ route('legal.privacy') }}" class="link-block">Ver detalhes da coleta</a>
    </section>

    <section id="cookies">
        <h2>3. Uso de cookies</h2>
        <p>Utilizamos cookies para manter sua sessão ativa e proteger os formulários.</p>
        <p>Você pode gerenciar ou desabilitar cookies através das configurações do seu navegador, mas esteja ciente de que certas funcionalidades da plataforma podem ser limitadas.</p>
    </section>

    <section id="seguranca">
        <h2>4. Segurança da informação</h2>
        <p>Utilizamos criptografia SSL/TLS para todos os dados em trânsito e armazenamento seguro para informações sensíveis. Além disso, incentivamos o uso de senhas fortes.</p>
        <a href="{{ route('legal.terms.security') }}" class="link-block">Ver política de segurança</a>
    </section>

    <section id="responsabilidades">
        <h2>5. Responsabilidades</h2>
        <p>O Everest é uma ferramenta de auxílio. Embora façamos o máximo para manter o serviço disponível 24/7, não nos responsabilizamos por perdas de dados decorrentes de mau uso da conta ou falhas técnicas externas.</p>
        <p>Você é responsável pela veracidade das informações inseridas e pelo sigilo de suas credenciais de acesso.</p>
        <a href="{{ route('legal.terms.responsibilities') }}" class="link-block">Ver responsabilidades</a>
    </section>
</x-legal-page>
