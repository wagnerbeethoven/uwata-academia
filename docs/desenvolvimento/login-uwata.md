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

## Rodar o fluxo de ponta a ponta no navegador

O fluxo já foi percorrido com o Uwata real (login, consentimento, retorno e as telas da academia), com Chromium. Para repetir sem tocar no seu banco de desenvolvimento:

1. No Uwata, use um banco descartável: copie a estrutura do banco de desenvolvimento (sem dados) e rode as migrations pendentes nele. O histórico de migrations do Uwata não roda do zero (uma delas consulta uma coluna criada depois), então `migrate:fresh` falha.
2. No Uwata, rode `php artisan passport:keys`, registre o cliente com `redirect_uri` igual a `http://127.0.0.1:8002/entrar/uwata/retorno` e emita um token de integração com `users:read` e `relationships:read` (`php artisan integration:token`).
3. Suba o Uwata e a academia (`php artisan serve` em portas diferentes), apontando a academia para o Uwata com `UWATA_API_URL`, `UWATA_API_TOKEN` e as credenciais do cliente. Use uma `APP_KEY` de teste.
4. A equipe entra por `equipe:adicionar <email>`; o professor do Uwata precisa ter CREF informado para passar pela tela de termos.

O teste achou dois defeitos do lado do Uwata, já corrigidos na branch `feature/oauth-provider`: o login descartava o retorno à autorização, e a CSP da página de login bloqueava o último redirecionamento para quem já tinha consentido. Se o login parar no Uwata sem voltar, olhe esses dois pontos primeiro.

## Pendente

Aluno entrar pela academia (ver matrícula e frequência) chega com o M02 e o M04.

## Login próprio da equipe do Uwata (D22)

Quem administra as academias (super-admin) também pode entrar em `/admin/entrar`, com e-mail, senha e código do aplicativo autenticador. Dono, gestor e aluno continuam entrando só pelo Uwata.

Dar acesso a alguém da equipe, por SSH no servidor:

```bash
php artisan equipe:adicionar <email-no-uwata>   # marca como super-admin (precisa de conta ativa no Uwata)
php artisan equipe:acesso <email>               # pede a senha (mínimo 14 caracteres) e mostra a chave do autenticador
```

O segundo comando mostra a chave e o link `otpauth://` uma única vez. Cadastre no aplicativo autenticador (Google Authenticator, 1Password, Authy). Rodar o comando de novo troca a senha e a chave: é assim que se recupera o acesso de quem perdeu o aparelho.

Regras de segurança do login: só entra quem é super-admin e tem senha e segundo fator definidos; qualquer falha mostra a mesma mensagem, sem dizer se o e-mail existe; cinco erros seguidos bloqueiam por cinco minutos (por e-mail e IP); cada código do autenticador vale uma vez só; o segredo do segundo fator fica criptografado no banco com a `APP_KEY` (por isso a `APP_KEY` precisa de cópia fora do servidor).
