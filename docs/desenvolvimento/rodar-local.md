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

## Entrar na área da academia

O login passa pelo Uwata (D8), então precisa de um Uwata no ar e de três coisas no `.env`: `UWATA_API_URL`, `UWATA_API_TOKEN` e as credenciais do cliente OAuth (`UWATA_OAUTH_CLIENT_ID` e `UWATA_OAUTH_CLIENT_SECRET`). O passo a passo, com o cliente OAuth e o primeiro acesso da equipe, está em [login-uwata.md](login-uwata.md). Resumo:

1. No Uwata, na branch `feature/oauth-provider` (ainda sem merge): `php artisan passport:keys`, `php artisan oauth:client "Uwata Academia" http://127.0.0.1:8000/entrar/uwata/retorno` e `php artisan integration:token academia --scope=users:read --scope=relationships:read --days=90`.
2. Na academia, preencha o `.env` com os valores dessa saída e rode `php artisan equipe:adicionar <email-no-uwata>` para dar acesso de super-admin.
3. Abra `/entrar`, escolha entrar com o Uwata e cadastre uma academia em `/admin/academias`. O dono entra e cai no painel da academia.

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
