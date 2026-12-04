# Uwata Academia

Gestão de academia integrada ao Uwata (acompanhamento de treino). Em planejamento.

## Contexto

- Cliente: academia que contrata professores. Decisões D1 a D4 em `uwata-negocio/academia/decisoes.md`; leia antes de propor arquitetura.
- O Uwata é dono da identidade (aluno e professor). Aqui só existe `uwata_user_id` como referência externa.
- Não copiar código do LaraGym (sem licença). Só o modelo de domínio serve de referência.
- Código do Uwata para consulta: `C:\Users\wagne\Documents\Projetos\uwata`. Não editar o Uwata a partir daqui.

## Stack

Laravel 13, PHP 8.4, MySQL, Livewire 4, Flux UI, Tailwind CSS 4, Pest. Seguir as convenções de `uwata/CLAUDE.md` (Blade, Alpine, formulários, copy) quando a mesma stack for adotada.

## Convenções

- Commit direto na `main` para mudança pequena; `feature/<nome>` para trabalho grande.
- Item concluído fecha com `fixes #N`.
- Decisão de negócio vai para `uwata-negocio/academia/`, não para este repositório.
