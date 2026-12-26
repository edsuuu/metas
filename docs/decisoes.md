# Decisões da revisão

Cada item: opções, escolha, motivo.

## 1. Ordem do trabalho

- Opções: começar pelas permissões; começar pela prova de tela no Actions.
- Escolha: prova de tela primeiro.
- Motivo: é o maior risco técnico (subir o app com sqlite e dados de teste em três navegadores) e é a única forma permitida de provar os defeitos de interação. A branch só chega à produção inteira, então a ordem interna não muda a exposição.

## 2. Playwright sem entrar no `package.json`

- Opções: `devDependency`; instalar só no workflow com `npm i --no-save`.
- Escolha: só no workflow.
- Motivo: o deploy roda `npm ci`; o lock não muda e a produção não baixa navegador.

## 3. Workflow de telas

- Opções: rodar em todo push; rodar só em `work/**` e manual.
- Escolha: `work/**` e `workflow_dispatch`.
- Motivo: a `main` publica no servidor; nada novo deve rodar nela.

## 4. Migration

- Opções: exigir login para responder chamado; deixar `support_ticket_replies.user_id` aceitar nulo.
- Escolha: aceitar nulo. É a única migration da revisão.
- Motivo: o suporte por e-mail e código já é para visitante; hoje a resposta dele sempre falha. A mudança só afrouxa a coluna e não toca em dado existente. Não testada em MySQL.

## 5. Modais

- Opções: evento `open-modal` com nome em todo lugar; `x-modelable` no componente e `wire:model` em quem chama.
- Escolha: `x-modelable`.
- Motivo: uma linha no componente e as views já escrevem `wire:model`.

## 6. Avisos (toast)

- Opções: trocar as cerca de 60 chamadas; trocar o que o componente escuta.
- Escolha: o componente passa a escutar `toast`.
- Motivo: uma alteração no lugar por onde todos passam.

## 7. Arquitetura

- Opções: extrair ações, políticas e repositórios; manter serviços e componentes.
- Escolha: manter.
- Motivo: não há segunda implementação de nada nem fronteira externa nova. Checagem de permissão fica no próprio método que age.

## 8. Design system

- Opções: biblioteca de componentes; tokens no `app.css` e os componentes Blade que já existem.
- Escolha: tokens e Blade.
- Motivo: Tailwind 4 já está instalado e `@theme` cobre cor, tipo e raio. Componente novo só para o que hoje está copiado (avatar, marcação de tarefa).

## 9. Navegação no celular

- Opções: manter o menu sanduíche; barra inferior com cinco destinos.
- Escolha: barra inferior.
- Motivo: os cinco destinos cabem, ficam ao alcance do polegar e a ofensiva volta a aparecer no topo.

## 10. Conteúdo sem lastro

- Opções: manter até o dono decidir; tirar o que o código desmente.
- Escolha: tirar números, depoimentos visuais, recursos e planos que não existem. O que não dá para conferir pelo código fica e vai para as pendências.
- Motivo: o site está no ar e promete o que não entrega.

## 11. Avatar sem foto

- Opções: continuar com `ui-avatars.com`; inicial do nome desenhada no próprio app.
- Escolha: inicial.
- Motivo: tira uma requisição externa por usuário listado e para de mandar nomes para terceiros. O topo do app já faz assim.

## 12. FormRequests sem uso

- Opções: manter; apagar.
- Escolha: apagar os 16 sem referência.
- Motivo: sobra da versão com Inertia; as regras vivas estão nos componentes Livewire.

## 13. `docs/plano.md`

- Opções: commit agora; commit no fechamento.
- Escolha: no fechamento.
- Motivo: o repositório é público e o plano lista falhas ainda abertas em produção.

## 14. Regras de negócio duvidosas

- Opções: corrigir; listar.
- Escolha: listar em "Pendências para o dono", no plano.
- Motivo: verificação de e-mail, contagem de seguidores, visibilidade de posts e ganho de XP são escolhas de produto.

## 15. Prova dos defeitos de interação

