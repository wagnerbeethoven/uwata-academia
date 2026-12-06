# Rodar o projeto

## Pré-requisitos

PHP 8.4, Composer, Node 20 ou mais novo, MySQL com o banco `uwata_academia` criado. No Windows, use PowerShell para `php` e `composer` (o Bash não enxerga o PHP do Herd).

## Primeira vez

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
git config core.hooksPath .githooks
```

Ajuste `DB_*` no `.env` se o MySQL não for `root` sem senha em `127.0.0.1`.

## Subir

```bash
composer run dev
```

Sobe servidor (`php artisan serve`, porta 8000), fila e Vite. Os logs ficam em `storage/logs/laravel.log`; o `php artisan pail` não roda no Windows (exige a extensão `pcntl`), por isso saiu do `composer run dev`. Para só ver telas, `php artisan serve` mais `npm run dev` bastam. A home e `/entrar` abrem sem o Uwata.

## Contas de demonstração (só no ambiente local)

Depois de `php artisan migrate`, crie a academia de demonstração com a equipe, planos, três alunos, uma turma e dois interessados:

```bash
php artisan db:seed --class=DemoLocalSeeder
```

O seeder se recusa a rodar fora de `APP_ENV=local`. Pode rodar de novo: não duplica. As senhas abaixo são públicas de propósito e só valem na sua máquina.

| Quem | E-mail | Senha | Entra em |
| --- | --- | --- | --- |
| Equipe do Uwata (super-admin) | `equipe@academia.test` | `senha-local-12345` | `/admin/academias` |
| Dono | `dono@academia.test` | `senha-local-12345` | `/academia/academia-demo` |
| Gestor | `gestor@academia.test` | `senha-local-12345` | `/academia/academia-demo` |
| Recepção | `recepcao@academia.test` | `senha-local-12345` | Frequência |

Todas as contas têm o autenticador ligado com o segredo `JBSWY3DPEHPK3PXP` (cadastre no Google Authenticator, 1Password ou Authy para gerar o código de 6 números). A recepção também pede o código porque a conta foi criada com o autenticador.

Sem aplicativo no celular: com `APP_ENV=local` e `APP_DEBUG=true`, depois da senha a tela do código mostra o código do momento num aviso. Em produção isso nunca aparece.

Atalho sem senha nem código: abra `http://127.0.0.1:8000/dev/entrar`. Ele entra como dono da primeira academia do banco. Só funciona com `APP_ENV=local`, `APP_DEBUG=true` e pelo endereço `127.0.0.1` ou `localhost`.

A conta `test@example.com` (senha `password`) criada pelo `DatabaseSeeder` padrão não tem academia nem é da equipe, então não entra em nenhuma área.

Banco local: MySQL `uwata_academia` em `127.0.0.1:3306`, usuário `root` sem senha (valores do `.env.example`).

## Entrar na área da academia

Dono, gestor e recepção entram com conta local (D23), sem Uwata. Em desenvolvimento, deixe `MAIL_MAILER=log`: os e-mails de convite e de recuperação de senha caem em `storage/logs/laravel.log`, e o link está lá. O passo a passo completo está em [login-uwata.md](login-uwata.md). Resumo:

1. Dê acesso de super-admin a você: `php artisan equipe:adicionar <email>` e depois `php artisan equipe:acesso <email>` (senha e chave do autenticador). A entrada da equipe é `/entrar`, com a senha e o código do autenticador.
2. Cadastre uma academia em `/admin/academias/nova` com o e-mail do dono. O convite sai no e-mail (ou no log).
3. Abra o link do convite, crie a senha e ative o autenticador. O dono cai no painel da academia e convida gestor e recepção pela tela de Equipe.

O login com Uwata (D8) segue no código, mas não tem botão e só volta a ser necessário quando o aluno ou o professor entrar na Academia.

## Ver as telas sem o Uwata

O e2e cria uma academia com dados em todos os módulos e uma sessão aberta para o dono, sem passar pelo Uwata, em um SQLite à parte (`database/e2e.sqlite`). `npm run test:e2e` roda a varredura de largura de todas as telas e deixa esse banco montado. Serve para olhar as telas; não substitui o login real.

## Validar

```bash
composer ci:check   # Pint, PHPStan nível 7, Pest
npm run build
npm run test:e2e    # manual, fora do gate; porta 8002
```

## Problemas comuns

- `No application encryption key`: faltou `php artisan key:generate`.
- Tela sem estilo ou erro de CSP: o Vite parou ou sobrou `public/hot`. Rode `npm run dev` ou apague o arquivo.
- Login para no Uwata e não volta: confira a `redirect_uri` registrada no cliente (tem de ser igual à de `/entrar/uwata/retorno`) e as duas correções da branch `feature/oauth-provider`.
