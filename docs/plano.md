# Plano da revisão do Everest (metas)

Branch `work/revisao`. As cinco etapas estão prontas na branch; **nada disso está na `main`**. O repositório é público: este arquivo não descreve falha que ainda esteja aberta em produção. O detalhe foi entregue ao dono fora daqui.

## Objetivo

Deixar o que já existe correto e bem acabado, sem função nova: fechar as falhas de permissão, fazer cada ação dar retorno na tela, corrigir os defeitos de regra e de dados, tirar o conteúdo inventado e redesenhar as telas com um design system próprio, pensado primeiro para o celular.

Fora do escopo: pagamento, planos pagos, verificação de e-mail obrigatória, conquistas, blog com posts, troca de dependências.

## Etapas

| Etapa | O que entregou | Como é conferida |
|---|---|---|
| 1. Prova de tela e retorno das ações | `telas.yml`, `ScreenSeeder`, avisos e modais que funcionam em todas as telas | `tests/telas/telas.spec.js` em Chromium, Firefox e WebKit |
| 2. Permissão e privacidade | Registros, perfil, administração, suporte por código, login com limite de tentativas, ações sociais só entre amigos | `tests/Feature/SecurityTest.php` |
| 3. Regra, dados e desempenho | Edição de meta que guarda o que foi concluído, resposta e anexo de visitante, amizades, lembretes, menos consultas | `GoalsTest`, `SocialTest`, `SupportTest`, `PostActionsTest` |
| 4. Design system e telas | Tokens em `app.css`, componentes Blade, todas as telas refeitas, conteúdo sem lastro retirado | Regras de largura, letra, toque e contraste na prova de tela |
| 5. Fechamento | Testes de conta e de rotas, README, `.env.example`, revisão das fotos | `AuthTest`, `ProfileTest`, `RoutesTest` |

As decisões, com o motivo, estão em [decisoes.md](decisoes.md).

## Desenho das telas e design system

Um arquivo só: `resources/css/app.css` (tokens em `@theme`, mais as poucas classes de componente). Sem biblioteca de componentes e sem JS novo.

**Ideia.** O produto se chama Everest e fala de escalada. O desenho assume isso: curvas de nível como textura, progresso tratado como altitude, a meta como cume. Sai o verde neon sobre branco e o cartão arredondado genérico.

**Cor**

| Token | Valor | Uso |
|---|---|---|
| `--color-ink` | `#0f1a15` | texto, botão principal escuro |
| `--color-paper` | `#f4f6f3` | fundo |
| `--color-surface` | `#ffffff` | cartão |
| `--color-line` | `#d5dfd9` | borda |
| `--color-primary` | `#13ec92` | só preenchimento, com texto `ink` em cima |
| `--color-primary-ink` | `#047a4a` | verde como texto ou link (5,4:1 no branco) |
| `--color-muted` | `#55635c` | texto secundário (AA no branco) |
| `--color-streak` | `#c2410c` | ofensiva, texto e botão com texto branco |
| `--color-danger` | `#b91c1c` | erro e ação destrutiva |

**Tipo.** Manrope (já carregada). Corpo 16 px, secundário 14 px, mínimo 12 px e só em selo. Título de página 28 px no celular e 40 px no desktop, peso 800. Nenhum `text-[8..11px]`.

**Forma e espaço.** Raio 12 px em cartão e campo, 999 px só em selo e avatar. Sombra só em elemento flutuante. Alvo de toque `min-h-11` (44 px). Contêiner de 1200 px que usa a largura toda: grade de 12 colunas a partir de 1024 px, nunca uma coluna estreita centralizada.

**Movimento.** Transição de 150 a 200 ms em cor e opacidade. Sem `hover:scale`. Um bloco `@media (prefers-reduced-motion: reduce)` zera animação e transição.

**Foco.** Anel de 2 px `ink` com deslocamento de 2 px em todo elemento focável, inclusive campo.

**Ícones.** Material Symbols com `icon_names` listando só os usados e `display=block`.

**Componentes** (Blade que já existe, reescrito): `primary-button`, `secondary-button`, `danger-button`, `text-input`, `input-label`, `modal`, `toast`, `dropdown`. Novo só o que hoje está copiado em várias telas: `x-avatar` (foto ou inicial, substitui o ui-avatars) e `x-task-check` (botão com `role="checkbox"`).

**Telas**

