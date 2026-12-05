<?php

declare(strict_types=1);

namespace App\Enums;

/** Como uma cobrança foi quitada. Hoje só o registro manual na recepção; o gateway (D9) entra com o seu valor. */
enum FormaPagamento: string
{
    case Dinheiro = 'dinheiro';
    case Pix = 'pix';
    case Cartao = 'cartao';
    case Boleto = 'boleto';
    case Outro = 'outro';

    public function rotulo(): string
    {
        return match ($this) {
            self::Dinheiro => 'Dinheiro',
            self::Pix => 'Pix',
            self::Cartao => 'Cartão',
            self::Boleto => 'Boleto',
            self::Outro => 'Outro',
        };
    }
}