- A primeira execução de `telas.yml` teve só o workflow, os dados e a spec: 47 falhas e 1 aprovado em cada navegador (Chromium, Firefox e WebKit).
- Aviso: "Tarefa atualizada!" não apareceu. O aviso de ofensiva no painel apareceu, porque só o painel usava o evento que o componente escutava.
- Modal: excluir meta, editar post (feed e perfil), denunciar e abrir foto não abriram. O defeito é real no navegador, então `x-modelable` fica.
- Também falharam o botão de comentários do perfil e o "Sair" da tela de confirmar senha.
- Toda tela falhou por erro no console: o Pusher exige a chave do Reverb. Rolagem lateral em 320 px: Explorar e Segurança.

## 16. Ações de post no Feed e no Perfil

- Opções: repetir os métodos novos e os modais nas duas telas; juntar num trait e numa view.
- Escolha: trait `ManagesPosts` e a view `livewire.social.post-modals`.
- Motivo: os dois lados eram cópias com os mesmos defeitos; com um lugar só, saem mais linhas do que entram.

## 17. Botão de comentários

- Opções: `toggleComments` no servidor; mostrar e esconder com Alpine.
- Escolha: Alpine nas duas telas, com os comentários abertos ao carregar, como já era.
- Motivo: no Feed o método existia e não mudava nada na tela; no Perfil nem existia. Esconder texto já carregado não precisa ir ao servidor.

## 18. Aviso que atravessa redirecionamento

- Opções: disparar o evento antes de redirecionar; gravar `toast` na sessão.
- Escolha: sessão, lida uma vez pelo componente. Vale para criar, editar, desativar e excluir meta e para a senha redefinida.
- Motivo: o evento morre com a página antiga.

## 19. Favicon

- Opções: `favicon.ico`; `favicon.svg`.
- Escolha: `favicon.svg`.
- Motivo: `public/favicon.ico` tinha 0 byte. Ele agora traz o mesmo desenho em 16, 32, 48 e 256 px, para o aviso do celular e para quem pede esse endereço direto.

## 20. Interação com post de quem não é amigo

- Opções: recusar só no servidor; recusar no servidor e esconder na tela.
- Escolha: as duas coisas. No perfil de quem não é amigo saem os campos de comentário e a denúncia, o botão de curtir fica desligado e um texto explica o motivo.
- Motivo: a regra é a mesma do feed (autor ou amigo aceito) e um botão que só devolve erro engana. A equipe continua podendo excluir.

## 21. Suporte por código

- Opções: um campo de e-mail para pedido e verificado; campos separados.
- Escolha: separados. O pedido fica em `support_pending_email` e só vira `support_email` com o código certo. São 5 erros e 3 envios por e-mail a cada 10 minutos.
- Motivo: pedir um código não pode mudar quem já foi verificado. Pedir outro código não zera a contagem de erros.

## 22. Cadastro pelo Google

- Opções: confiar no formulário; reler a sessão ao gravar.
- Escolha: reler a sessão, inclusive o e-mail. Se ela venceu, a tela volta ao cadastro comum, com senha.
- Motivo: só a sessão guarda o que o Google confirmou.

## 23. Apelido

- Escolha: de 3 a 30 letras minúsculas sem acento, números e `_`, com ao menos uma letra. Maiúsculas digitadas viram minúsculas. Só vale para cadastro novo; apelidos existentes continuam iguais.
- Motivo: o apelido vira endereço do perfil, e um só com números se confunde com o id.

## 24. Arquivos

- Opções: servir com o nome enviado pelo usuário; servir com o nome sorteado no disco.
- Escolha: o do disco, com cache privado de um dia.
- Motivo: as imagens aparecem na página, ninguém depende do nome, e ele não entra mais no cabeçalho.

## 25. Comentário no Feed e no Perfil

- Escolha: `submitComment` foi para o trait `ManagesPosts`, com limite de 500 caracteres e um só aviso ("Incentivo enviado!").
- Motivo: eram duas cópias, e o limite precisava valer nas duas.

## 26. Resposta de visitante no suporte

- A migration `2026_12_25_000001` só deixa `support_ticket_replies.user_id` aceitar nulo. Não toca em dado.
- O `down` falha se já houver resposta de visitante. Motivo: voltar atrás não pode apagar conversa.
- Testada em sqlite (`migrate` e `migrate:rollback --step=1`). Não testada em MySQL.

## 27. Edição de tarefas da meta

