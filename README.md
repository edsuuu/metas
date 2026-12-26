# Everest

Aplicativo web de metas pessoais. A pessoa divide uma meta em tarefas pequenas, confirma uma ofensiva por dia, ganha XP e sobe de nível junto com os amigos.

Página do projeto, com fotos das telas e a conta da ofensiva: <https://edsuuu.github.io/metas/>. O aplicativo em si não está no ar; roda na sua máquina.

O que existe hoje:

- **Metas**: quatro categorias, tarefas marcáveis, prazo ou ofensiva diária, porcentagem de progresso.
- **XP e níveis**: ofensiva confirmada e meta com prazo concluída valem XP. Há ranking entre amigos.
- **Social**: pedidos de amizade, postagens com foto, curtidas, comentários e denúncias.
- **Suporte**: chamado com protocolo, conversa com a equipe e acesso por código para quem não tem conta.
- **Administração** (`/admin`): usuários, chamados, denúncias, eventos de segurança e teste de notificação.
- **Lembretes**: e-mail e notificação do navegador para quem ainda não confirmou a ofensiva do dia.

Feito com Laravel 12, Livewire 3, Alpine e Tailwind 4.

## Requisitos

- PHP 8.4, a versão do servidor e do CI, com as extensões que o Laravel pede e `pdo_sqlite` ou `pdo_mysql`
- Composer 2
- Node 22 e npm
- SQLite para desenvolver ou MySQL

## Instalação

```bash
git clone https://github.com/edsuuu/metas.git
cd metas
touch database/database.sqlite
composer run setup
php artisan db:seed --class=RoleSeeder
composer run dev
```

`composer run setup` instala as dependências, cria o `.env`, gera a chave, roda as migrations e compila a tela. `composer run dev` sobe o servidor, a fila, o log e o Vite juntos. O endereço é <http://localhost:8000>.

O `RoleSeeder` cria os papéis Administrador, Suporte e Cliente e roda uma vez só. Depois de se cadastrar pela tela, vire administrador com:

```bash
php artisan make:admin voce@example.com
```

Para ver as telas com dados fictícios, em vez do `RoleSeeder` use um banco vazio e `php artisan migrate:fresh --seed --seeder=ScreenSeeder`. Esse comando **apaga o banco**; as contas e a senha de teste estão no próprio seeder, que se recusa a rodar em produção.

## Variáveis de ambiente

Todas estão no `.env.example`. As que mudam o que funciona:

| Variáveis | Para que servem | Sem elas |
|---|---|---|
| `APP_LOCALE`, `APP_FALLBACK_LOCALE` | Idioma das mensagens de erro e das datas. Use `pt_BR`. | Mensagens em inglês |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Botão "Continuar com Google". O endereço de volta é `/oauth2/google/callback`. | O botão leva a um erro do Google; e-mail e senha funcionam |
| `BROADCAST_CONNECTION`, `REVERB_*`, `VITE_REVERB_*` | Feed e chamados que se atualizam sozinhos. Rode `php artisan reverb:start`. | É preciso recarregar a página |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT` | Notificação no navegador | Só há lembrete por e-mail |
| `MAIL_*` | Boas-vindas, senha nova, código do suporte e lembretes | Com `MAIL_MAILER=log`, o e-mail vai para `storage/logs` |
| `QUEUE_CONNECTION` | Lembretes e avisos em tempo real vão para a fila. Rode `php artisan queue:work`. | Com `sync`, tudo é enviado na hora |

As `VITE_*` entram no JavaScript na compilação: depois de mudar, rode `npm run build`.

Os lembretes saem às 9h e às 21h (horário de São Paulo) pelo agendador, que precisa desta linha no cron do servidor:

```cron
* * * * * cd /caminho/para/metas && php artisan schedule:run >> /dev/null 2>&1
```

E-mail, fila, agendador e VAPID estão explicados em [NOTIFICATIONS_SETUP.md](NOTIFICATIONS_SETUP.md).

## Testes

```bash
php artisan test
```

Usam SQLite em memória e não tocam no banco do `.env`; só precisam que o `.env` exista com a chave gerada. O `RoutesTest` abre toda rota GET nomeada como visitante, usuário e administrador: rota nova precisa entrar na tabela dele.

### Prova de tela

O workflow `.github/workflows/telas.yml` roda a cada envio para uma branch `work/**`, ou pelo botão *Run workflow*. Ele abre todas as telas em Chromium, Firefox e WebKit, de 320 a 1920 px, e falha com rolagem lateral, erro no console, texto menor que 12 px, alvo de toque menor que 44 px ou falha de acessibilidade. As fotos ficam no artefato:

```bash
gh run list --workflow telas.yml
gh run download <id> --dir fotos-telas
```

Os testes estão em `tests/telas/telas.spec.js` e usam os dados do `ScreenSeeder`.

### Página do projeto

`page/` é HTML, CSS e JavaScript sem build. O workflow `pagina.yml` a prova nos três navegadores (`tests/pagina/pagina.spec.js`) e o `pages.yml` a publica no GitHub Pages quando `page/` muda na `main` ou pelo botão *Run workflow*. As fotos de `page/media` saem de `tests/pagina-fotos/fotos.spec.js`, que roda no fim do `telas.yml`; depois são recortadas e convertidas para WebP sem perda.

## Deploy

**Todo envio à `main` publica no servidor.** O `.github/workflows/deploy.yml` cria uma release nova, instala as dependências, compila a tela, roda as migrations e troca o link da versão atual. Trabalhe em uma branch e só junte à `main` o que pode ir ao ar.

- O `.env` e a pasta `storage` ficam em `shared/` no servidor e passam de uma versão para a outra.
- A falha de uma migration não interrompe o deploy: confira o log do passo "Migrations".
- Para voltar, rode o workflow **Rollback** com `previous` ou o nome da release. Ele troca o código, não desfaz migrations.

## Documentação

- [docs/decisoes.md](docs/decisoes.md): decisões de regra, segurança e desenho, com o motivo.
- [docs/plano.md](docs/plano.md): plano da revisão e pendências.
- [NOTIFICATIONS_SETUP.md](NOTIFICATIONS_SETUP.md): e-mail, fila, agendador e notificação do navegador.
