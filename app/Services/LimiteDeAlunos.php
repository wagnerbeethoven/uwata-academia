<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MatriculaStatus;
use App\Models\Matricula;
use App\Models\Professor;
use Illuminate\Validation\ValidationException;

/**
 * Limite de alunos da academia: 100 por professor ativo (D12). Conta alunos, não matrículas: quem tem duas matrículas ativas
 * conta uma vez. Academia sem professor cadastrado tem a capacidade de um, para a primeira matrícula não travar o começo.
 */
final class LimiteDeAlunos
{
    public const POR_PROFESSOR = 100;

    public function alunosAtivos(): int
    {
        return Matricula::query()->where('status', MatriculaStatus::Ativa)->distinct()->count('uwata_user_id');
    }

    public function limite(): int
    {
        return self::POR_PROFESSOR * max(1, Professor::query()->where('ativo', true)->count());
    }

    /** Barra a entrada de um aluno novo na contagem. Quem já conta como ativo não consome vaga. */
    public function verificar(int $uwataUserId, string $campo): void
    {
        $jaConta = Matricula::query()->where('status', MatriculaStatus::Ativa)->where('uwata_user_id', $uwataUserId)->exists();
        if ($jaConta || $this->alunosAtivos() < $this->limite()) {
            return;
        }

        throw ValidationException::withMessages([$campo => 'A academia chegou ao limite de '.$this->limite().' alunos ativos ('.self::POR_PROFESSOR.' por professor ativo). Cadastre outro professor ou encerre matrículas para abrir vaga.']);
    }
}
