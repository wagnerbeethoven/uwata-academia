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

- O painel é a entrada depois do login: matrículas ativas, vencimentos em 30 dias, entradas de hoje, recebido no mês e atraso. Todo membro da academia vê o painel, os relatórios e a equipe.
- Equipe e configurações (nome, CNPJ, cor) são do dono. Gestor recebe 403. O endereço (slug) não muda por aqui.
- Gestor é adicionado por e-mail e precisa de conta ativa no Uwata (D3). Só gestor é removido; o dono não sai por essa tela.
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
