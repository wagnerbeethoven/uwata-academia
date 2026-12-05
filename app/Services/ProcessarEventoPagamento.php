<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CobrancaStatus;
use App\Enums\FormaPagamento;
use App\Enums\TipoEventoPagamento;
use App\Integrations\Pagamento\EventoPagamento;
use App\Models\Cobranca;
use App\Models\EventoPagamentoRecebido;
use App\Support\Tenancy\Tenant;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** Aplica um aviso do gateway à cobrança. Repetir o mesmo aviso não muda nada (chave única por gateway e evento). */
final class ProcessarEventoPagamento
{
    public const APLICADO = 'aplicado';

    public const DUPLICADO = 'duplicado';

    public const DESCONHECIDA = 'cobranca_desconhecida';

    public const SEM_EFEITO = 'sem_efeito';

    public function executar(EventoPagamento $evento): string
    {
        // O aviso não traz academia: a cobrança é achada pelo id do gateway, fora do escopo de academia.
        return app(Tenant::class)->executarSemEscopo(fn () => DB::transaction(function () use ($evento): string {
            try {
                $registro = EventoPagamentoRecebido::query()->create([
                    'gateway' => $evento->gateway,
                    'evento_id' => $evento->eventoId,
                    'tipo' => $evento->tipo->value,
                    'resultado' => 'pendente',
                ]);
            } catch (UniqueConstraintViolationException) {
                return self::DUPLICADO;
            }

            $cobranca = Cobranca::query()->where('gateway', $evento->gateway)->where('gateway_id', $evento->cobrancaGatewayId)->first();
            $resultado = $cobranca === null ? self::DESCONHECIDA : $this->aplicar($cobranca, $evento);
            $registro->update(['resultado' => $resultado, 'cobranca_id' => $cobranca?->id]);

            return $resultado;
        }));
    }

    private function aplicar(Cobranca $cobranca, EventoPagamento $evento): string
    {
        if ($cobranca->status !== CobrancaStatus::Pendente) {
            return self::SEM_EFEITO;
        }

        if ($evento->tipo === TipoEventoPagamento::Pago) {
            $forma = $evento->forma ?? FormaPagamento::Outro;
            $cobranca->update(['status' => CobrancaStatus::Paga, 'pago_em' => $evento->pagoEm ?? now(), 'forma_pagamento' => $forma]);
            Auditoria::registrar(null, 'cobranca.paga', $cobranca, ['forma' => $forma->value, 'valor_centavos' => $cobranca->valor_centavos, 'origem' => $evento->gateway]);

            return self::APLICADO;
        }

        if ($evento->tipo === TipoEventoPagamento::Cancelado) {
            $cobranca->update(['status' => CobrancaStatus::Cancelada]);
            Auditoria::registrar(null, 'cobranca.cancelada', $cobranca, ['origem' => $evento->gateway]);

            return self::APLICADO;
        }

        return self::SEM_EFEITO;
    }
}
