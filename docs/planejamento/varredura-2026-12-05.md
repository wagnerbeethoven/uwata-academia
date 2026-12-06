# Varredura do sistema, 5 de dezembro de 2026

Varredura feita com autonomia para melhorar o produto. Este documento registra o que foi achado, o que foi feito e o que fica para decidir.

## O que foi entregue

| Área | O que mudou | Onde ler |
| --- | --- | --- |
| Acesso da equipe | Papel recepção, convite por e-mail, login local sem Uwata, segundo fator (TOTP) obrigatório para dono, gestor e super-admin, recuperação de senha, comandos sem terminal interativo (D23) | [login-uwata.md](../desenvolvimento/login-uwata.md) |
| Primeiros passos | Cartão no painel de academia nova: filial, plano e primeira matrícula | [regras-dos-modulos.md](../desenvolvimento/regras-dos-modulos.md) |
| Régua de contato | WhatsApp do aluno (criptografado), cobrança em atraso, chamada de aluno em risco e lembrete até 3 dias antes do vencimento, tudo por link `wa.me` com texto pronto (#19) | idem |
| Contrato de matrícula | Modelo versionado e editável, texto congelado com código de conferência, aceite registrado pela equipe, impressão em PDF (D24) | idem |
| Atividade | Tela com quem fez o quê, em linguagem comum, filtrável por área, para dono e gestor | idem |
| Reajuste de preço | Percentual por plano com prévia de impacto, vale só para as próximas cobranças (#25) | idem |
| Frequência | Carteirinha com QR, leitor na recepção e endpoint de catraca (#33, #28, D26); QR no autenticador (#35) | [frequencia-catraca.md](../desenvolvimento/frequencia-catraca.md) |
| Landing e marca | Espaçamento do hero, navegação móvel e nome do produto sempre em minúsculo | [landing-de-vendas.md](landing-de-vendas.md) |
| Hospedagem | Roteiro para a Hostinger, com criação do super-admin por comando | [hospedagem-hostinger.md](../desenvolvimento/hospedagem-hostinger.md) |

O gate (`composer ci:check`: Pint, PHPStan nível 7 e Pest) passou em cada entrega. Na última, 321 testes.

## Decisões tomadas sem perguntar

- D23: equipe entra com senha local e segundo fator, sem depender do login do Uwata. Registrada em `uwata-negocio/academia/decisoes.md`.
- D24: contrato com aceite registrado pela academia, sem afirmar assinatura eletrônica. Registrada no mesmo arquivo.
- Mensagens de WhatsApp saem do número da própria academia, por link, sem API. Motivo: nenhuma exigência de consentimento prévio nem de modelo aprovado, e nenhum custo.
- Reajuste só afeta cobranças futuras. Motivo: mexer em cobrança emitida cria divergência com o gateway.

## O que continua aberto

- Envio real de e-mail (convite e redefinição de senha): falta o dono do projeto autorizar um teste com endereço de destino. As credenciais ficam só no `.env`, que não foi lido.
- Ajustar `APP_NAME="uwata academia"` no `.env` do servidor. O código já força minúsculo, mas o valor do arquivo deve bater.
- `AGENDA_URL` real para o link de agenda.
- Cobrança automática com Asaas (#30), termos de uso (#31), LGPD (#9) e as issues #34 e #35.
- Reajuste por grupo (data da matrícula, filial, horário) e vigência agendada, na #25.
- Contrato: assinatura pelo próprio aluno, selo criptográfico e política de retenção dependem de decisão jurídica (ver D24).

## Ideias que não entraram, por ordem de valor

1. Exportar matrículas e cobranças em CSV para a contabilidade.
2. Aviso automático ao aluno antes de o reajuste valer.
3. Mensagem de WhatsApp editável pela academia.
4. Registro de quem já foi contatado, para a recepção não repetir.
