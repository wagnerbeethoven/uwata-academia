<?php

declare(strict_types=1);

namespace App\Enums;

/** Periodicidade de um plano. O vencimento da matrícula sai daqui, nunca de um default do banco. */
enum CicloPlano: string
{
    case Mensal = 'mensal';
    case Trimestral = 'trimestral';
    case Semestral = 'semestral';
    case Anual = 'anual';

    public function rotulo(): string
    {
        return ucfirst($this->value);
    }

    public function meses(): int
    {
        return match ($this) {
            self::Mensal => 1,
            self::Trimestral => 3,
            self::Semestral => 6,
            self::Anual => 12,
        };
    }
}
