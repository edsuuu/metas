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
- Motivo: `public/favicon.ico` tem 0 byte.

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