- **Casca logada.** Topo com marca, ofensiva e avatar. No celular, barra inferior fixa com cinco destinos (Início, Metas, Social, Explorar, Perfil) no lugar do menu sanduíche. No desktop, navegação no topo.
- **Início (home pública).** Herói com um título, um parágrafo e um botão; ao lado, um cartão de meta de exemplo marcado como exemplo, sobre curvas de nível. Depois "Como funciona" em quatro blocos com o que existe: micro-tarefas, ofensiva diária, XP e níveis, amigos e ranking. Fecha com a chamada para criar conta. Sem números, sem avatares, sem contadores.
- **Dashboard.** Faixa de nível no topo em largura total; grade 8+4: metas ativas à esquerda, ranking à direita. No celular o ranking vai para baixo das metas.
- **Metas (lista, detalhe, formulário).** Cartão com categoria, progresso como barra de altitude, tarefas marcáveis pelo teclado. Detalhe em 8+4. Formulário em dois passos com erro junto do campo.
- **Feed, Perfil, Explorar.** Coluna de posts de até 680 px dentro da grade, com laterais úteis no desktop (perfil e sugestões) e nada lateral no celular. Um só visualizador de imagem.
- **Suporte.** Formulário com rótulos ligados aos campos, protocolo mostrado na confirmação, conversa do chamado em largura confortável.
- **Planos.** Um plano, o gratuito, com o que existe.
- **Login e cadastro.** Um cartão, erro geral visível, "Continuar com Google" primeiro.
- **Admin.** Mesmos tokens; tabela vira cartões abaixo de 768 px (já existe em Usuários, falta em Chamados).

## Pendências para o dono

### Antes de juntar à `main`

- Juntar logo: os consertos já aparecem na branch pública e a produção ainda roda a versão antiga.
- A mudança sem commit na cópia do dono, a faixa amarela no topo de `resources/views/livewire/home.blade.php`, conflita com esta branch, que reescreveu o arquivo. A faixa já está na versão nova, então a mudança local pode ser descartada.
- Existe uma migration nova, que só deixa `support_ticket_replies.user_id` aceitar nulo. Rodou em SQLite e em MySQL 8.4, no Actions, com o banco vazio. O deploy segue mesmo quando a migration falha, então confira o log do passo "Migrations". Desfazer essa migration falha se já houver resposta de visitante gravada.
- Rodar `php artisan queue:restart` depois de publicar, porque o deploy não reinicia a fila.

### Confirmar se é verdade

São promessas públicas sem comprovação no código. Enquanto não forem confirmadas, o mais seguro é tirar.

- Páginas legais: ISO 27001 e SOC 2, WAF, TLS 1.3, backup a cada 15 minutos em três regiões, 99,9% de disponibilidade, exportação em .JSON, exclusão em 30 dias e a data de 24 de maio de 2024.
- Caixas de e-mail de suporte, privacidade, segurança e jurídico citadas nas telas: se não existirem, ninguém recebe o pedido.

### Regras que ficaram como estavam

- A verificação de e-mail não é exigida para usar o app; só os chamados pedem o código de quem não confirmou.
- Conta criada pelo Google não tem senha: não consegue trocar a senha nem excluir a própria conta.
- Meta desativada não pode ser reativada pela tela.
- "Seguidores" conta pedido pendente, e qualquer pessoa logada vê as postagens de qualquer perfil.
- Só amigos podem denunciar uma postagem.
- Concluir meta com prazo dá 500 XP, sem limite de metas por dia.
- Meta arquivada ou concluída continua contando na ofensiva global.
- Quem desliga o e-mail e deixa só a notificação do navegador não recebe lembrete.
- O papel Suporte deixou de abrir os registros do sistema; só Administrador abre.

### Dados e sobras

- Fotos de postagens e contas excluídas antes desta versão deixam de abrir, mas continuam no disco do servidor.
- Alguns usuários podem ter "Itapevi/SP" gravado por engano como cidade. O app parou de gravar; o que já está no banco continua valendo nas sugestões.
- Metas criadas no mesmo segundo podem trocar de ordem na lista.
- `public/favicon.ico` está vazio; as telas usam `favicon.svg`.
- `Achievements` (classe e tela) está fora das rotas e tem só dados de exemplo.
- `tightenco/ziggy`, `laravel/sanctum` e `axios` parecem sem uso.

### Não testado

Envio real de e-mail, Reverb, notificação do navegador e login real com o Google.
