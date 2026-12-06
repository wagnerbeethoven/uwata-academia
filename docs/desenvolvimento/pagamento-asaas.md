# Pagamento com o Asaas (sandbox)

Decisões: D9 e D17 em `uwata-negocio/academia/decisoes.md`. O Asaas opera só com split. A cobrança sai da conta da Uwata, o aluno paga a mensalidade mais a taxa (4%, teto de R$ 4,00, `App\Services\TaxaDeCobranca`), a mensalidade vai por split para a carteira da academia e a taxa fica com a Uwata.

## Ligar no sandbox

1. Crie uma conta em `https://sandbox.asaas.com` e gere uma chave de API em Integrações.
2. No `.env`:

```
PAGAMENTO_DRIVER=asaas
PAGAMENTO_WEBHOOK_SEGREDO=<token de 32 a 255 caracteres, sem espaços e que não seja a chave de API>
ASAAS_URL=https://api-sandbox.asaas.com
ASAAS_API_KEY=<chave do sandbox>
```

3. Habilite o split na conta principal: no painel do Asaas, Integrações, Segurança, painel "Habilitar Split de pagamento", botão "Habilitar Split", e confirme com o código enviado por SMS ou pelo Token App. Sem isso a criação da cobrança volta `invalid_action`.
4. Crie uma subconta para a academia de teste (`POST /v3/accounts` com a sua chave) e guarde o `walletId` da resposta. Depois: `php artisan academia:carteira <slug> <walletId>`.
5. Cadastre o webhook no painel do Asaas (Integrações, Webhooks): URL `https://<endereço público>/webhooks/pagamento/asaas`, o mesmo token do `.env` no campo de token de autenticação e os eventos `PAYMENT_RECEIVED`, `PAYMENT_CONFIRMED` e `PAYMENT_DELETED`. O Asaas precisa alcançar a URL: em desenvolvimento use um túnel (Cloudflare Tunnel ou ngrok).
6. Em Cobranças, abra "Ações" de uma cobrança pendente, escolha Pix ou boleto, informe o CPF do pagador e emita. O link do Asaas fica na cobrança. No sandbox, a página da cobrança tem o botão de simular pagamento, que dispara o webhook.

## Como funciona no código

- Emissão: `EmitirCobrancaNoGateway` valida (gateway ligado, carteira da academia, CPF ou CNPJ, cobrança pendente e ainda não emitida), chama `GatewayAsaas::criarCobranca` e grava `gateway`, `gateway_id`, `taxa_centavos` e `link_pagamento`. O valor da cobrança no sistema continua sendo a mensalidade; a taxa fica à parte.
- Pagamento: o webhook (`PagamentoWebhookController`) confere o cabeçalho `asaas-access-token`, grava o evento uma vez por `evento_id` e baixa a cobrança. Repetir o aviso não muda nada.
- O CPF ou CNPJ fica na matrícula, criptografado. É dado pessoal: precisa de linha própria nos Termos de Uso (`uwata-academia#31`). Erros do Asaas não vão para o log com corpo, só o status.
- Driver `falso` (`PAGAMENTO_DRIVER=falso`) emite com ids de mentira e não vale em produção.

## Decisões que faltam para ligar em produção

O código está pronto para o sandbox. Para cobrar de verdade faltam estas decisões e confirmações, nesta ordem:

1. **Conta e modelo no Asaas.** A Uwata precisa de uma conta de produção e de resposta do Asaas sobre o modelo de operação (ver abaixo). Recomendação: a academia abre a própria conta por link de indicação e informa o `walletId`; é o caminho sem análise cadastral de subconta de terceiros.
2. **Tarifa real de produção** do Asaas, por Pix e por boleto. Define se a taxa de 4% com teto de R$ 4,00 (D17) dá margem. Se a tarifa passar de R$ 4,00, a Uwata paga para cobrar.
3. **Quem emite a nota fiscal** e se isso entra como serviço opcional (dobro de setup mais R$ 0,82 por operação, D17).
4. **Cobrança automática ou assistida:** hoje a equipe emite a cobrança no gateway por ação manual. Decidir se o sistema emite sozinho (no dia da geração da mensalidade) e se o aluno recebe o link por e-mail.
5. **Texto jurídico** (termos de uso, #31) e base legal da LGPD (P4, #9), porque o CPF do pagador passa para o gateway.

## Antes de produção

- Confirmar a tabela real de tarifas do Asaas e se os 4% cobrem a tarifa do gateway (premissa da D17: cobrem).
- Trocar `ASAAS_URL` para `https://api.asaas.com` e a chave pela de produção.
- Fluxo de abertura de subconta da academia (hoje o `walletId` é ligado à mão pelo comando acima).

## Modelo de operação das subcontas (achado do painel do sandbox, 2026-12-06)

O painel do sandbox traz o aviso: em produção, criar subconta para terceiros (CPF ou CNPJ diferente do titular) exige análise cadastral prévia do Asaas, por causa da Resolução Conjunta nº 16/17 do Banco Central. A auto-aprovação só existe no sandbox. O campo "Modelo da operação" tem estas formas:

| Modelo | O que é | Serve ao Uwata? |
| --- | --- | --- |
| BaaS | Subcontas só pela API, sem acesso à interface do Asaas | Não é o caso: a academia não precisa de conta bancária |
| Parceiro de indicação | Subcontas com acesso à interface do Asaas; a Uwata indica o Asaas como ferramenta e não usa as chaves delas | Candidato: a academia tem a própria conta e recebe o líquido por split |
| Filiais | Subcontas do mesmo CNPJ ou prefixo | Não serve: as academias são outros CNPJs |

Para testar no sandbox, deixe o modelo em "Parceiro de indicação" e a auto-aprovação de subcontas em "Sim". "White label" fica em "Não".

Em aberto para a produção: perguntar ao Asaas qual modelo aprovam para a Uwata, e se a academia abre a própria conta (e a Uwata só guarda o `walletId`, que não exige criar subconta de terceiros pela API) ou se a Uwata cria as subcontas. A segunda forma depende da análise cadastral. Recomendação: a academia abre a própria conta, por link de indicação, e informa o `walletId` ao Uwata; é o caminho com menos risco regulatório e já é o que o código espera.

## Registro dos testes no sandbox (2026-12-06)

- Chave de API do sandbox no `.env` (`ASAAS_API_KEY`), autenticação confirmada.
- Subconta de teste criada com `POST /v3/accounts` (campos exigidos: nome, e-mail, CPF ou CNPJ válido e ainda não usado, data de nascimento, celular em formato válido, renda, endereço e CEP). O `walletId` foi ligado à academia de demonstração com `php artisan academia:carteira`.
- Cliente criado com `POST /v3/customers` (só nome e CPF).
- Emissão da cobrança com split recusada com `invalid_action`: o split vem desligado na conta e é habilitado no painel, com código por SMS (passo 3 acima). O sistema agora mostra uma mensagem própria para esse caso, sem repetir o texto do Asaas, que pode trazer CPF.
- Split habilitado no painel. Cobrança Pix emitida pela tela de Cobranças (mensalidade R$ 99,90, taxa R$ 4,00, total R$ 103,90 no Asaas, repasse de R$ 99,90 à carteira da academia). O sistema gravou `gateway`, `gateway_id`, `taxa_centavos` e o link do Asaas, e o valor da cobrança continuou R$ 99,90.
- Aviso de pagamento simulado no endpoint local: 401 sem o token, 200 com o token (cobrança baixada como paga, forma Pix) e 200 no reenvio, sem duplicar. Isso testa o nosso lado. O envio real do Asaas ainda não foi testado, porque exige URL pública (túnel) e o webhook cadastrado no painel.
- Webhook real testado por túnel (Cloudflare, `cloudflared tunnel --url http://127.0.0.1:8000`; a URL muda a cada subida e o webhook precisa ser recadastrado). Cadastro no painel: API v3, envio não sequencial (o tratamento é idempotente pelo id do evento e não depende da ordem), e-mail de alerta da equipe, eventos `PAYMENT_RECEIVED`, `PAYMENT_CONFIRMED` e `PAYMENT_DELETED`. Resultado: o Asaas enviou o aviso, o sistema registrou o evento (`aplicado`) e baixou a cobrança como paga, forma Pix, valor preservado.
- Como simular o pagamento no sandbox: a página pública da cobrança só mostra "ir para o meu banco" e o código Pix. O pagamento do QR por API (`POST /v3/pix/qrCodes/pay`) falha com "saldo insuficiente" na conta de teste. Funcionou `POST /v3/payments/{id}/receiveInCash` (recebimento em dinheiro), que dispara o mesmo aviso. Limite: esse caminho prova o webhook, mas não exercita o repasse por split.
- Ainda não verificado: o split caindo na carteira da subconta (precisa de pagamento real do Pix no sandbox, com saldo) e a tarifa real do Asaas.

## O que o painel do sandbox mostra (conferido em 2026-12-05, por capturas de tela)

Três telas do painel confirmam que o modelo da D17 está sendo executado como esperado.

**Parceiros, Subcontas.** A subconta "Academia Forma Viva (teste)" aparece como Pessoa Física, com cadastro Aprovado (auto-aprovação do sandbox). Confirma que o `walletId` ligado à academia de demonstração pertence a uma subconta real do Asaas.

**Split de pagamentos, Splits pagos.** Há dois registros, ambos com a conta destino "Academia Forma Viva (teste)":

| Fatura | Valor do split | Situação | Por quê |
| --- | --- | --- | --- |
| 24186036 | R$ 99,90 | Pendente | Cobrança emitida e ainda não paga de verdade. O split só vira repasse quando o Asaas confirma o pagamento. |
| 24186307 | R$ 119,90 | Cancelado | Cobrança de teste que foi cancelada. O split cancela junto. |

O valor do split é a mensalidade, sem a taxa. Isso confere com a regra: a academia recebe o valor cheio da mensalidade e a Uwata fica com a taxa.

**Home, Situação das cobranças.** "Aguardando pagamento" mostra R$ 103,90 (R$ 99,90 de mensalidade mais R$ 4,00 de taxa) e, abaixo, **R$ 102,91 líquido**. A diferença de R$ 0,99 é a tarifa que o Asaas retém por cobrança no sandbox.

### O que isso quer dizer para a margem

- A taxa do aluno é R$ 4,00 nesta cobrança (4% de R$ 99,90 daria R$ 4,00 por causa do teto de R$ 4).
- O Asaas retém R$ 0,99 da cobrança inteira. Como o split repassa a mensalidade cheia à academia, a tarifa sai da parte da Uwata.
- Sobra para a Uwata cerca de R$ 3,01 por cobrança (R$ 4,00 menos R$ 0,99), antes de impostos.
- Isso vale para o valor do sandbox. A tarifa de produção pode ser outra (Pix e boleto têm preços diferentes e há faixas por volume). Conferir antes de fixar o 4% como definitivo. Se a tarifa passar de R$ 4,00 em algum caso, a Uwata paga para cobrar.

### Ainda falta provar

- O repasse acontecendo: pagar uma cobrança de verdade no sandbox e ver o split passar de Pendente para pago, com o valor entrando na carteira da subconta.
- A tarifa real de produção, por forma de pagamento.