- Opções: apagar e recriar; guardar o id de cada tarefa na tela; casar pelo título.
- Escolha: casar pelo título, sem diferenciar maiúsculas, a mesma regra que já proíbe repetidas. A comparação é no PHP.
- Motivo: a tela não muda, o título é único dentro da meta, e o MySQL trataria "café" e "cafe" como iguais.

## 28. Prazo vencido

- Escolha: "de hoje em diante" só vale quando o prazo é novo ou mudou.
- Motivo: sem isso, uma meta com prazo vencido não podia nem ter o título corrigido.

## 29. Paginação do feed e do perfil

- Opções: `paginate`; `simplePaginate`.
- Escolha: `simplePaginate`, sempre na primeira página e com o tamanho aumentando ao rolar. O feed começa em 5 e o perfil em 10.
- Motivo: a tela só precisa saber se há mais; a contagem total era uma consulta a mais.

## 30. Ofensiva do topo

- Escolha: guardada por 5 minutos por usuário. Confirmar a ofensiva ou excluir uma meta apaga o valor, depois que a transação termina.
- Motivo: era calculada em toda página. O painel e o perfil continuam calculando na hora.

## 31. Convite na busca de Explorar

- Escolha: quem já é amigo ou já foi convidado aparece como "Já adicionado", sem botão.
- Motivo: o botão respondia "Convite enviado!" sem enviar nada.

## 32. Anexo que não é imagem

- Escolha: a prévia só aparece para arquivo de imagem; o erro sai no envio.
- Motivo: escolher um PDF derrubava a tela com erro 500, no feed e nos dois lados do chamado.

## 33. Cores e contraste

- Escolha: as cores do plano ficam em `@theme` (`resources/css/app.css`). O verde `#13ec92` só preenche, com texto escuro em cima; texto e link verdes usam `#047a4a`.
- Motivo: `#13ec92` como texto em fundo branco dá 1,56 e não se lê.
- Contraste calculado pela fórmula da WCAG 2.1. O mínimo AA é 4,5 para texto e 3 para borda de campo e barra.

| Par | Uso | Contraste |
| --- | --- | --- |
| `#0f1a15` em `#f4f6f3` | texto na página | 16,39 |
| `#0f1a15` em `#ffffff` | texto em cartão | 17,81 |
| `#0f1a15` em `#13ec92` | botão principal | 11,40 |
| `#0f1a15` em `#0fd583` | botão principal com o cursor | 9,22 |
| `#0f1a15` em `#ffd93d` | faixa da página inicial | 12,93 |
| `#ffffff` em `#0f1a15` | painel escuro | 17,81 |
| branco a 80% em `#0f1a15` | texto de apoio no painel escuro | 11,61 |
| branco a 80% sobre a curva de nível | pior caso do painel escuro | 7,65 |
| `#55635c` em `#ffffff` | texto secundário em cartão | 6,31 |
| `#55635c` em `#f4f6f3` | texto secundário na página | 5,81 |
| `#55635c` em `#d5dfd9` | botão desligado e texto sobre a curva | 4,63 |
| `#047a4a` em `#ffffff` | link em cartão | 5,40 |
| `#047a4a` em `#f4f6f3` | link na página | 4,97 |
| `#047a4a` em `#e3f7ec` | selo verde | 4,83 |
| `#c2410c` em `#ffffff` | ofensiva | 5,18 |
| `#c2410c` em `#f4f6f3` | ofensiva na página | 4,76 |
| `#c2410c` em `#fff1e8` | selo da ofensiva | 4,69 |
| `#ffffff` em `#c2410c` | botão da ofensiva | 5,18 |
| `#b91c1c` em `#ffffff` | erro e exclusão | 6,47 |
| `#b91c1c` em `#fdecec` | aviso de erro | 5,66 |
| `#ffffff` em `#b91c1c` | botão de exclusão | 6,47 |
| azul 700 em azul 50 | categoria Financeiro | 6,28 |
| roxo 700 em roxo 50 | categoria Carreira | 6,58 |
| rosa 700 em rosa 50 | categoria Pessoal | 5,41 |
| `#7a4a00` em `#fff0c2` | chamado pendente | 6,59 |
| `#7d8b83` em `#ffffff` | borda de campo (mínimo 3) | 3,56 |
| `#7d8b83` em `#f4f6f3` | borda de campo na página (mínimo 3) | 3,28 |
| `#047a4a` em `#d5dfd9` | barra de progresso (mínimo 3) | 3,96 |

