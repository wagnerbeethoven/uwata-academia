<?php

declare(strict_types=1);

namespace App\Enums;

/** O que um aviso do gateway quer dizer para nós; o resto do vocabulário do gateway vira `Ignorado`. */
enum TipoEventoPagamento: string
{
    case Pago = 'pago';
    case Cancelado = 'cancelado';
    case Ignorado = 'ignorado';
}
