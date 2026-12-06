# Regras dos módulos

Regras de negócio já implementadas, para quem for mexer no código. Decisões de negócio ficam em `uwata-negocio/academia/decisoes.md`.

## Cobranças e inadimplência (M03, fatia manual)

- Valor em centavos, copiado da matrícula (preço congelado na contratação). Mudar o preço do plano não altera cobrança nem matrícula existente.
- Toda matrícula nova gera a primeira cobrança, com competência e vencimento no início da matrícula.
- Estados: pendente, paga, cancelada. Só pendente muda: paga (com forma de pagamento e quem registrou) ou cancelada. Pagamento repetido ou em cobrança cancelada é recusado.
- Atraso não é estado gravado: é derivado (pendente com vencimento anterior a hoje). Vencer hoje não é atraso.
- Cancelar a matrícula cancela as cobranças pendentes e mantém as pagas.
- Renovação: só matrícula ativa com data final, e só a até 30 dias do fim. Gera a cobrança do ciclo seguinte e estende o fim em um ciclo do plano, ao preço da matrícula. Cada ciclo tem uma só cobrança (unicidade por matrícula e competência).
- Toda ação grava auditoria (`cobranca.criada`, `cobranca.paga`, `cobranca.cancelada`, `matricula.renovada`).
- Gateway (Asaas, D9): o driver real ainda não existe e depende da decisão P5. Já está pronto o que não depende dela: contrato `GatewayPagamento` (`app/Integrations/Pagamento`), tabela `eventos_pagamento` e `POST /webhooks/pagamento/{gateway}`. O aviso é autenticado pela credencial do driver (401 se errada), aplicado por `ProcessarEventoPagamento` e idempotente pela chave única (gateway, evento). Pago marca a cobrança paga (sem `registrada_por`), cancelado cancela, qualquer outro tipo é ignorado, e cobrança já paga não muda. Sem `PAGAMENTO_DRIVER` o endpoint responde 404. O driver `falso` serve a testes e nunca responde em produção. Falta o driver real, que também cria a cobrança no gateway (Pix e boleto).

## Frequência (M02)

- Check-in na recepção por matrícula ativa e filial. Matrícula em atraso não bloqueia a entrada: a recepção vê o aviso "mensalidade em atraso". Bloquear fica como decisão em aberto (recomendação: só avisar).

## Professores e serviços (M04, M01)

- Professor é vínculo da academia com um `uwata_user_id`; os alunos dele vêm do Uwata por `UwataClient`.
- Serviços da academia entram nos planos por vínculo (`plano_servico`).

## Painel, relatórios, equipe e configurações

- O painel é a entrada depois do login: matrículas ativas, vencimentos em 30 dias, entradas de hoje, recebido no mês e atraso. Dono, gestor e equipe do Uwata veem o painel, os relatórios e a retenção; a recepção cai direto em Frequência (D23).
- Academia nova mostra o cartão "Primeiros passos" no painel: filial, plano e primeira matrícula. O cartão some quando os três estão feitos.
- Equipe e configurações (nome, CNPJ, cor) são do dono. Gestor recebe 403. O endereço (slug) não muda por aqui.
- Gestor e recepção entram por convite de e-mail e criam a própria senha, sem conta no Uwata (D23). Só gestor e recepção são removidos; o dono não sai por essa tela. Detalhes em [login-uwata.md](login-uwata.md).
- O detalhe da matrícula mostra dados, todas as cobranças e as últimas 20 entradas.

## Retenção (valor além da gestão)

