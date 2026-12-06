<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MatriculaStatus;
use App\Models\Matricula;
use App\Models\Turma;
use App\Models\TurmaInscricao;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Vagas de uma turma. A inscrição entra confirmada enquanto houver vaga e na lista de espera depois; quando um lugar
 * abre (saída ou aumento da capacidade), o primeiro da espera é confirmado. A turma é travada na transação para duas
 * inscrições ao mesmo tempo não passarem da capacidade.
 */
final class GerirTurma
{
    public function inscrever(User $ator, Turma $turma, Matricula $matricula): TurmaInscricao
    {
        if ($matricula->status !== MatriculaStatus::Ativa) {
            throw ValidationException::withMessages(['matricula_id' => 'Só matrícula ativa entra em turma.']);
        }
        if (! $turma->ativa) {
            throw ValidationException::withMessages(['matricula_id' => 'Essa turma está desativada.']);
        }

        return DB::transaction(function () use ($ator, $turma, $matricula): TurmaInscricao {
            $turma = Turma::query()->whereKey($turma->id)->lockForUpdate()->firstOrFail();

            if (TurmaInscricao::query()->where('turma_id', $turma->id)->where('matricula_id', $matricula->id)->exists()) {
                throw ValidationException::withMessages(['matricula_id' => 'Esse aluno já está nessa turma.']);
            }

            $ocupadas = TurmaInscricao::query()->where('turma_id', $turma->id)->where('situacao', TurmaInscricao::CONFIRMADA)->count();
            $inscricao = TurmaInscricao::query()->create([
                'academia_id' => $turma->academia_id,
                'turma_id' => $turma->id,
                'matricula_id' => $matricula->id,
                'situacao' => $ocupadas < $turma->capacidade ? TurmaInscricao::CONFIRMADA : TurmaInscricao::ESPERA,
            ]);
            Auditoria::registrar($ator, 'turma.inscricao', $turma, ['matricula_id' => $matricula->id, 'situacao' => $inscricao->situacao]);

            return $inscricao;
        });
    }

    /** Tira o aluno da turma. Devolve quem saiu da espera para confirmado, se a vaga abriu e havia fila. */
    public function sair(User $ator, TurmaInscricao $inscricao): ?TurmaInscricao
    {
        return DB::transaction(function () use ($ator, $inscricao): ?TurmaInscricao {
            $turma = Turma::query()->whereKey($inscricao->turma_id)->lockForUpdate()->firstOrFail();
            $abriuVaga = $inscricao->situacao === TurmaInscricao::CONFIRMADA;
            $inscricao->delete();
            Auditoria::registrar($ator, 'turma.saida', $turma, ['matricula_id' => $inscricao->matricula_id]);

            return $abriuVaga ? $this->promover($ator, $turma)[0] ?? null : null;
        });
    }

    /**
     * Preenche as vagas livres com a fila, do mais antigo ao mais novo. Chamada ao mudar a capacidade.
     *
     * @return array<int, TurmaInscricao> quem foi confirmado
     */
    public function promover(User $ator, Turma $turma, ?int $limite = null): array
    {
        return DB::transaction(
            function () use ($ator, $turma, $limite): array {
                $ocupadas = TurmaInscricao::query()->where('turma_id', $turma->id)->where('situacao', TurmaInscricao::CONFIRMADA)->count();
                $livres = max(0, $turma->capacidade - $ocupadas);
                $livres = $limite === null ? $livres : min($livres, $limite);

                $promovidas = TurmaInscricao::query()->with('matricula')->where('turma_id', $turma->id)->where('situacao', TurmaInscricao::ESPERA)
                    ->orderBy('id')->limit($livres)->get()->values()->all();
                foreach ($promovidas as $p) {
                    $p->update(['situacao' => TurmaInscricao::CONFIRMADA]);
                    Auditoria::registrar($ator, 'turma.promovido', $turma, ['matricula_id' => $p->matricula_id]);
                }

                return $promovidas;
            },
        );
    }
}
