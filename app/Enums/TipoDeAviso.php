<?php

declare(strict_types=1);

namespace App\Enums;

/** Avisos de cobrança por e-mail, com o dia em que saem em relação ao vencimento (negativo é antes). */
enum TipoDeAviso: string
{
    case Lembrete = 'lembrete';
    case Atraso1 = 'atraso_1';
    case Atraso7 = 'atraso_7';

    public function diasDoVencimento(): int
    {
        return match ($this) {
            self::Lembrete => -3,
            self::Atraso1 => 1,
            self::Atraso7 => 7,
        };
    }
}
