# Subir o Uwata Academia na Hostinger

Este guia leva o projeto do repositório até um endereço público na Hostinger. Ele parte do que o código exige hoje (Laravel 13, PHP 8.4, MySQL, Vite) e aponta o que ainda precisa ser decidido ou conferido no painel da Hostinger antes do primeiro acesso real. Onde eu não pude confirmar um detalhe da Hostinger, está escrito "conferir".

## 1. Qual plano da Hostinger

O que o projeto exige:

- PHP 8.4 (`composer.json` pede `^8.4.1`) com as extensões comuns do Laravel e `intl`, `mbstring`, `pdo_mysql`, `openssl`, `ctype`, `fileinfo`, `curl`.
- MySQL.
- Acesso por SSH para rodar `composer` e `php artisan`.
- HTTPS válido, porque o Asaas só entrega o webhook de pagamento em endereço público com certificado.
- Poder apontar a raiz do site para a pasta `public/` do Laravel.

| Plano | Serve? | Observação |
| --- | --- | --- |
| Hospedagem compartilhada (Premium, Business) | Serve para um piloto, com ressalvas | Raiz do site fixa em `public_html`, links simbólicos e algumas funções podem estar limitados, sem controle do servidor web. Conferir se a versão do PHP 8.4 aparece no hPanel e se há SSH no plano. |
| Cloud Startup e superiores | Serve, com mais folga | Mesmo painel da compartilhada, com mais recursos. As mesmas ressalvas de raiz do site valem. |
| VPS | Serve, e é o que recomendo para produção | Você controla PHP, Nginx, a raiz do site, o HTTPS e os agendamentos. Dá mais trabalho de manutenção (atualizações, backup, firewall). |

Recomendação: começar o piloto com uma academia na hospedagem que você já tem, se ela oferecer PHP 8.4 e SSH, e planejar a ida para VPS antes de cobrar de várias academias. O código não muda de um plano para o outro; muda o passo 4 (raiz do site) e o passo 9 (agendamentos).

### Roteiro para a hospedagem compartilhada (plano escolhido)

Confira estes quatro pontos no hPanel antes de começar. Se algum falhar, pare e avalie Cloud ou VPS:

1. **PHP 8.4 disponível** em Avançado, Configuração do PHP, com as extensões `intl`, `mbstring`, `pdo_mysql`, `openssl`, `curl`, `fileinfo` ligadas.
2. **Acesso SSH** liberado no plano (Avançado, Acesso SSH) e o `composer` disponível no terminal (`composer -V`). Sem SSH não há como rodar `migrate`.
3. **Domínio com SSL** ativo (Segurança, SSL) e o redirecionamento de HTTP para HTTPS ligado.
4. **Limites do plano**: memória e processos suficientes para o `composer install` (se ele falhar por memória, rode `composer install` no seu computador e envie a pasta `vendor`; é feio, mas funciona).

Ordem sugerida: criar banco, subir o código fora de `public_html`, apontar `public_html` para `public/`, criar o `.env`, rodar `composer install --no-dev`, `migrate --force` e os `config:cache`, enviar `public/build` e `public/img`, e fazer a conferência do passo 12. Os passos 3 a 8 abaixo detalham cada etapa.

Limites conhecidos da compartilhada para este projeto: sem controle do servidor web (a raiz do site é o ponto sensível), sem Supervisor (não é problema hoje, porque não há fila nem agendador no código), e Node normalmente indisponível (por isso `public/build` é compilado no seu computador).

## 2. O que precisa estar pronto antes

Itens que travam o uso real, independentemente da hospedagem:

