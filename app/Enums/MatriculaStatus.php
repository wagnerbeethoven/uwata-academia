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

    /** @return list<self> */
    public function destinosPossiveis(): array
    {
        return match ($this) {
            self::Pendente => [self::Ativa, self::Cancelada],
            self::Ativa => [self::Suspensa, self::Cancelada, self::Encerrada],
            self::Suspensa => [self::Ativa, self::Cancelada],
            self::Cancelada, self::Encerrada => [],
        };
    }

    public function podeIrPara(self $destino): bool
    {
        return in_array($destino, $this->destinosPossiveis(), true);
    }

    public function rotulo(): string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::Ativa => 'Ativa',
            self::Suspensa => 'Suspensa',
            self::Cancelada => 'Cancelada',
            self::Encerrada => 'Encerrada',
        };
    }

    /** Ocupa a vaga única de matrícula por aluno e plano. */
    public function ocupaVaga(): bool
    {
        return in_array($this, [self::Pendente, self::Ativa, self::Suspensa], true);
    }
}
