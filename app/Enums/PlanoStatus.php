<?php

declare(strict_types=1);

namespace App\Enums;

enum PlanoStatus: string
{
    case Ativo = 'ativo';
    case Arquivado = 'arquivado';
}
