<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MatriculaStatus;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Presenca;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Registro de entrada na recepção: só quem tem matrícula ativa, numa filial ativa, sem toque duplo. */
final class GerirPresenca
{
    /** Janela em que um segundo registro do mesmo aluno na mesma filial é tratado como toque duplo. */
    public const JANELA_DUPLICIDADE_MINUTOS = 5;

    public function registrar(User $ator, int $matriculaId, int $filialId): Presenca
    {
        $matricula = Matricula::query()->findOrFail($matriculaId);
        $filial = Filial::query()->findOrFail($filialId);

        if ($matricula->status !== MatriculaStatus::Ativa) {
            throw ValidationException::withMessages(['matricula_id' => 'Essa matrícula está '.mb_strtolower($matricula->status->rotulo()).'. Só matrícula ativa registra entrada.']);
        }
        if ($matricula->inicio->isFuture()) {
            throw ValidationException::withMessages(['matricula_id' => 'Essa matrícula só começa em '.$matricula->inicio->format('d/m/Y').'.']);
        }
        if (! $filial->ativa) {
            throw ValidationException::withMessages(['filial_id' => 'Essa filial está desativada.']);
        }

        $recente = Presenca::query()
            ->where('matricula_id', $matricula->id)
            ->where('filial_id', $filial->id)
            ->where('entrada_em', '>', now()->subMinutes(self::JANELA_DUPLICIDADE_MINUTOS))
            ->exists();
        if ($recente) {
            throw ValidationException::withMessages(['matricula_id' => 'A entrada desse aluno já foi registrada nesta filial há menos de '.self::JANELA_DUPLICIDADE_MINUTOS.' minutos.']);
        }

        $presenca = Presenca::query()->create([
            'filial_id' => $filial->id,
            'matricula_id' => $matricula->id,
            'uwata_user_id' => $matricula->uwata_user_id,
            'registrada_por' => $ator->id,
            'entrada_em' => now(),
        ]);
        Auditoria::registrar($ator, 'presenca.registrada', $presenca, ['matricula_id' => $matricula->id, 'filial_id' => $filial->id]);

        return $presenca;
    }
}
