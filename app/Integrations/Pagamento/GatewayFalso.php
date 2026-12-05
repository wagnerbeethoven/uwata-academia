<?php

declare(strict_types=1);

namespace App\Integrations\Pagamento;

use App\Enums\FormaPagamento;
use App\Enums\TipoEventoPagamento;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Gateway de mentira para testes e para ver o fluxo em desenvolvimento. Nunca é aceito em produção. */
final class GatewayFalso implements GatewayPagamento
{
    public function nome(): string
    {
        return 'falso';
    }

    public function permiteProducao(): bool
    {
        return false;
    }

    public function criarCobranca(CobrancaParaGateway $dados): CobrancaCriada
    {
        $id = 'falso_'.bin2hex(random_bytes(6));

        return new CobrancaCriada($id, $dados->clientePagadorId ?? 'cli_'.$id, 'https://pagamento.falso.test/'.$id);
    }

    public function lerWebhook(Request $request): ?EventoPagamento
    {
        $segredo = (string) config('services.pagamento.segredo');
        $enviado = (string) $request->header('X-Webhook-Token');
        if ($segredo === '' || ! hash_equals($segredo, $enviado)) {
            throw new AssinaturaInvalida('Credencial do webhook ausente ou errada.');
        }

        $evento = $request->input('evento_id');
        $cobranca = $request->input('cobranca_id');
        if (! is_string($evento) || $evento === '' || ! is_string($cobranca) || $cobranca === '') {
            return null;
        }

        return new EventoPagamento(
            gateway: $this->nome(),
            eventoId: $evento,
            cobrancaGatewayId: $cobranca,
            tipo: TipoEventoPagamento::tryFrom((string) $request->input('tipo')) ?? TipoEventoPagamento::Ignorado,
            pagoEm: CarbonImmutable::now(),
            forma: FormaPagamento::tryFrom((string) $request->input('forma')),
        );
    }
}
