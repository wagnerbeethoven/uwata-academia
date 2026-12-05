# Padrões de qualidade e código

O Uwata Academia segue os padrões do Uwata. Quando uma regra do Uwata valer aqui, vale igual; este documento lista o que já está ativo e o que falta trazer.

## Gate de qualidade

Roda na máquina do responsável, antes de cada commit (`.githooks/pre-commit`). Ative uma vez por clone:

```bash
git config core.hooksPath .githooks
```

| Passo | Comando | Regra |
|---|---|---|
| Lint | `composer lint:check` | Pint, preset `laravel` |
| Tipos | `composer types:check` | PHPStan nível 7 com Larastan; sem `@phpstan-ignore` nem baseline |
| Testes | `php artisan test` | Pest 4 |
| Tudo | `composer ci:check` | Os três, na ordem acima |

`git commit --no-verify` pula o gate: não usar na `main`. O GitHub Actions (`guard.yml`) só barra `.env` versionado.

## Código

- `declare(strict_types=1)` em classe nova. Tipos em parâmetros e retornos.
- Valor em dinheiro: inteiro em centavos ou `decimal`, nunca `float`. Peso e carga seguem a mesma regra.
- Fuso: `America/Sao_Paulo` no app. Filtro por dia usa intervalo (`startOfDay()` e `endOfDay()`), não `whereDate()` em coluna indexada.
- Estado de domínio é `enum`, nunca string solta (o LaraGym usa `status` em texto; não repetir).
- Operações relacionadas usam transação. Efeito assíncrono corre depois da gravação, e repetir não pode duplicar cobrança nem aviso.
- Blade: nunca `@context`/`@type` inline; JSON-LD sai de array PHP com `json_encode`. Usar `@php ... @endphp` em bloco.
- Livewire: sem expressão Alpine que a CSP não aceite (sem `a(); b()` em atributo).

## Segurança

Valem as regras de `uwata/docs/seguranca/modelo-de-ameaca-m01.md`, aplicadas a este domínio.

- **Isolamento por academia.** Toda consulta de dado de aluno, matrícula, frequência ou cobrança é escopada pela academia do usuário. Teste de URL forjada para cada recurso novo.
- **Autorização no servidor.** Policy em toda ação; esconder o controle não protege. Acesso negado responde 404 quando revelar a existência já vazaria dado.
- **Identidade é do Uwata.** Aqui só existe `uwata_user_id`. Nunca guardar senha de usuário do Uwata.
- **Dado mínimo.** Treino e saúde ainda não entram aqui. Entram por bloco, só com a linha correspondente nos Termos de Uso e a tela própria (D18 e D19 em `uwata-negocio/academia/decisoes.md`). Log e evento carregam ids e estado mínimo.
- **CSP e cabeçalhos.** `SecurityHeaders` já aplica CSP com nonce, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy` e HSTS em produção; `SecurityHeadersTest` trava isso. Nada de `unsafe-eval`.
- **Segredo só no ambiente.** `.env` nunca vai para o git.
- **Webhook de pagamento.** Assinatura verificada, idempotência por id do evento, resposta rápida e processamento em fila.
- **Auditoria.** Ação administrativa e de cobrança grava evento com ator e ids, sem corpo da requisição.

## Guardas trazidos do Uwata

Rastreado em `uwata-academia#10`:

- `CssRatchetTest`: breakpoints fora da escala, `!important` sem comentário, estilo de componente fora do arquivo dono, altura fixa de controle. Baseline em `tests/Fixtures/css-ratchet.json`, que só encolhe.
- `CopyRatchetTest`: termos proibidos no texto visível (`VisibleText`). Baseline em `tests/Fixtures/copy-ratchet.json`. Só termos genéricos de UX por enquanto; o glossário de domínio da academia (aluno, matrícula, mensalidade) entra quando o negócio o definir.
- `AlpineCspExpressionsTest`: várias instruções num atributo Alpine quebram no build CSP.
- `AuthorizationGapsTest`: toda rota exige `auth` ou está em `PUBLIC_ROUTES`. Policy por recurso vira teste próprio em cada módulo.
- `.githooks/pre-push` (`scripts/pre-push.sh`): `.env`, `ci:check`, `composer audit` e `npm audit` (`scripts/npm-audit.mjs`, com lista de aceitos).
- Playwright (`npm run test:e2e`, manual, fora do gate): `tests/e2e/width-sweep.spec.js` abre cada tela em 390, 1024, 1280 e 1536 px sem rolagem lateral e sem erro de CSP, e confere a CSP com nonce. Tela nova entra em `SCREENS` (`public` ou `authenticated`). Sobe servidor próprio na porta 8002 com SQLite em `database/e2e.sqlite`. As telas autenticadas usam `tests/e2e/seed.php`, que cria uma academia de teste (slug aleatório) com dados em cada módulo e grava uma sessão aberta para o dono, sem passar pelo Uwata; tela nova com dado próprio ganha a linha no seed. O e2e traz a própria `APP_KEY` de teste e não depende do `.env`. Um `public/hot` esquecido (servidor Vite parado) quebra a varredura com erro de CSP: apague o arquivo ou rode `npm run dev`.

## Ainda por trazer

- `AlpineStateEscapingTest`: depende de telas com `x-data` alimentado por query ou input. Trazer quando a primeira existir.
