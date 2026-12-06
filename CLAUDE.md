# Uwata Academia

Gestão de academia integrada ao Uwata (acompanhamento de treino). Em construção: M01, M02 e M04 com a primeira fatia pronta, mais acesso da equipe, régua de contato, contrato, atividade e reajuste de preço (ver [varredura](docs/planejamento/varredura-2026-12-05.md)); M03 (cobrança) espera P1 e P2.

## Contexto

- Cliente: academia que contrata professores. Decisões D1 a D5 em `uwata-negocio/academia/decisoes.md`; leia antes de propor arquitetura.
- O Uwata é dono da identidade (aluno e professor). Aqui só existe `uwata_user_id` como referência externa.
- Não copiar código do LaraGym (sem licença). Só o modelo de domínio serve de referência.
- Código do Uwata para consulta: `C:\Users\wagne\Documents\Projetos\uwata\uwata-app`. Não editar o Uwata a partir daqui.

## Stack

Laravel 13, PHP 8.4, MySQL, Livewire 4, Flux UI, Tailwind CSS 4, Pest 4, Pint e PHPStan nível 7 (Larastan). Mesma do Uwata.

## Padrões

- Segurança, qualidade e código: [docs/desenvolvimento/padroes.md](docs/desenvolvimento/padroes.md). Leia antes de escrever código novo.
- Visual: UI v2 do Uwata como único visual ([design-system.md](docs/desenvolvimento/design-system.md)). O nome do produto vem de `config('app.name')`; nunca fixo na view (D5).
- Convenções de Blade, Alpine, formulários e CSS: as de `C:\Users\wagne\Documents\Projetos\uwata\uwata-app\CLAUDE.md`. Em conflito, vale a regra mais estrita.
- Domínio: [docs/referencia-laragym.md](docs/referencia-laragym.md) diz o que aproveitar e o que não repetir.

## Gate

`composer ci:check` (Pint, PHPStan, Pest) roda no pre-commit. Ative uma vez por clone: `git config core.hooksPath .githooks`. Nunca `--no-verify` na `main`.

PHP no Windows: usar PowerShell (`php`, `composer`); o Bash não enxerga o PHP do Herd.

## Convenções

- Commit direto na `main` para mudança pequena; `feature/<nome>` para trabalho grande. Nunca worktrees.
- Item concluído fecha com `fixes #N`.
- Decisão de negócio vai para `uwata-negocio/academia/`, não para este repositório.
