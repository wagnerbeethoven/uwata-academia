<?php

declare(strict_types=1);

namespace App\Enums;

/** Situação gravada da cobrança. "Em atraso" não é estado: é pendente com vencimento passado (ver Cobranca::emAtraso). */
enum CobrancaStatus: string
{
    case Pendente = 'pendente';
    case Paga = 'paga';
    case Cancelada = 'cancelada';

    public function rotulo(): string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::Paga => 'Paga',
            self::Cancelada => 'Cancelada',
        };
    }
}
