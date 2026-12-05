<?php

declare(strict_types=1);

namespace App\Enums;

enum PapelNaAcademia: string
{
    case Dono = 'dono';
    case Gestor = 'gestor';
    case Recepcao = 'recepcao';

    public function rotulo(): string
    {
        return match ($this) {
            self::Dono => 'Dono',
            self::Gestor => 'Gestor',
            self::Recepcao => 'Recepção',
        };
    }

    /** Quem mexe com dinheiro e com a equipe (dono e gestor); a recepção só opera o dia a dia. */
    public function administra(): bool
    {
        return $this !== self::Recepcao;
    }
}
