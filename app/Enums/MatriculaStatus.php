<?php

declare(strict_types=1);

namespace App\Enums;

enum MatriculaStatus: string
{
    case Pendente = 'pendente';
    case Ativa = 'ativa';
    case Suspensa = 'suspensa';
    case Cancelada = 'cancelada';
    case Encerrada = 'encerrada';

    /** Ocupa a vaga única de matrícula por aluno e plano. */
    public function ocupaVaga(): bool
    {
        return in_array($this, [self::Pendente, self::Ativa, self::Suspensa], true);
    }
}