1. **Botão "Entrar com Uwata" em produção (opcional, D25).** O login por e-mail e senha local funciona sem o Uwata, e o botão só aparece com `UWATA_API_URL`, `UWATA_OAUTH_CLIENT_ID` e `UWATA_OAUTH_CLIENT_SECRET` preenchidos. Para ligá-lo, é preciso no Uwata de produção: o cliente OAuth da Academia registrado com a `redirect_uri` de produção (`https://<domínio>/entrar/uwata/retorno`) e o token de integração. O Uwata de produção precisa estar atualizado com a `main` (o provedor OAuth já está nela). Roteiro completo, comandos e erros comuns em [login-uwata-producao.md](login-uwata-producao.md). Detalhes em [login-uwata.md](login-uwata.md).
2. **Gateway de pagamento real.** Em produção o driver é `asaas`, nunca `falso` (em produção o código trata o `falso` como gateway desligado). Falta confirmar a tarifa real do Asaas e o modelo de subconta (D17, issue #30). Sem isso a landing e as telas funcionam, mas a cobrança por Pix e boleto não deve ser ligada.
3. **Termos de Uso e LGPD.** O CPF e o CNPJ dos alunos ficam criptografados no banco e são dado pessoal. Antes de cadastrar alunos reais, os Termos de Uso precisam existir (issue #31) e a base legal de compartilhamento com o Uwata precisa estar decidida (issue #9).
4. **Domínio.** Um domínio ou subdomínio com HTTPS. O nome do produto vem de `APP_NAME` e nunca é fixo na tela (D5).

## 3. Preparar o pacote do código

A pasta `public/build` (CSS e JS) está no `.gitignore`, então o Git não leva os ativos compilados. Há dois caminhos:

- **Compilar no seu computador e enviar a pasta (recomendado em hospedagem compartilhada).** A compartilhada normalmente não tem Node. Rode `npm ci && npm run build` localmente e envie `public/build` junto com o código.
- **Compilar no servidor.** Só se o servidor tiver Node 20 ou mais novo (VPS). Aí o passo é `npm ci && npm run build` depois do `git pull`.

Para a landing sortear as fotos, a pasta `public/img/landing/` (incluindo `pessoas/`) precisa ir junto; ela já está no repositório.

Não envie: `.env` local, `node_modules`, `database/*.sqlite`, `storage/logs`, `tests`, `.git` (se for pelo FTP).

## 4. Estrutura no servidor e raiz do site

A regra de segurança é a mesma em qualquer plano: só o conteúdo de `public/` pode ficar acessível pela web. O `.env`, o `vendor` e o `storage` nunca ficam sob a raiz pública.

**VPS.** Código em `/var/www/uwata-academia`, e o Nginx com `root /var/www/uwata-academia/public;` e `try_files $uri $uri/ /index.php?$query_string;`. PHP-FPM 8.4 na frente.

**Hospedagem compartilhada.** A raiz do site costuma ser `public_html`. Dois jeitos:

1. *Código fora de `public_html`, e `public_html` apontando para `public/`.* Clone ou envie o projeto para uma pasta irmã de `public_html` (por exemplo `~/uwata-academia`), apague a `public_html` padrão e crie o link: `ln -s ~/uwata-academia/public ~/public_html`. Alguns guias relatam que a Hostinger bloqueia a função `symlink()` do PHP, o que afeta `storage:link`, mas o comando `ln -s` por SSH é outra coisa; conferir se funciona no seu plano. Este projeto não usa `storage:link` hoje (não há upload de arquivos), então o bloqueio não atrapalha.
2. *Copiar o conteúdo de `public/` para dentro de `public_html`* e editar `index.php` para apontar para `../uwata-academia/vendor/autoload.php` e `../uwata-academia/bootstrap/app.php`. É o método do tutorial antigo da Hostinger. Funciona, mas cada atualização exige copiar `public/` de novo e conferir o `index.php`. Prefira o jeito 1.

Para o Laravel por trás de um proxy (Cloudflare, balanceador), configure os proxies confiáveis, senão o app acha que está em HTTP. Hoje o código não configura isso porque assume que o servidor fala HTTPS direto; se você ligar o proxy do Cloudflare, abra uma tarefa para isso.

## 5. Banco de dados

1. No hPanel, em Bancos de dados MySQL, crie o banco, o usuário e a senha. Guarde os três.
2. No `.env` do servidor, preencha `DB_HOST` (normalmente `localhost` ou `127.0.0.1`), `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD`.
3. Rode as migrações: `php artisan migrate --force`. O `--force` é obrigatório em produção.
4. Não rode seeders de demonstração em produção. O banco `database/demo.sqlite` e o usuário `/dev/entrar` são só de desenvolvimento.

## 6. O `.env` de produção

Crie o arquivo direto no servidor. Nunca versione.

```
APP_NAME="uwata academia"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<seu-domínio>
APP_KEY=                      # php artisan key:generate --force, uma vez só

LOG_CHANNEL=stack
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=...
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=smtp              # obrigatório: convite e recuperação de senha saem por e-mail
MAIL_HOST=...                 # pode ser o mesmo provedor do Uwata
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS=no-reply@<domínio-da-academia>
MAIL_FROM_NAME="${APP_NAME}"

UWATA_API_URL=https://<uwata-de-produção>
UWATA_API_TOKEN=...
UWATA_OAUTH_CLIENT_ID=...
UWATA_OAUTH_CLIENT_SECRET=...

PAGAMENTO_DRIVER=asaas        # nunca 'falso' em produção
PAGAMENTO_WEBHOOK_SEGREDO=... # 32 a 255 caracteres, sem espaços, diferente da chave de API
ASAAS_URL=https://api.asaas.com
ASAAS_API_KEY=...

AGENDA_URL=https://<link da agenda>
```

Pontos de atenção:

- **`APP_KEY` é crítico.** O CPF e o CNPJ dos alunos são criptografados com ela. Se a chave se perder ou mudar, esses dados ficam ilegíveis. Guarde uma cópia fora do servidor (gerenciador de senhas) e nunca gere uma nova chave num banco que já tem dados.
- **`APP_DEBUG=false`.** Com `true`, uma falha mostra variáveis do `.env` na tela.
- **`/dev/entrar` não existe em produção.** A rota só é registrada com `APP_ENV=local` e `APP_DEBUG=true`, e só responde em `127.0.0.1` ou `localhost`. Mesmo assim, confira que `APP_ENV=production`.
- **`ASAAS_URL` e a chave de produção** só entram depois do #30. Enquanto isso, deixe `PAGAMENTO_DRIVER` vazio: o webhook fica desligado e a emissão de cobrança é recusada com mensagem clara.
- **Cabeçalhos de segurança.** O `SecurityHeaders` envia o `Strict-Transport-Security` apenas quando a requisição chega por HTTPS. Teste depois do HTTPS ligado.

## 7. Instalar e preparar o Laravel

Por SSH, na pasta do projeto, com o PHP 8.4 escolhido:

```bash
php -v                                  # deve mostrar 8.4.x
composer install --no-dev --optimize-autoloader
php artisan key:generate --force        # só na primeira vez, com o .env já criado
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Em hospedagem compartilhada, o binário do PHP do terminal às vezes não é o mesmo do site. Se `php -v` não mostrar 8.4, use o caminho completo do PHP 8.4 para o Composer e o Artisan (a Hostinger usa caminhos como `/opt/alt/php84/usr/bin/php`; conferir o caminho exato no seu plano).

Permissões: `storage` e `bootstrap/cache` precisam ser graváveis pelo usuário do site.

```bash
chmod -R ug+rw storage bootstrap/cache
```

Depois de qualquer mudança no `.env`, rode `php artisan config:cache` de novo.

## 8. Primeiro acesso

1. Abra `https://<domínio>/`: a landing deve abrir, com a foto sorteada e sem erro no console.
2. Dê acesso de super-admin a quem opera, sem precisar do Uwata: `php artisan equipe:adicionar <email> --nome="<nome>"` e `php artisan equipe:acesso <email> --gerar`. O segundo comando mostra uma única vez a senha provisória e a chave do autenticador (sem perguntar nada, serve para rodar sem terminal interativo). Cadastre a chave no aplicativo autenticador, entre e troque a senha por `/esqueci-senha`, que mantém o autenticador. Sem `--nome`, `equipe:adicionar` procura a conta no Uwata.
3. Entre por `/entrar` (e-mail, senha e código do autenticador) e cadastre a primeira academia em `/admin/academias`. O dono recebe o convite por e-mail e cria a própria senha. Antes, confirme que o e-mail sai: peça um "Esqueci a senha" em `/esqueci-senha` com o seu e-mail.
4. Se a academia usar cobrança: `php artisan academia:carteira <slug> <walletId>` com o `walletId` da subconta no Asaas.

## 9. Webhook de pagamento, fila e agendamentos

- **Webhook do Asaas.** No painel do Asaas (Integrações, Webhooks): URL `https://<domínio>/webhooks/pagamento/asaas`, o mesmo token de `PAGAMENTO_WEBHOOK_SEGREDO` e os eventos `PAYMENT_RECEIVED`, `PAYMENT_CONFIRMED` e `PAYMENT_DELETED`. Não precisa de túnel em produção. Passo a passo e testes em [pagamento-asaas.md](pagamento-asaas.md).
- **Fila.** Hoje nenhum trabalho usa fila: o webhook baixa a cobrança na própria requisição. Por isso não é preciso manter `queue:work` rodando. Se um dia houver trabalho em fila, ligue o worker (no VPS com o Supervisor; na compartilhada por cron a cada minuto com `php artisan queue:work --stop-when-empty`).
- **Agendador.** Há uma tarefa agendada: `avisos:enviar`, todo dia às 9h, que manda por e-mail os avisos de mensalidade das academias que ligaram a opção em Configurações. Para ela rodar, crie um cron de um minuto com `php artisan schedule:run` (no hPanel, em Avançado, Cron Jobs). Funciona nos dois tipos de plano. Sem o cron e sem `MAIL_*` configurado, nenhum aviso sai.

## 10. Atualizar o sistema (a cada versão)

Com o código em Git no servidor (SSH):

```bash
php artisan down
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
# enviar public/build novo, se a versão mudou o CSS ou o JS
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

Sem Git no servidor: envie os arquivos alterados e `public/build` novo e rode os mesmos comandos de `composer` e `artisan`.

Antes de cada atualização com migração, faça backup do banco.

## 11. Backup e operação

- **Banco.** Ative os backups automáticos do plano e faça também um `mysqldump` periódico para fora da Hostinger. Teste restaurar uma vez.
- **`.env` e `APP_KEY`.** Cópia fora do servidor (ver o passo 6).
- **Logs.** `storage/logs/laravel.log`. Com `LOG_LEVEL=warning` o arquivo cresce pouco; olhe de vez em quando. Nunca coloque o conteúdo do `.env` em chamado de suporte.
- **Atualizações de segurança.** `composer audit` antes de cada versão.
- **Monitoramento mínimo.** Um verificador externo gratuito apontando para `https://<domínio>/` avisa se o site cair.

## 12. Conferência final antes de abrir para uma academia

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` com `https://`.
- [ ] `https://<domínio>/dev/entrar` responde 404.
- [ ] `https://<domínio>/.env` e `https://<domínio>/storage/logs/laravel.log` respondem 404 ou 403.
- [ ] Cadeado do HTTPS válido e redirecionamento de `http://` para `https://`.
- [ ] Login por e-mail e senha funciona com a conta de um dono real, com o autenticador.
- [ ] Se o botão do Uwata estiver ligado: ele aparece em `/entrar` e a entrada funciona de ponta a ponta com a conta de um dono real (a conta local é ligada pelo mesmo e-mail).
- [ ] Webhook do Asaas recebeu um evento de teste e a cobrança baixou (se o gateway estiver ligado).
- [ ] Backup do banco restaurado uma vez num ambiente de teste.
- [ ] Cópia da `APP_KEY` guardada fora do servidor.
- [ ] Termos de Uso publicados (#31) antes de cadastrar alunos reais.

## Fontes consultadas

A pesquisa sobre a Hostinger não achou documentação oficial para o Laravel 13; a única página oficial é do Laravel 8. Os detalhes do painel mudam, então confira no seu plano antes de seguir cada passo.

- [How to deploy Laravel 8 at Hostinger](https://www.hostinger.com/support/6152127-how-to-deploy-laravel-8-at-hostinger/) (suporte oficial da Hostinger; método de copiar o conteúdo de `public/` para `public_html`).
- [How to Deploy Laravel Project on a Virtual Private Server](https://www.hostinger.com/my/tutorials/how-to-deploy-laravel/) (tutorial da Hostinger para VPS).
- [Deploy Laravel 13 on shared hosting without moving files](https://dev.to/itxshakil/how-to-deploy-laravel-13-on-shared-hosting-without-moving-files-11hj) (terceiro; `public_html` como link para `public`).
- [Deploy a Laravel app on Hostinger using Git](https://dev.to/vimuth7/deploy-a-laravel-app-on-hostinger-using-git-1ice) (terceiro; fluxo por Git).
