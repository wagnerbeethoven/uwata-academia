<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CobrancaStatus;
use App\Enums\FormaPagamento;
use App\Enums\MatriculaStatus;
use App\Models\Cobranca;
use App\Models\Matricula;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Cobranças de uma matrícula: a primeira nasce com ela, a renovação gera a seguinte, o pagamento é registrado à mão. */
final class GerirCobranca
{
    /** Renovar só vale perto do fim do ciclo; antes disso um clique repetido cobraria o aluno à toa. */
    public const RENOVACAO_DIAS_ANTES = 30;

    /** Cobrança do primeiro ciclo: vence no início da matrícula, com o preço gravado nela. */
    public function gerarPrimeira(?User $ator, Matricula $matricula): Cobranca
    {
        return $this->criar($ator, $matricula, $matricula->inicio->toDateString());
    }

    /** Estende o fim da matrícula em um ciclo e gera a cobrança dele, no preço que a matrícula já tem. */
    public function renovar(User $ator, Matricula $matricula): Cobranca
    {
        if ($matricula->status !== MatriculaStatus::Ativa) {
            throw ValidationException::withMessages(['matricula' => 'Só matrícula ativa pode ser renovada.']);
        }
        if ($matricula->fim === null) {
            throw ValidationException::withMessages(['matricula' => 'Essa matrícula não tem fim definido.']);
        }
        if ($matricula->fim->gt(now()->addDays(self::RENOVACAO_DIAS_ANTES)->startOfDay())) {
            throw ValidationException::withMessages(['matricula' => 'A renovação só abre '.self::RENOVACAO_DIAS_ANTES.' dias antes do fim, em '.$matricula->fim->copy()->subDays(self::RENOVACAO_DIAS_ANTES)->format('d/m/Y').'.']);
        }

        return DB::transaction(function () use ($ator, $matricula): Cobranca {
            $inicioDoCiclo = $matricula->fim->copy();
            $cobranca = $this->criar($ator, $matricula, $inicioDoCiclo->toDateString());
            $meses = $matricula->plano()->withTrashed()->firstOrFail()->ciclo->meses();
            $matricula->fim = $inicioDoCiclo->copy()->addMonthsNoOverflow($meses);
            $matricula->save();
            Auditoria::registrar($ator, 'matricula.renovada', $matricula, ['cobranca_id' => $cobranca->id, 'fim' => $matricula->fim->toDateString()]);

            return $cobranca;
        });
    }

    public function registrarPagamento(User $ator, Cobranca $cobranca, FormaPagamento $forma): Cobranca
    {
        if ($cobranca->status !== CobrancaStatus::Pendente) {
            throw ValidationException::withMessages(['cobranca' => "Uma cobrança {$cobranca->status->rotulo()} não recebe pagamento."]);
        }

        $cobranca->update(['status' => CobrancaStatus::Paga, 'pago_em' => now(), 'forma_pagamento' => $forma, 'registrada_por' => $ator->id]);
        Auditoria::registrar($ator, 'cobranca.paga', $cobranca, ['forma' => $forma->value, 'valor_centavos' => $cobranca->valor_centavos]);

        return $cobranca;
    }

    public function cancelar(User $ator, Cobranca $cobranca): Cobranca
    {
        if ($cobranca->status !== CobrancaStatus::Pendente) {
            throw ValidationException::withMessages(['cobranca' => "Só cobrança pendente pode ser cancelada; esta está {$cobranca->status->rotulo()}."]);
        }

        $cobranca->update(['status' => CobrancaStatus::Cancelada]);
        Auditoria::registrar($ator, 'cobranca.cancelada', $cobranca);

        return $cobranca;
    }

    /** Cancelar a matrícula encerra o que ainda não foi pago; o que já foi pago fica no histórico. */
    public function cancelarPendentesDaMatricula(?User $ator, Matricula $matricula): int
    {
        $pendentes = Cobranca::query()->where('matricula_id', $matricula->id)->where('status', CobrancaStatus::Pendente)->get();
        foreach ($pendentes as $cobranca) {
            $cobranca->update(['status' => CobrancaStatus::Cancelada]);
            Auditoria::registrar($ator, 'cobranca.cancelada', $cobranca, ['motivo' => 'matricula_cancelada']);
        }

        return $pendentes->count();
    }

    private function criar(?User $ator, Matricula $matricula, string $competencia): Cobranca
    {
        try {
            $cobranca = Cobranca::query()->create([
                'matricula_id' => $matricula->id,
                'competencia' => $competencia,
                'valor_centavos' => $matricula->preco_centavos,
                'vencimento' => $competencia,
                'status' => CobrancaStatus::Pendente,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['matricula' => 'Esse ciclo já tem cobrança.']);
        }
        Auditoria::registrar($ator, 'cobranca.criada', $cobranca, ['matricula_id' => $matricula->id, 'valor_centavos' => $cobranca->valor_centavos]);

        return $cobranca;
    }
}
