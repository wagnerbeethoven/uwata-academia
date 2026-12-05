# Uwata Academia

Gestão de academia: alunos, planos, matrículas, frequência e cobrança. Produto à parte do [Uwata](https://github.com/wagnerbeethoven/product-uwata), integrado a ele por API.

Estado: M00 a M04 em andamento. Prontos: login com Uwata (OAuth com PKCE), painel interno de academias, e a área da academia com filiais, planos, serviços, matrículas, professores e check-in na recepção. Faltam cobrança (M03, espera P1 e P2), QR e catraca (P3) e inadimplência. O que falta e por quê fica nas issues.

## Onde está o quê

- Decisões de negócio: [`uwata-negocio/academia`](https://github.com/wagnerbeethoven/uwata-negocio/tree/main/academia)
- Trabalho em aberto: issues deste repositório, no project [Uwata Roadmap](https://github.com/users/wagnerbeethoven/projects/1), label `academia`
- Regra: o repositório documenta como funciona; a issue guarda o que falta e por quê.

## Stack prevista

Laravel 13, PHP 8.4, MySQL, Livewire 4, Flux UI, Tailwind CSS 4, Pest. A mesma do Uwata.

## Executar localmente

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
composer run dev
```

Banco MySQL esperado: `uwata_academia`. Validar tudo: `composer ci:check` e `npm run build`. Padrões em [docs/desenvolvimento/padroes.md](docs/desenvolvimento/padroes.md).

## Referência de domínio

O [LaraGym](https://github.com/johndavedecano/laragym) serve só de referência de nomes e relações (`Branch`, `Package`, `Cycle`, `Subscription`, `Service`, `Activity`, `Attendance`). Não tem licença: nenhum código dele entra aqui.
