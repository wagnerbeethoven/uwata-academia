<?php

declare(strict_types=1);

namespace App\Enums;

/** Etapas do funil de quem ainda não é aluno. Matriculado e perdido encerram o funil. */
enum InteressadoStatus: string
{
    case Novo = 'novo';
    case Contatado = 'contatado';
    case AulaAgendada = 'aula_agendada';
    case AulaFeita = 'aula_feita';
    case Matriculado = 'matriculado';
    case Perdido = 'perdido';

    public function rotulo(): string
    {
        return match ($this) {
            self::Novo => 'Novo',
            self::Contatado => 'Contatado',
            self::AulaAgendada => 'Aula agendada',
            self::AulaFeita => 'Aula feita',
            self::Matriculado => 'Matriculado',
            self::Perdido => 'Perdido',
        };
    }

    public function tom(): string
    {
        return match ($this) {
            self::Novo => 'info',
            self::Contatado, self::AulaAgendada => 'warning',
            self::AulaFeita => 'neutral',
            self::Matriculado => 'success',
            self::Perdido => 'muted',
        };
    }

    public function encerrado(): bool
    {
        return in_array($this, [self::Matriculado, self::Perdido], true);
    }
}