## 34. Categoria Pessoal em rosa

- Opções: manter laranja; trocar.
- Escolha: rosa.
- Motivo: laranja passou a ser só da ofensiva. Uma cor com dois sentidos confunde no mesmo cartão.

## 35. Largura do conteúdo

- Opções: 1200 px, como no plano; 1440 px.
- Escolha: até 1440 px, com margem de 16, 32 e 48 px. Texto corrido para em 70 letras por linha e a coluna de posts em 680 px.
- Motivo: em telas de 1440 px ou mais, 1200 px deixava sobra dos dois lados e as metas em duas colunas apertadas.

## 36. Progresso em forma de montanha

- Opções: barra reta; barra com o perfil de uma montanha.
- Escolha: montanha, feita com `clip-path`, em toda porcentagem de meta e de nível. Curvas de nível em um SVG de 20 KB nos painéis escuros.
- Motivo: é o assunto do app e mostra o mesmo número. Leitor de tela recebe `role="progressbar"`.

## 37. Ícones

- Escolha: classe `.icon` própria, e só os ícones usados no pedido ao Google Fonts (`icon_names`, em ordem alfabética, em `layouts/_head`).
- Motivo: a classe da biblioteca vence as utilidades do Tailwind. A fonte inteira tem milhares de ícones; a prova de tela acusa o que faltar na lista.

## 38. Uma casca por tipo de tela

- Escolha: `layouts/auth` para login, cadastro, senha, verificação e código do suporte; `x-legal-page` para as cinco páginas legais, no lugar da barra própria delas. `/senha` fica na casca de quem está logado.
- Motivo: eram quatro barras de navegação quase iguais e cinco cópias do mesmo código de rolagem.

## 39. Menu do celular

- Escolha: cinco destinos em uma barra fixa embaixo. Editar perfil, ajuda, painel admin e sair ficam no menu do avatar.
- Motivo: o menu sanduíche escondia tudo atrás de um toque.

## 40. Conteúdo que não era verdade

- Escolha: saíram os planos pagos, o "10.000+", "3x", "60%", "14 dias grátis", "Bônus de 2x XP", o endereço na Avenida Paulista, o selo de certificado, a autenticação de dois fatores, as metas criptografadas em repouso, a aba de sessões ativas e o Modo Escuro.
- Motivo: nada disso existe no código. As afirmações sobre infraestrutura (ISO, WAF, backup a cada 15 minutos, 99,9%) ficaram: só o dono sabe se valem.

## 41. Alvo de toque

- Escolha: 44 px nos dois lados para botão, campo e link sozinho. Link no meio de uma frase fica com a altura do texto.
- Motivo: é a exceção da WCAG 2.5.8; aumentar o link abriria buracos entre as linhas.

## 42. Etapas do formulário de meta

- Escolha: avançar vai sempre para a 2 e voltar sempre para a 1. Enter no campo de tarefa adiciona a tarefa.
- Motivo: avançar duas vezes abria uma etapa 3 em branco, e Enter salvava a meta sem a tarefa digitada.

## 43. Paginação da equipe

- Escolha: visão própria em `resources/views/vendor/livewire`, com Anterior, página atual e Próxima.
- Motivo: a da biblioteca mora em `vendor/`, que o Tailwind não lê, e saía sem estilo em produção.

## 44. Testes que sobraram do Breeze

- Escolha: apagar os que chamavam rotas inexistentes e os dois de exemplo. No lugar, `AuthTest` e `ProfileTest`, pelos componentes Livewire. A suíte Unit saiu do `phpunit.xml` porque ficou vazia.
- Motivo: testavam uma versão do app que não existe mais.

## 45. Teste de fumaça das rotas

- Escolha: `RoutesTest` tem uma tabela com o status esperado de cada rota GET nomeada para visitante, usuário e administrador. Rota nova fora da tabela faz o teste falhar.
- Motivo: obriga a decidir quem pode abrir cada tela nova.

## 46. Endereço `/cadastro`

- Escolha: abre o formulário de cadastro, como `/register`.
- Motivo: abria o de login. O componente só reconhecia o nome da rota em inglês.

## 47. "Agora" no lugar de "há 0 segundo"

