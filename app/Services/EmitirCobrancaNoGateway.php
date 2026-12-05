<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CobrancaStatus;
use App\Enums\FormaPagamento;
use App\Integrations\Pagamento\CobrancaParaGateway;
use App\Integrations\Pagamento\FalhaNoGateway;
use App\Integrations\Pagamento\Gateways;
use App\Models\Cobranca;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/**
 * Emite no gateway a cobrança de uma mensalidade (Pix ou boleto), por split (D17): o aluno paga a mensalidade mais a taxa,
 * a mensalidade vai para a carteira da academia e a taxa fica com a Uwata. Pagamento chega depois, pelo webhook.
 */
final class EmitirCobrancaNoGateway
{
    public static function disponivel(): bool
    {
        return Gateways::configurado() !== null;
    }

    public function executar(User $ator, Cobranca $cobranca, FormaPagamento $forma, ?string $documento = null): Cobranca
    {
        $gateway = Gateways::configurado() ?? throw ValidationException::withMessages(['cobranca' => 'O gateway de pagamento não está ligado.']);
        if (! in_array($forma, [FormaPagamento::Pix, FormaPagamento::Boleto], true)) {
            throw ValidationException::withMessages(['forma' => 'Só Pix e boleto saem pelo gateway.']);
        }
        if ($cobranca->status !== CobrancaStatus::Pendente) {
            throw ValidationException::withMessages(['cobranca' => 'Só cobrança pendente pode ser emitida.']);
        }
        if ($cobranca->gateway_id !== null) {
            throw ValidationException::withMessages(['cobranca' => 'Essa cobrança já foi emitida no gateway.']);
        }

        $matricula = $cobranca->matricula;
        $academia = $matricula->academia()->firstOrFail();
        if (blank($academia->gateway_carteira_id)) {
            throw ValidationException::withMessages(['cobranca' => 'A academia ainda não tem carteira no gateway. Peça à equipe do Uwata para ligá-la.']);
        }

        $documento = preg_replace('/\D/', '', (string) ($documento ?: $matricula->cpf_cnpj));
        if (! in_array(strlen($documento), [11, 14], true)) {
            throw ValidationException::withMessages(['cpf_cnpj' => 'Informe o CPF (11 dígitos) ou CNPJ (14 dígitos) do pagador.']);
        }

        $taxa = TaxaDeCobranca::sobre($cobranca->valor_centavos);

        try {
            $criada = $gateway->criarCobranca(new CobrancaParaGateway(
                referencia: (string) $cobranca->id,
                nomePagador: $matricula->aluno_nome ?? 'Aluno '.$matricula->uwata_user_id,
                emailPagador: null,
                documentoPagador: $documento,
                clientePagadorId: $matricula->gateway_cliente_id,
                totalCentavos: $cobranca->valor_centavos + $taxa,
                repasseCentavos: $cobranca->valor_centavos,
                carteiraAcademia: (string) $academia->gateway_carteira_id,
                vencimento: CarbonImmutable::parse(max($cobranca->vencimento->toDateString(), now()->toDateString())),
                forma: $forma,
            ));
        } catch (FalhaNoGateway $e) {
            throw ValidationException::withMessages(['cobranca' => $e->getMessage()]);
        }

        $matricula->update(['cpf_cnpj' => $documento, 'gateway_cliente_id' => $criada->clienteId]);
        $cobranca->update(['gateway' => $gateway->nome(), 'gateway_id' => $criada->gatewayId, 'taxa_centavos' => $taxa, 'link_pagamento' => $criada->link]);
        Auditoria::registrar($ator, 'cobranca.emitida', $cobranca, ['gateway' => $gateway->nome(), 'forma' => $forma->value, 'taxa_centavos' => $taxa]);

        return $cobranca;
    }
}
