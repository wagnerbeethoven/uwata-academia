<?php

declare(strict_types=1);

namespace App\Enums;

enum ContratoStatus: string
{
    case Pendente = 'pendente';
    case Assinado = 'assinado';

    public function rotulo(): string
    {
        return match ($this) {
            self::Pendente => 'Aguardando assinatura',
            self::Assinado => 'Assinado',
        };
    }
}
