# Lembretes de ofensiva: e-mail, agendador, fila e navegador

Às 9h e às 21h (horário de São Paulo) o Everest procura quem tem ofensiva ativa e ainda não confirmou o dia, e manda um lembrete por e-mail. Quem ligou a notificação do navegador recebe por lá também.

Para isso o servidor precisa de quatro coisas. As variáveis citadas estão no `.env.example`.

## 1. E-mail

Com SMTP:

```env
MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME="${APP_NAME}"
```

Com Amazon SES, que já tem o pacote instalado:

```env
MAIL_MAILER=ses
AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME="${APP_NAME}"
```

Na sua máquina, deixe `MAIL_MAILER=log`: o e-mail aparece em `storage/logs/laravel.log`.

## 2. Agendador

Uma linha no `crontab -e` do usuário que roda o PHP:

```cron
* * * * * cd /caminho/para/metas && php artisan schedule:run >> /dev/null 2>&1
```

`php artisan schedule:list` deve mostrar `streaks:remind` às 9h e às 21h.

## 3. Fila

O e-mail do lembrete e os avisos em tempo real vão para a fila. Sem um processo de fila no ar, eles ficam parados na tabela `jobs`. Com o Supervisor, em `/etc/supervisor/conf.d/metas-worker.conf`:

```ini
[program:metas-worker]
command=php /caminho/para/metas/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
redirect_stderr=true
stdout_logfile=/caminho/para/metas/storage/logs/worker.log
stopwaitsecs=3600
```

```bash
sudo supervisorctl reread
sudo supervisorctl update
```

O processo guarda o código na memória: depois de publicar uma versão, rode `php artisan queue:restart`. O `deploy.yml` não faz isso.

## 4. Notificação do navegador

O pacote já está instalado; faltam as chaves VAPID. Gere o par **uma vez**. Trocar as chaves depois invalida a inscrição de todo mundo.

```bash
php artisan tinker --execute 'print_r(Minishlink\WebPush\VAPID::createVapidKeys());'
```

```env
VAPID_PUBLIC_KEY=
VAPID_PRIVATE_KEY=
VAPID_SUBJECT=
```

`VAPID_SUBJECT` é um `mailto:` ou a URL do site, para o serviço de push ter com quem falar. Vazio, vale o `MAIL_FROM_ADDRESS`. A chave privada fica só no `.env`.

O navegador só aceita notificação em HTTPS ou em `localhost`. Em `/admin/notificacoes` o administrador vê se as chaves estão configuradas, se inscreve e manda um teste.

## Conferir

```bash
php artisan streaks:remind --period=morning
php artisan streaks:remind --period=evening
tail -f storage/logs/laravel.log
```

O comando manda lembrete de verdade para todo mundo que está com a ofensiva em risco. Em produção, confira antes quem vai receber.
