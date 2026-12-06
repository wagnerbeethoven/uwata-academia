# Ligar o "Entrar com Uwata" em produção

Roteiro para quem tem acesso aos dois servidores: o do Uwata (`uwata-app`) e o da Academia (`academia.uwata.app.br`). Contexto e fluxo em [login-uwata.md](login-uwata.md); decisões D8 e D25 em `uwata-negocio/academia/decisoes.md`.

O botão é opcional. Sem as variáveis do Uwata no `.env` da Academia, ele não aparece e o login por e-mail e senha continua funcionando. Dá para fazer só a parte 2 e deixar o OAuth para depois.

## Antes de começar

- A branch `feature/oauth-provider` já está na `main` do `uwata-app`. Basta o Uwata de produção estar atualizado com a `main`.
- O Google e a Apple são configurados **só no Uwata**. O callback do Google é o do Uwata. A Academia não tem rota de callback de provedor e não precisa de nada no Google Cloud Console.
- Pendência de negócio: emitir o cliente OAuth em produção só depois da base legal da LGPD (P4, `uwata-academia#9`) e da revisão do texto da tela de consentimento. Se isso ainda não foi fechado, não faça a parte 1 e deixe as variáveis do OAuth vazias.

## 1. Servidor do Uwata (`uwata-app`)

Atualizar e criar as tabelas do OAuth:

```bash
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
```

Chaves de assinatura dos tokens. Escolha uma das duas formas; sem elas o endpoint de token falha:

```bash
php artisan passport:keys        # guarde os arquivos fora do repositório
```

ou defina `PASSPORT_PRIVATE_KEY` e `PASSPORT_PUBLIC_KEY` no `.env`. Nunca versione as chaves.

Registrar o cliente da Academia e emitir o token de integração. Cada comando mostra o segredo **uma única vez**, então anote:

```bash
php artisan oauth:client "Uwata Academia" https://academia.uwata.app.br/entrar/uwata/retorno
php artisan integration:token academia --scope=users:read --scope=relationships:read --days=90
```

- O primeiro devolve `client_id` e `client_secret`. O endereço de retorno precisa ser idêntico ao da Academia, caractere a caractere, sem curinga.
- O segundo devolve o token de integração (`UWATA_API_TOKEN`). Ele vale 90 dias: marque a renovação.

Recarregar o cache:

```bash
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

## 2. Servidor da Academia (`academia.uwata.app.br`)

No `.env` de produção:

```
UWATA_API_URL=https://<url-do-uwata-em-producao>
UWATA_API_TOKEN=<token do integration:token>
UWATA_OAUTH_CLIENT_ID=<client_id>
UWATA_OAUTH_CLIENT_SECRET=<client_secret>
```

Atualizar o código e a configuração:

```bash
git pull origin main
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Se a versão mudou o CSS ou o JS, envie também o `public/build` novo. Depois de qualquer mudança no `.env`, rode `php artisan config:cache` de novo. Passo a passo geral do servidor em [hospedagem-hostinger.md](hospedagem-hostinger.md).

## 3. Conferir

1. Abra `https://academia.uwata.app.br/entrar`. O botão "Entrar com Uwata" deve aparecer. Se não aparecer, falta uma das três variáveis (`UWATA_API_URL`, `UWATA_OAUTH_CLIENT_ID`, `UWATA_OAUTH_CLIENT_SECRET`) ou o `config:cache` não foi refeito.
2. Entre com a conta do Uwata de um dono já convidado. Na primeira vez a conta local é ligada pelo mesmo e-mail verificado.
3. Se o dono ativou o autenticador na Academia, o código dele é pedido também depois do Uwata.
4. Teste o convite com "Aceitar e entrar com Uwata" usando um e-mail novo.

## Se algo falhar

| Sintoma | Causa provável |
| --- | --- |
| Botão não aparece | variável do OAuth vazia ou `config:cache` velho |
| "O login com o Uwata não está disponível agora." ao clicar | `UWATA_API_URL` errada ou Uwata fora do ar; veja `storage/logs/laravel.log` |
| Uwata mostra erro de `redirect_uri` | o endereço do `oauth:client` difere do da Academia (esquema, domínio ou caminho) |
| Volta para o login com "Sua conta do Uwata ainda não tem acesso a nenhuma academia." | o e-mail do Uwata não é de nenhum membro nem da equipe; convide a pessoa pela tela de Equipe |
| Volta para o login com "Não foi possível confirmar sua conta no Uwata." | e-mail da conta do Uwata não verificado |
| Erro ao trocar o código no Uwata | chaves do Passport ausentes (`passport:keys` ou `PASSPORT_*`) |
| Para de funcionar depois de uns 90 dias | token de integração expirou; emita outro com `integration:token` e atualize `UWATA_API_TOKEN` |

## Plano B

O login por e-mail e senha não depende do Uwata. A equipe entra por `/entrar` com a senha e o autenticador definidos no servidor por `php artisan equipe:acesso <email>`.
