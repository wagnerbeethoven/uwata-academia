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

3. Crie uma subconta para a academia de teste (`POST /v3/accounts` com a sua chave) e guarde o `walletId` da resposta. Depois: `php artisan academia:carteira <slug> <walletId>`.
4. Cadastre o webhook no painel do Asaas (Integrações, Webhooks): URL `https://<endereço público>/webhooks/pagamento/asaas`, o mesmo token do `.env` no campo de token de autenticação e os eventos `PAYMENT_RECEIVED`, `PAYMENT_CONFIRMED` e `PAYMENT_DELETED`. O Asaas precisa alcançar a URL: em desenvolvimento use um túnel (Cloudflare Tunnel ou ngrok).
5. Em Cobranças, abra "Ações" de uma cobrança pendente, escolha Pix ou boleto, informe o CPF do pagador e emita. O link do Asaas fica na cobrança. No sandbox, a página da cobrança tem o botão de simular pagamento, que dispara o webhook.

## Como funciona no código

- Emissão: `EmitirCobrancaNoGateway` valida (gateway ligado, carteira da academia, CPF ou CNPJ, cobrança pendente e ainda não emitida), chama `GatewayAsaas::criarCobranca` e grava `gateway`, `gateway_id`, `taxa_centavos` e `link_pagamento`. O valor da cobrança no sistema continua sendo a mensalidade; a taxa fica à parte.
- Pagamento: o webhook (`PagamentoWebhookController`) confere o cabeçalho `asaas-access-token`, grava o evento uma vez por `evento_id` e baixa a cobrança. Repetir o aviso não muda nada.
- O CPF ou CNPJ fica na matrícula, criptografado. É dado pessoal: precisa de linha própria nos Termos de Uso (`uwata-academia#31`). Erros do Asaas não vão para o log com corpo, só o status.
- Driver `falso` (`PAGAMENTO_DRIVER=falso`) emite com ids de mentira e não vale em produção.

## Antes de produção

- Confirmar a tabela real de tarifas do Asaas e se os 4% cobrem a tarifa do gateway (premissa da D17: cobrem).
- Trocar `ASAAS_URL` para `https://api.asaas.com` e a chave pela de produção.
- Fluxo de abertura de subconta da academia (hoje o `walletId` é ligado à mão pelo comando acima).
