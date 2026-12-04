# Referência: LaraGym

O [LaraGym](https://github.com/johndavedecano/laragym) serve só de referência de domínio (D4 em `uwata-negocio/academia/decisoes.md`). O repositório não tem licença, então nenhum código dele entra aqui. Esta página registra o que a leitura do modelo ensinou e onde o Uwata Academia faz diferente.

## O que aproveitar (a ideia, reescrita)

| LaraGym | Uso aqui |
|---|---|
| `Branch` | `Filial`, dentro de uma `Academia` |
| `Package` (plano) com `Cycle` (ciclo em dias) | `Plano` com periodicidade; vale manter o ciclo como entidade para planos mensal, trimestral e anual |
| `Service` e `package_services` | Serviços incluídos em cada plano (musculação, aulas, avaliação) |
| `Subscription` | `Matrícula`: aluno, plano, início, vencimento, suspensão, situação |
| `Attendance` (usuário, filial, `checked_in_at`) | `Frequência` por check-in, por filial |
| `user_branches` | Quais filiais o aluno e o professor frequentam |
| Soft delete em tudo | Manter nas entidades de cadastro; histórico financeiro nunca some |

## O que não repetir

| Problema no LaraGym | Como fica aqui |
|---|---|
| `amount` como `decimal` lido como `float` | Centavos inteiros ou `decimal` com cast preciso; nunca `float` |
| `expires_at` e `suspended_at` com `DEFAULT CURRENT_TIMESTAMP`: a matrícula nasce vencida e suspensa | Colunas nulas; o vencimento é calculado do plano e a suspensão é explícita |
| `status` como texto livre | `enum` de domínio (`MatriculaStatus`, `PlanoStatus`) |
| Sem tenant: uma academia só | `Academia` como tenant; toda tabela de dado de aluno carrega `academia_id` e é escopada |
| `User` e perfil de academia juntos | Identidade no Uwata; aqui `uwata_user_id` mais o vínculo com a academia |
| Sem pagamento, só matrícula | Cobrança como entidade própria (M03), com idempotência por evento do gateway |
| Sem unicidade: dois check-ins iguais, duas matrículas ativas | Índice único para matrícula ativa por aluno e plano; janela mínima entre check-ins |
| Chaves estrangeiras sem política de exclusão | `restrictOnDelete` em financeiro, `cascade` só em dado derivado |
| Auth com Sanctum e front SvelteKit separado | Login pelo Uwata (OAuth, `product-uwata#250`); Livewire, sem SPA |
| Sem testes de autorização | Teste de URL forjada por recurso, desde o primeiro |

## Pontos em aberto

Se o plano da academia pode misturar ciclos, se a matrícula congela por viagem ou lesão e se há taxa de adesão são decisões de negócio. Vão para `uwata-negocio/academia/decisoes.md`, não para o código.
