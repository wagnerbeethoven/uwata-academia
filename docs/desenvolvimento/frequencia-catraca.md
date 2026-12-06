# Carteirinha com QR, leitor e catraca

Cobre as issues #33 (check-in por QR) e #28 (catraca). Decisão de negócio: D26 em `uwata-negocio/academia/decisoes.md`.

## Carteirinha

Cada matrícula tem uma carteirinha com QR, em `Matrículas > (aluno) > Carteirinha`, pronta para imprimir ou salvar em PDF. O QR guarda só o código `UA1.<academia>.<matrícula>.<assinatura>`.

- A assinatura é um HMAC-SHA256 com a chave do app (`APP_KEY`), cortado em 16 caracteres. Ninguém inventa o código de outra matrícula e nada pessoal viaja dentro dele.
- O código não expira e não muda enquanto a `APP_KEY` for a mesma. Trocar a `APP_KEY` invalida todas as carteirinhas impressas; por isso a chave não deve ser trocada sem aviso às academias.
- Código de outra academia não resolve: a busca confere a academia do código e o escopo do tenant.
- Código: `App\Services\Carteirinha`, `CarteirinhaController`.

## Leitor na recepção

`Frequência > Ler carteirinha` (`/{academia}/frequencia/leitor`). Escolhe a filial, lê o QR e registra a entrada pela mesma regra da entrada manual (`GerirPresenca`): matrícula ativa, já iniciada, filial ativa, sem toque duplo em 5 minutos.

- Leitor USB de código de barras funciona como teclado: o cursor fica no campo e o Enter envia.
- Câmera: botão "Usar a câmera", só aparece em navegador com `BarcodeDetector` (Chrome e Edge; Safari e Firefox não têm). Sem ele, o leitor USB ou a digitação continuam valendo. Script em `resources/js/leitor.js`, sem `onclick` por causa da política de conteúdo.
- A tela mostra o nome do aluno e avisa em amarelo se a mensalidade está em atraso. O atraso não barra a entrada.

## Catraca

Qualquer catraca, ou o software dela, valida a entrada por HTTP. Não há integração com fabricante: o contrato é este.

1. O dono gera a chave em `Configurações > Catraca`. Ela aparece uma única vez; só o hash SHA-256 fica no banco (`academias.catraca_token_hash`). Gerar de novo invalida a anterior; "Revogar" desliga a catraca.
2. A catraca chama:

```
POST /catraca/entrada
Authorization: Bearer cat_...
Content-Type: application/json

{"codigo": "UA1.1.42.0123456789abcdef", "filial_id": 3}
```

3. Respostas:

| Status | Corpo | Quando |
| --- | --- | --- |
| 200 | `{"liberado": true, "aluno": "...", "atraso": false, "repetida": false}` | Entrada registrada. `repetida: true` quando o aluno já entrou há menos de 5 minutos: libera sem duplicar. `atraso: true` quando há mensalidade em atraso: libera e a catraca avisa |
| 403 | `{"liberado": false, "motivo": "..."}` | Carteirinha não reconhecida, matrícula suspensa, cancelada ou que ainda não começou |
| 401 | `{"liberado": false, "motivo": "chave inválida"}` | Chave ausente, errada ou revogada |
| 422 | `{"liberado": false, "motivo": "..."}` | Faltou `codigo` ou `filial_id`, ou a filial é de outra academia ou está desativada |

Sem sessão e sem CSRF (`catraca/*` está fora da verificação); a credencial é a chave. Limite de 240 chamadas por minuto por origem. A entrada fica na frequência sem usuário em `registrada_por`, e a geração e a revogação da chave ficam na Atividade.

Código: `App\Http\Controllers\Api\CatracaController`, `App\Services\Catraca`, `GerirPresenca::repetida`.

## Autenticador com QR (#35)

A tela de ativação do autenticador (`/conta/seguranca`) mostra o QR do `otpauth://`, gerado no servidor em SVG (`App\Support\QrCode`, pacote `bacon/bacon-qr-code`). A chave nunca vai para serviço externo. A chave em texto e o link continuam abaixo, para quem não tem câmera.

## Código do autenticador no ambiente local

Com `APP_ENV=local` e `APP_DEBUG=true`, a tela `/entrar/codigo` mostra o código do momento. Isso só existe em desenvolvimento e nunca aparece em produção. Veja [rodar-local.md](rodar-local.md).

## O que não foi feito, e por quê

- Adesão ao treino do Uwata ao lado da frequência (#20): depende de dados do Uwata e da base legal da LGPD (P4, #9). Sem isso o sistema não mostra dado de treino. Quando liberado, entra como indicador agregado e com consentimento do aluno.
- QR emitido pelo Uwata: não existe formato definido; a carteirinha daqui é da Academia e vale só aqui.
- Fabricantes específicos de catraca (Control iD, Henry etc.): cada um fala um protocolo próprio. Aqui só há o endpoint neutro; um adaptador por fabricante é trabalho à parte, a partir de um modelo real para testar.
