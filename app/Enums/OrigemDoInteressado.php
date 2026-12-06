<?php

declare(strict_types=1);

namespace App\Enums;

/** De onde o interessado veio: serve para a academia saber qual divulgação traz aluno. */
enum OrigemDoInteressado: string
{
    case Indicacao = 'indicacao';
    case Instagram = 'instagram';
    case Google = 'google';
    case PassouNaPorta = 'passou_na_porta';
    case Evento = 'evento';
    case Outro = 'outro';

    public function rotulo(): string
    {
        return match ($this) {
            self::Indicacao => 'Indicação de aluno',
            self::Instagram => 'Instagram',
            self::Google => 'Google',
            self::PassouNaPorta => 'Passou na porta',
            self::Evento => 'Evento ou ação na rua',
            self::Outro => 'Outro',
        };
    }
}