- Tela `Retenção` e dois números no painel. Tudo derivado de matrícula, frequência e cobrança; nada novo é gravado.
- Aluno em risco: matrícula ativa sem entrada há 14 dias ou mais (`Retencao::DIAS_SEM_VIR`). Quem nunca veio conta a partir do início da matrícula, e quem começou há menos de 14 dias ainda não entra.
- Receita mensal recorrente: preço de cada matrícula ativa dividido pelos meses do ciclo do plano.
- Coorte: das matrículas iniciadas em cada um dos últimos 6 meses, quantas seguem ativas.
- Horário de pico: entradas dos últimos 30 dias por dia da semana e período (manhã até 11h59, tarde até 17h59, noite).
- Cruzar com o treino do Uwata (adesão, metas) fica de fora até a base legal da LGPD (#9).
- Previsão de caixa (relatórios): cobranças pendentes que vencem em 30, 60 e 90 dias, mais renovações estimadas (preço das matrículas que acabam no período vezes a taxa de permanência das coortes com mais de um mês). Sem histórico, a estimativa não aparece. É estimativa, e a tela diz isso.
- Tela do professor: cada aluno matriculado mostra há quantos dias veio; em risco (14 dias ou mais) fica em destaque.

## Régua de contato por WhatsApp (#19, primeira fatia)

- A matrícula guarda o WhatsApp do aluno, opcional, criptografado como o CPF e normalizado para só dígitos com 55 na frente (`App\Support\Whatsapp`). Quem digita errado ou deixa em branco fica sem telefone; nada bloqueia a matrícula.
- Não há API do WhatsApp: a tela monta um link `wa.me` com a mensagem pronta (`App\Support\MensagemDeContato`) e a recepção só toca no link. Quem envia é a pessoa, do número da academia.
- Dois pontos de entrada: "Cobrar no WhatsApp" em cobrança em atraso (Cobranças) e "Chamar no WhatsApp" em aluno em risco (Retenção). O link só aparece quando há telefone válido.
- Os textos são curtos e sem culpa: a cobrança cita a competência, o valor e o vencimento e oferece nova data; o aluno sumido pergunta o que houve. A recepção atualiza o telefone na tela da matrícula (`matriculas.contato`, policy `contato`: qualquer membro).
- O telefone nunca vai para a auditoria nem para a URL da página; só o link `wa.me`, gerado no servidor, o contém.
- Fica para depois: envio automático por provedor (exige consentimento e modelo aprovado pelo WhatsApp), mensagem editável pela academia e registro de quem foi contatado.

## Contrato de matrícula (D24)

- Cada academia tem um modelo de contrato, editado pelo dono em Configurações, Contrato de matrícula. Sem modelo salvo, a tela mostra um texto de partida (`App\Support\ContratoPadrao`), comum em academias, com aviso para revisar com o advogado. O sistema não dá aconselhamento jurídico.
- O modelo é versionado: cada salvamento cria uma versão nova e aposenta a anterior (`modelos_contrato`). Contratos já gerados nunca mudam.
- O texto aceita variáveis entre chaves duplas: `aluno`, `academia`, `cnpj`, `filial`, `plano`, `ciclo`, `valor`, `inicio` e `fim`. Variável fora da lista é recusada ao salvar, para erro de digitação não virar contrato com buraco. CPF fica de fora de propósito: o contrato é texto gravado em claro, e o CPF é criptografado na matrícula.
- Ao criar a matrícula, se existe modelo ativo, o contrato nasce junto (`GerirContrato::gerar`). Matrícula antiga ou sem modelo na época ganha o contrato pelo botão "Gerar contrato" na tela da matrícula. Cada matrícula tem no máximo um contrato.
- O contrato guarda o texto já preenchido e um hash SHA-256 de título e texto. O código de conferência, impresso no documento, são os 12 primeiros caracteres do hash. Antes de registrar a assinatura o sistema recalcula o hash; se não bater (alguém mexeu direto no banco), recusa.
- Assinatura: o aluno assina no papel impresso ou confirma na recepção, e a equipe registra qual dos dois, quem registrou e quando. Qualquer membro da equipe registra (policy `ContratoPolicy`); só o dono edita o modelo. Isto é registro de aceite pela academia, não assinatura eletrônica com validade jurídica própria: ver D24 para o que fica para depois.
- A tela do contrato (`contratos.show`) é uma folha própria, com botão de imprimir ou salvar em PDF pelo navegador (`data-imprimir`, sem JavaScript inline por causa da política de segurança de conteúdo). No papel saem só o texto, as linhas de assinatura e o código.
- Auditoria: `contrato.modelo_salvo`, `contrato.gerado` e `contrato.assinado`.

## Atividade da academia

- Tela "Atividade" no menu Gestão, só para dono, gestor e equipe do Uwata (policy `AcademiaPolicy::gerir`); a recepção não vê. Mostra, em frases comuns, quem fez o quê e quando, filtrável por área (matrículas, cobranças, equipe, contrato e assim por diante).
- Cada evento de auditoria agora grava `academia_id`. Uma migração preenche os eventos antigos a partir do objeto auditado. O texto de cada frase vive em `App\Support\AtividadeLegivel`; evento novo sem frase aparece com o nome técnico, nunca some.
- A tela nunca mostra telefone, CPF nem o conteúdo de contrato: a auditoria já não guarda esses dados.

## Lembrete antes do vencimento (#19)

- Em Cobranças, mensalidade pendente que vence em até 3 dias ganha "Lembrar no WhatsApp", com texto amigável (`MensagemDeContato::lembrete`). Cobrança em atraso continua com "Cobrar no WhatsApp"; cobrança distante não mostra link. Só aparece com telefone válido.

## Reajuste de preço por plano (#25, D14)

- Em Planos, "Reajustar preço" (dono e gestor, policy `PlanoPolicy::update`). O percentual vai de -50 a 100, com até duas casas (`5`, `4,5`, `-3,25`); zero e valores fora do limite são recusados.
- A tela mostra a prévia antes de gravar: quantas matrículas, quanto elas somam hoje, quanto passam a somar e a diferença por mês. A prévia não altera nada.
- Ao aplicar, cada matrícula pendente, ativa ou suspensa do plano recebe o percentual sobre o próprio preço, arredondado ao centavo (`ReajustarPlano::reajustar`, conta em inteiros). Matrícula com desconto mantém a proporção. Canceladas e encerradas ficam como estão.
- Vale a partir das próximas cobranças: cobrança já emitida e contrato já gerado nunca mudam. A caixa "Aplicar também ao preço do plano" (marcada por padrão) ajusta o preço para matrículas novas.
- Tudo roda em uma transação e grava `plano.reajustado` na auditoria, com percentual, quantidade de matrículas e se o plano foi atualizado. A tela de Atividade mostra "Preço de plano reajustado".
- Fica para depois: reajuste por grupo (data da matrícula, filial, horário), vigência agendada e aviso ao aluno antes de a cobrança subir.

## Caixa com calendário

- A tela Caixa mostra a grade do mês do dia aberto: dias com pagamento ganham o total, o dia aberto fica destacado, dias futuros não são clicáveis. Setas trocam de mês (não passa do mês atual) e o campo "Ir para a data" abre qualquer dia passado. Tudo por link e formulário GET, sem JavaScript.
