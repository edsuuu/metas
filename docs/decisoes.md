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
