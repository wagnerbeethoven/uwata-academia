# Landing de vendas da Uwata Academia

Plano da página pública que apresenta o produto às academias e leva a agendar uma reunião. Origem: D12 e D20 em `uwata-negocio/academia/decisoes.md` e a issue #29. Primeira versão construída em 2026-12-05 (rota `/`, `resources/views/home.blade.php`, `resources/css/components/landing.css`). O brief e o contrato de direção ficam em `.impeccable/surfaces/landing.md`.

## Decisões tomadas (2026-12-05)

- Onde fica: nesta aplicação, como rota pública, no lugar da home atual (`/`), que hoje está vazia. Atende o subdomínio da academia e usa o visual do Uwata.
- Ação única: agendar reunião por link de agenda externo (Cal.com, Calendly ou Google Agenda). Não há formulário nem pagamento na página. Motivo: a venda é assistida (D20), o link não guarda dado pessoal aqui e não exige texto novo nos Termos (#31).
- Prova: só o produto, com capturas reais da academia de demonstração "Forma Viva". Sem depoimento, sem nome de cliente e sem número que não exista.

## Quem lê e o que decide

O dono da academia (ou o gestor), que hoje controla matrícula e mensalidade em planilha ou em outro sistema. Ele precisa entender em poucos segundos o que muda no dia a dia e quanto custa, e então marcar uma conversa. Compra sozinha não é o objetivo.

## Estrutura da página

1. Abertura: o que o produto faz em uma frase, o preço de entrada e o botão "Agendar reunião".
2. O problema da recepção: quem pagou, quem deve, quem sumiu. Sem inventar dado.
3. O produto em uso: capturas reais do painel, de cobranças, da lista de alunos e da retenção. É a seção principal.
4. Ligação com o Uwata: o aluno e o professor são os mesmos do app de treino. É o que um sistema de gestão genérico não tem.
5. Preço, explicado com clareza (abaixo).
6. Como funciona a entrada: reunião, cadastro, importação dos dados e instruções de uso.
7. Perguntas frequentes: migração de outro sistema, quem recebe o dinheiro, quanto o aluno paga de taxa, dados e LGPD.
8. Chamada final repetindo o botão de agendar.

## Preço na página

- R$ 180,00 por mês por academia, mais R$ 390,00 de setup. Anualidade de R$ 2.160,00. Limite do plano: no máximo 100 alunos por professor. A página não promete alunos ilimitados.
- Promoção de migração: quem troca de outro sistema ganha o primeiro ano de mensalidade e paga só o setup. O setup cobre cadastro, reunião, importação de dados, instruções de uso e o suporte previsto.
- Cobrança do aluno: a taxa é paga pelo aluno, 4% da mensalidade com teto de R$ 4,00. A academia recebe a mensalidade cheia.
- Nota fiscal e cobrança integradas: setup em dobro e R$ 0,82 por operação por aluno (D17).

Cuidados antes de publicar:

- A frase sobre a taxa só deve ir ao ar depois de confirmar a tarifa real do Asaas em produção (#30). No sandbox o Asaas retém R$ 0,99 por cobrança, e a premissa de que os 4% cobrem o custo ainda não foi provada.
- O mês 13 da promoção (P6) não está decidido. A página não deve prometer renovação automática nem silenciar sobre o que acontece depois do primeiro ano. Sugestão de texto: "Depois do primeiro ano, R$ 180,00 por mês, combinado na reunião."

## Direção visual

Superfície de venda, então a página pode ter mais voz que as telas do sistema, mas continua sendo Uwata: mesma marca, mesma família tipográfica e as mesmas cores, sem rótulos soltos acima dos títulos e sem cartões iguais em fila como estrutura. O destaque são as capturas do produto, no tamanho em que se leem. O nome da academia não aparece como marca; a marca é o Uwata (D5).

## O que preciso de você

- O link de agenda para o botão.
- Confirmar se o preço de R$ 180,00 e o setup podem aparecer na página, ou se a equipe prefere falar de valor só na reunião.
- Confirmar o texto do mês 13 (P6).
- Decidir se a página fala do módulo de nota fiscal e cobrança integradas ou se ele fica para a conversa.

## Construção

1. Rota pública `/` com a página nova, em Blade, no padrão de layout do Uwata.
2. Capturas geradas do banco de demonstração, em largura de desktop e de celular, otimizadas.
3. Conferência em 390, 1024, 1280 e 1536 px, sem rolagem lateral e sem erro de CSP, no e2e que já existe para a home.
4. Metadados de busca e de compartilhamento (título, descrição, imagem), e dados estruturados em array PHP renderizados com `json_encode` (nunca JSON-LD inline no Blade).
5. Sem cookie de análise até existir decisão sobre isso (LGPD).

## Estado da primeira versão

- Estrutura escolhida (delegada ao assistente): a jornada de um aluno, a Camila, em seis atos, cada um com uma captura real da academia de demonstração.
- Link de agenda: variável `AGENDA_URL`. Sem ela, o botão leva à página de contato do Uwata (`https://uwata.app.br/contact`). Falta o link real.
- Fora da página, de propósito, até haver confirmação: a taxa de 4% do aluno (tarifa real do Asaas, #30) e o módulo de nota fiscal e cobrança integradas.
- O texto do mês 13 usa a sugestão: "Depois do primeiro ano, R$ 180 por mês, combinado na reunião." Falta confirmar (P6).
- As capturas ficam em `public/img/landing/` e foram geradas do banco de demonstração. Para refazer, subir o servidor com o banco de demonstração e recapturar as telas.
- Fotos e personagens (2026-12-05): a página sorteia, a cada carregamento, um aluno e um professor de sete pares fixos (`App\Support\PersonaDaLanding`). A jornada abre com a foto do par sorteado e o fechamento mostra outro par. Nome, gênero, textos ("Ela entra." ou "Ele entra.") e foto andam juntos. `?persona=<slug>` fixa a escolha para conferir. Os pares variam gênero, idade, cor de pele, biotipo e a cor da roupa (laranja, preto, branco, verde, coral).
- Fundo com foto (2026-12-05): a abertura e o fechamento usam a foto como fundo, no padrão dos heróis do Uwata: a foto ocupa o lado direito (em cima, no celular) e some em degradê para o verde da marca, onde fica o texto. As capturas do painel e do celular saíram da abertura e ficaram numa faixa logo abaixo ("Entrada, cobrança e retenção no mesmo painel."). A tela de entrada (`/entrar`) segue o mesmo padrão em duas colunas. O fundo é sempre a mesma classe (`.lp-fundo`), então um novo bloco com foto só precisa dela.
- As fotos são ilustrativas, geradas por IA (modelo `gemini-3.1-flash-image`, pelo Figma), no estilo das fotos do site do Uwata. Não há legenda visível sobre a origem; o texto alternativo descreve o que a foto mostra. Ficam em `public/img/landing/pessoas/` em AVIF e WebP (760 e 1264 px). A ferramenta devolve no máximo 1264 x 848 px; para telas muito grandes a imagem é ampliada pelo `object-fit: cover`.
- Para trocar ou acrescentar uma foto: gerar a imagem, salvar `<slug>-1264.avif`, `<slug>-1264.webp` e `<slug>-760.webp`, e registrar o par em `PersonaDaLanding::todas()` com a descrição do que a foto mostra. O teste da home confere que os arquivos existem.
- O avatar de pessoa nas telas do sistema continua com iniciais; a foto real do aluno depende de product-uwata#251.
- O ato "entra" não promete velocidade nem automação: hoje a recepção registra a entrada. A entrada automática por QR está em #33 (depende de product-uwata#252); quando sair, o texto volta a prometer.
