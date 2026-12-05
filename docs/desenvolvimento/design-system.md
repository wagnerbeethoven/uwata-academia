# Design system

O Uwata Academia usa o visual novo do Uwata (a UI v2) como único visual. Não existe flag nem versão antiga aqui.

## Origem

Copiado do repositório `product-uwata` no commit `ef0350d3` (`main`). A cópia é um ponto de partida; a fonte da verdade do visual continua no Uwata.

O que veio:

- Tokens e tema: `resources/css/theme.css`, `resources/css/components/base.css`, fontes Instrument Sans em `resources/fonts/`.
- Layout: `resources/css/layout/primitives.css` e `<x-layout.*>` (`page`, `stack`, `grid`, `split`, `row`, `cluster`, `card`, `actions`). Guia: `uwata/docs/design/layout.md`.
- Visual novo: `ui-v2.css` e `shell.css`.
- Componentes genéricos: botão, campo, badge, diálogo, estado vazio, filtro, avatar, migalhas, lista de detalhes, disclosure, aviso, toast, tabela, paginação, abas, passos, escolha.
- `<x-ui.*>` correspondentes e `App\Support\LayoutProps` e `ActionIcon`.

O que ficou de fora: tudo de treino (sessão, prescrição, exercícios, anamnese, saúde, ranking), landing e páginas públicas, a casca do app (`sidebar`), e o JavaScript do Uwata.

## Regras

- Largura de página vem de `<x-layout.page>` (`narrow` 720, `medium` 1080, `wide` 1440), nunca de `max-width` solto.
- Tokens claro e escuro são auto-contidos; um não vaza no outro.
- Marca: Uwata por padrão (D5 em `uwata-negocio/academia/decisoes.md`). O nome vem de `config('app.name')`, nunca fixo na view. Cor e fonte ficam em variáveis CSS, para a porta do whitelabel continuar aberta.

## Ícones e limpeza pendente

Ícones: Lucide (`lucide-static`, licença em `resources/icons/LUCIDE-LICENSE`), como no uwata-app. `actions.json` mapeia ação para ícone e rótulo; `lucide.json` é gerado a partir dele com `npm run icons:sync`. Ação nova: editar `actions.json` e rodar o script.

## Sincronizar com o Uwata

Mudança de token ou componente no Uwata não chega sozinha. Quando um terceiro produto surgir, extrair um pacote compartilhado em vez de manter três cópias.

## Pessoas, fotos e cabeçalhos (2026-12-05)

- `<x-ui.avatar :nome="..." size="sm|md|lg|xl|2xl">`: iniciais em círculo, como no Uwata. Aceita `src` para a foto. Hoje a foto não chega: ela fica num disco privado do Uwata e só sai pela rota `/fotos/{user}`, com checagem de acesso. O pedido do endpoint para a Academia está em `product-uwata#251`. A Academia nunca guarda cópia da foto.
- `<x-ui.pessoa :nome="..." :href="..." size="sm">`: avatar, nome e uma linha de contexto, para listas e tabelas. Fichas (aluno, professor, matrícula) usam o avatar `xl` ao lado do título, na classe `.ac-head__pessoa`.
- Cabeçalho de página: `<header class="ac-head" data-page-heading>`. O atributo `data-page-heading` traz o estilo do título e a linha de baixo do Uwata (`shell.css`).
- Filtro por situação: `<x-ui.tabs>` com `<x-ui.tab :count>`, como nas telas do Uwata, em vez de componente próprio.
- Contexto de produto e de design para o Impeccable: `PRODUCT.md` na raiz.
