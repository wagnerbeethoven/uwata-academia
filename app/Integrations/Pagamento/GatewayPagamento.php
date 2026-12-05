<?php

declare(strict_types=1);

namespace App\Integrations\Pagamento;

use Illuminate\Http\Request;

/**
 * Contrato do gateway de pagamento (D9). O domínio só conhece esta interface; cada gateway traz o seu driver.
 * A emissão é por split (D17): a cobrança sai com mensalidade mais taxa e a mensalidade é repassada à carteira da academia.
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
    /** Emite a cobrança (Pix ou boleto) no gateway. Lança FalhaNoGateway se ele recusar ou não responder. */
    public function criarCobranca(CobrancaParaGateway $dados): CobrancaCriada;

    public function lerWebhook(Request $request): ?EventoPagamento;
}
