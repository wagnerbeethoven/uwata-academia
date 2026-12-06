<?php

declare(strict_types=1);

namespace App\Enums;

/** Como a academia recebeu o aceite do aluno. Hoje só presencial: o sistema registra, não colhe assinatura eletrônica. */
enum FormaDeAceite: string
{
    case Papel = 'papel';
    case Presencial = 'presencial';

    public function rotulo(): string
    {
        return match ($this) {
            self::Papel => 'Assinado em papel',
            self::Presencial => 'Confirmado na recepção',
        };
    }
}
