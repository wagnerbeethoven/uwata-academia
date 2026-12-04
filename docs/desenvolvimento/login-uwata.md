# Login com Uwata

Decisão D8 (`uwata-negocio/academia/decisoes.md`). O Uwata é o provedor de identidade (OAuth 2, authorization code com PKCE S256); a academia é cliente confidencial. Contrato do lado do Uwata: `uwata-app/docs/desenvolvimento/oauth-provedor.md`.

## Fluxo

1. `GET /entrar/uwata` gera `state` e `code_verifier`, guarda os dois na sessão e redireciona para `/oauth/authorize` do Uwata com `code_challenge` (S256) e escopo `identity`.
2. O usuário entra no Uwata (2FA e passkey valem) e aceita o consentimento na primeira vez.
3. `GET /entrar/uwata/retorno` tira `state` e `verifier` da sessão (uso único), compara o `state` em tempo constante, troca o `code` em `POST /api/oauth/token` e lê `GET /api/oauth/userinfo`.
4. Entra só quem já existe aqui (`uwata_user_id`) e é super-admin ou membro de uma academia, com e-mail verificado no Uwata. Ninguém é criado pelo login.
5. A sessão é regenerada. Nome e e-mail são atualizados a partir do Uwata. Aqui não existe senha.

## Configuração

```
UWATA_API_URL=https://uwata.exemplo.com.br
UWATA_OAUTH_CLIENT_ID=
UWATA_OAUTH_CLIENT_SECRET=
```

O cliente é registrado no servidor do Uwata: `php artisan oauth:client "Uwata Academia" https://<academia>/entrar/uwata/retorno`. Mostra `client_id` e `client_secret` uma vez. Em produção, só depois da base legal da LGPD (`uwata-academia#9`).

## Primeiro acesso da equipe

`php artisan equipe:adicionar <email>` dá acesso de super-admin a uma conta do Uwata (precisa de `UWATA_API_TOKEN` com `users:read`). Donos de academia entram porque o painel os vincula ao cadastrar a academia.

## Pendente

Aluno entrar pela academia (ver matrícula e frequência) chega com o M02 e o M04.
