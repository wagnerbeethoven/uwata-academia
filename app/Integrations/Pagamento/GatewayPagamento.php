<?php

declare(strict_types=1);

namespace App\Integrations\Pagamento;

use Illuminate\Http\Request;

/**
 * Contrato do gateway de pagamento (D9). O domínio só conhece esta interface; cada gateway traz o seu driver.
 * Criar cobrança no gateway (Pix e boleto) entra com o driver real, depois da decisão P5 (titularidade da conta).
 */
interface GatewayPagamento
{
    public function nome(): string;

    /** Driver de teste devolve false: em produção o webhook dele responde 404. */
    public function permiteProducao(): bool;

    /**
     * Valida a autenticidade do aviso e o traduz. Lança AssinaturaInvalida se não for do gateway.
     * Devolve null quando o aviso não traz identificador utilizável.
     */
    public function lerWebhook(Request $request): ?EventoPagamento;
}