- Escolha: opção global do Carbon no `AppServiceProvider`.
- Motivo: o texto sai de quatro telas; ajustar cada chamada deixaria a próxima de fora.

## 48. Registro do login com Google

- Escolha: usar o canal padrão do log.
- Motivo: o código pedia um canal `auth` que não existe em `config/logging.php`, e o Laravel mandava o erro para o registro de emergência.

## 49. O plano no repositório público

- Escolha: `docs/plano.md` entrou sem a lista linha a linha dos defeitos e sem descrever falha ainda aberta em produção.
- Motivo: a `main` ainda roda a versão antiga e o repositório é público.

## 50. Cartões de meta em grade

- Opções: colunas de texto do CSS, que encaixam os cartões; grade.
- Escolha: grade.
- Motivo: no Safari o cartão do topo da segunda coluna descia alguns pixels, e nas colunas a ordem de leitura vai para baixo antes de ir para o lado.

## 51. Chamados de quem está logado

- Opções: exigir e-mail confirmado no app inteiro; pedir o código só nos chamados.
- Escolha: só nos chamados. Conta com e-mail confirmado (pelo Google ou pelo link) entra direto; as outras recebem o código, com o e-mail já preenchido. A atualização ao vivo da conversa segue a mesma regra.
- Motivo: o chamado é ligado ao e-mail, e o caminho por código já existia. O resto do app continua sem exigir confirmação.

## 52. De quem é o chamado

- Escolha: `SupportTicket::belongsToEmail`, usado na lista, na conversa e no canal ao vivo. Ignora maiúsculas e respeita acentos.
- Motivo: cada lugar comparava de um jeito, e o MySQL trata "ã" e "a" como iguais.

## 53. Concluir meta em duas abas

- Escolha: ler a meta com a linha travada, dentro da transação, no painel e no detalhe.
- Motivo: é o que `confirmStreak` do painel já faz; os 500 XP e a postagem saem uma vez só.

## 54. Foto depois da exclusão

- Opções: só parar de servir; só apagar; as duas coisas.
- Escolha: as duas. Excluir postagem ou conta apaga as fotos, inclusive os anexos de chamado da conta, e o endereço de um arquivo sem dono responde 404. O arquivo sai do disco só quando a transação termina.
- Motivo: o 404 também vale para o que já foi excluído antes desta versão, sem mexer nos dados. Um erro no meio da exclusão não deixa postagem sem foto.

## 55. Textos legais

- Escolha: saíram gráficos de desempenho, fuso horário e aplicativos móveis. No lugar do fuso, o texto diz que o lembrete usa o histórico das ofensivas.
- Motivo: segue a decisão 10; o código não tem nenhum dos três.

## 56. Testes em MySQL

- Escolha: um trabalho a mais em `telas.yml` roda a suíte em MySQL 8.4, só em `work/**`.
- Motivo: trava de linha, comparação de texto e a migration não aparecem em sqlite.

## 57. Tela de conquistas

- Opções: ligar a tela; apagar.
- Escolha: apagar a classe, as duas telas e a rota comentada.
- Motivo: nenhuma rota, link ou texto do app levava a ela, e só havia dados de exemplo: nível, distintivos e ranking inventados.

## 58. Página do projeto

- Opções: contar o aplicativo por texto; pôr a regra da ofensiva para o leitor operar.
- Escolha: contador com a mesma conta de `confirmStreak` e `getNextLevelXp`, que abre no dia 15, um clique antes do nível 2. A tabela no HTML traz os mesmos números sem JavaScript, e o teste compara os dois.
- Motivo: a ofensiva é o que o projeto tem de próprio, e do zero o leitor precisaria de 16 cliques para ver o nível mudar.

## 59. Fotos da página no celular

- Opções: a foto de computador com rolagem própria; uma foto de celular para cada tela.
- Escolha: foto de celular, por `<picture>`, recortada quando a parte de baixo não diz nada.
- Motivo: em 1280 px reduzidos a 343 px o texto da tela não se lê, e a troca de 50% para 75% ficaria fora da vista.

## 60. O que a página não diz

- Escolha: nada das promessas das páginas legais, nenhum endereço do aplicativo e a lista do que não foi testado. A foto do login termina antes do botão do Google, que traz o logotipo.
- Motivo: segue a decisão 40; a página só afirma o que o código ou o Actions mostram.
