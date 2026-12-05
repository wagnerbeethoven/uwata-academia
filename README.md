# Uwata Academia

Gestão de academia: alunos, planos, matrículas, frequência e cobrança. Produto à parte do [Uwata](https://github.com/wagnerbeethoven/product-uwata), integrado a ele por API.

Estado: M00 a M04 com a primeira fatia pronta. Prontos: login com Uwata (OAuth com PKCE), painel interno de academias, e a área da academia com painel, filiais, planos, serviços, matrículas (com detalhe), professores, check-in na recepção, cobrança manual com renovação e inadimplência, relatórios, equipe e configurações. Faltam o gateway de pagamento (Asaas, espera a decisão P5), QR de acesso e a validação jurídica da LGPD (P4). O que falta e por quê fica nas issues.

## Onde está o quê

- Decisões de negócio: [`uwata-negocio/academia`](https://github.com/wagnerbeethoven/uwata-negocio/tree/main/academia)
- Trabalho em aberto: issues deste repositório, no project [Uwata Roadmap](https://github.com/users/wagnerbeethoven/projects/1), label `academia`
- Regra: o repositório documenta como funciona; a issue guarda o que falta e por quê.

## Stack prevista

Laravel 13, PHP 8.4, MySQL, Livewire 4, Flux UI, Tailwind CSS 4, Pest. A mesma do Uwata.

## Executar localmente

Passo a passo, com o login pelo Uwata e os problemas comuns: [docs/desenvolvimento/rodar-local.md](docs/desenvolvimento/rodar-local.md). Em resumo: `composer install`, `npm install`, `cp .env.example .env`, `php artisan key:generate`, `php artisan migrate` e `composer run dev`. Validar tudo: `composer ci:check`. Padrões em [docs/desenvolvimento/padroes.md](docs/desenvolvimento/padroes.md); regras já implementadas em [docs/desenvolvimento/regras-dos-modulos.md](docs/desenvolvimento/regras-dos-modulos.md).

## Referência de domínio

O [LaraGym](https://github.com/johndavedecano/laragym) serve só de referência de nomes e relações (`Branch`, `Package`, `Cycle`, `Subscription`, `Service`, `Activity`, `Attendance`). Não tem licença: nenhum código dele entra aqui.
