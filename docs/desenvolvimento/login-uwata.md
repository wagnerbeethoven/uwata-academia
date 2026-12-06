# Login com Uwata e login local

Desde a D25 há uma tela de entrada só, `/entrar`, com o botão "Entrar com Uwata" (D8, abaixo) e o formulário de e-mail e senha locais (D23, no fim). Vale para dono, gestor, recepção e equipe do Uwata. A conta local é ligada ao Uwata pelo e-mail verificado na primeira entrada pelo Uwata, e o autenticador local, se ativo, é pedido também depois do Uwata.

Decisão D8 (`uwata-negocio/academia/decisoes.md`). O Uwata é o provedor de identidade (OAuth 2, authorization code com PKCE S256); a academia é cliente confidencial. Contrato do lado do Uwata: `uwata-app/docs/desenvolvimento/oauth-provedor.md`.

## Fluxo

1. `GET /entrar/uwata` gera `state` e `code_verifier`, guarda os dois na sessão e redireciona para `/oauth/authorize` do Uwata com `code_challenge` (S256) e escopo `identity`.
2. O usuário entra no Uwata (2FA e passkey valem) e aceita o consentimento na primeira vez.
3. `GET /entrar/uwata/retorno` tira `state` e `verifier` da sessão (uso único), compara o `state` em tempo constante, troca o `code` em `POST /api/oauth/token` e lê `GET /api/oauth/userinfo`.
4. Entra só quem já existe aqui (`uwata_user_id`) e é super-admin ou membro de uma academia, com e-mail verificado no Uwata. Ninguém é criado pelo login.
5. A sessão é regenerada. Nome e e-mail são atualizados a partir do Uwata. Aqui não existe senha.

## Configuração

Para ligar em produção, siga o roteiro em [login-uwata-producao.md](login-uwata-producao.md).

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

## Equipe do Uwata: plano B por senha (D22, D25)

Quem administra as academias (super-admin) entra pela tela única, com o botão do Uwata ou com e-mail, senha e código do aplicativo autenticador. `/admin/entrar` só redireciona para `/entrar`. A entrada por senha é o plano B para quando o Uwata estiver fora do ar.

Dar acesso a alguém da equipe, por SSH no servidor:

```bash
php artisan equipe:adicionar <email-no-uwata>   # marca como super-admin (precisa de conta ativa no Uwata)
php artisan equipe:acesso <email>               # pede a senha (mínimo 14 caracteres) e mostra a chave do autenticador
```

O segundo comando mostra a chave e o link `otpauth://` uma única vez. Cadastre no aplicativo autenticador (Google Authenticator, 1Password, Authy). Rodar o comando de novo troca a senha e a chave: é assim que se recupera o acesso de quem perdeu o aparelho.

Regras de segurança do login: só entra quem é super-admin e tem senha e segundo fator definidos; qualquer falha mostra a mesma mensagem, sem dizer se o e-mail existe; cinco erros seguidos bloqueiam por cinco minutos (por e-mail e IP); cada código do autenticador vale uma vez só; o segredo do segundo fator fica criptografado no banco com a `APP_KEY` (por isso a `APP_KEY` precisa de cópia fora do servidor).

## Conta local de quem opera a academia (D23)

Decisão D23 (`uwata-negocio/academia/decisoes.md`). Dono, gestor e recepção entram em `/entrar` com e-mail e senha criados na própria Academia, sem conta no Uwata.

### Convite

O convite também pode ser aceito com o Uwata (D25): o botão "Aceitar e entrar com Uwata" vincula a pessoa à academia sem criar senha, e ela entra pelo Uwata com o mesmo e-mail do convite.

1. A equipe do Uwata cadastra a academia em `/admin/academias/nova` e informa o e-mail do dono. O sistema envia o convite.
2. O dono abre o link do e-mail, escolhe o nome e uma senha de pelo menos 12 caracteres e já entra.
3. Na tela de Equipe, o dono convida gestor e recepção pelo e-mail. Convidar de novo o mesmo e-mail substitui o convite pendente (serve de reenvio). Convites pendentes aparecem na tela, com botão de cancelar.

O convite vale 7 dias e uma vez só. Só o hash do token fica no banco (tabela `convites`). Quem já tem senha só ganha o vínculo com a academia: a senha existente não muda por um link de e-mail. Quem veio do Uwata e ainda não tem senha local cria a primeira pelo convite ou por "Esqueci a senha".

### Papéis

| Papel | Pode |
| --- | --- |
| Dono | tudo da academia, inclusive equipe e configurações |
| Gestor | tudo, menos equipe e configurações |
| Recepção | frequência, matrículas (criar e consultar), consulta de alunos e de cobranças; ao entrar cai em Frequência |

A recepção não baixa, emite nem cancela cobrança, e não vê caixa, relatórios, retenção, planos nem exportação. A regra está em `app/Policies` (`opera` aceita qualquer membro, `administra` só dono e gestor).

### Entrada e autenticador

- `/entrar` pede e-mail e senha. Qualquer falha mostra a mesma mensagem. Cinco erros seguidos bloqueiam por cinco minutos (por e-mail e IP).
- Com autenticador ativo, a tela seguinte (`/entrar/codigo`) pede o código de 6 números. Cada código vale uma vez só.
- Dono, gestor e equipe do Uwata sem autenticador caem na tela `/conta/seguranca` em toda rota protegida (middleware `2fa`) e só passam depois de ativar. A recepção ativa se quiser, pelo menu "Autenticador".
- O segredo novo fica na sessão e só vai para o banco depois que a pessoa digita um código certo.
- Quem perdeu o aparelho: no servidor, `php artisan equipe:resetar-2fa <email>`; na próxima entrada a pessoa ativa outro. Para a equipe do Uwata, rode também `equipe:acesso`, porque ela não entra sem autenticador.

### Recuperação de senha

`/esqueci-senha` envia o link por e-mail, com a mesma resposta exista a conta ou não. O link vale 60 minutos e uma vez só. A senha nova precisa de 12 caracteres ou mais.

### E-mail

O convite e a recuperação dependem de SMTP no `.env` (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`). Pode ser o mesmo provedor do Uwata, com um remetente próprio da Academia. Com `MAIL_MAILER=log`, os e-mails só aparecem em `storage/logs/laravel.log`, útil em desenvolvimento: o link do convite sai de lá.
