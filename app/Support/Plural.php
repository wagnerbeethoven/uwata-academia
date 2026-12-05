<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Concordância numérica em português: "1 sessão", "0 sessões", "3 sessões".
 * Evita o "sessão(ões)" na interface.
 */
final class Plural
{
    public static function of(int|float $count, string $singular, string $plural): string
    {
        return $count.' '.self::word($count, $singular, $plural);
    }

    public static function word(int|float $count, string $singular, string $plural): string
    {
        return abs($count) == 1 ? $singular : $plural;
    }
}
