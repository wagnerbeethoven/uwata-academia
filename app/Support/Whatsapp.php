<?php

declare(strict_types=1);

namespace App\Support;

/** Telefone do aluno e o link do WhatsApp com a mensagem já escrita (régua de contato, #19). Sem API: a recepção só toca no link. */
final class Whatsapp
{
    /** Só dígitos, com 55 na frente. Devolve null para o que não parece um telefone brasileiro (10 a 11 dígitos, com ou sem o 55). */
    public static function normalizar(?string $telefone): ?string
    {
        $digitos = preg_replace('/\D+/', '', (string) $telefone) ?? '';
        $digitos = ltrim($digitos, '0');

        if (strlen($digitos) === 10 || strlen($digitos) === 11) {
            $digitos = '55'.$digitos;
        }

        return in_array(strlen($digitos), [12, 13], true) && str_starts_with($digitos, '55') ? $digitos : null;
    }

    /** (11) 91234-5678, para mostrar. Quem não tem telefone válido recebe null. */
    public static function formatar(?string $telefone): ?string
    {
        $n = self::normalizar($telefone);
        if ($n === null) {
            return null;
        }

        $local = substr($n, 2);
        $ddd = substr($local, 0, 2);
        $resto = substr($local, 2);

        return '('.$ddd.') '.substr($resto, 0, strlen($resto) - 4).'-'.substr($resto, -4);
    }

    public static function link(?string $telefone, string $mensagem): ?string
    {
        $n = self::normalizar($telefone);

        return $n === null ? null : 'https://wa.me/'.$n.'?text='.rawurlencode($mensagem);
    }
}
