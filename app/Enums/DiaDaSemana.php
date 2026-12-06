<?php

declare(strict_types=1);

namespace App\Enums;

enum DiaDaSemana: int
{
    case Domingo = 0;
    case Segunda = 1;
    case Terca = 2;
    case Quarta = 3;
    case Quinta = 4;
    case Sexta = 5;
    case Sabado = 6;

    public function rotulo(): string
    {
        return match ($this) {
            self::Domingo => 'Domingo',
            self::Segunda => 'Segunda-feira',
            self::Terca => 'Terça-feira',
            self::Quarta => 'Quarta-feira',
            self::Quinta => 'Quinta-feira',
            self::Sexta => 'Sexta-feira',
            self::Sabado => 'Sábado',
        };
    }
}
