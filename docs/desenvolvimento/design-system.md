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

Ícones: Lucide (`lucide-static`, licença em `resources/icons/LUCIDE-LICENSE`), como no uwata-app. `actions.json` mapeia ação para ícone e rótulo; `lucide.json` é gerado a partir dele com `npm run icons:sync`. Ação nova: editar `actions.json` e rodar o script. `ui-v2.css` tem trechos de treino; conferir e remover o que nenhuma tela usar.

## Sincronizar com o Uwata

Mudança de token ou componente no Uwata não chega sozinha. Quando um terceiro produto surgir, extrair um pacote compartilhado em vez de manter três cópias.
