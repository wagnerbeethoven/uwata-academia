<?php

declare(strict_types=1);

namespace App\Support;

/** Dinheiro entra e sai em reais ("129,90") mas vive em centavos inteiros; nunca float. */
final class Dinheiro
{
    /** @return int|null centavos, ou null se o texto não for um valor válido */
    public static function paraCentavos(?string $texto): ?int
    {
        $texto = trim((string) $texto);
        if (! preg_match('/^(\d{1,7})(?:[.,](\d{1,2}))?$/', $texto, $m)) {
            return null;
        }

        return ((int) $m[1]) * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
    }

    public static function formatar(int $centavos): string
    {
        return 'R$ '.number_format($centavos / 100, 2, ',', '.');
    }

    /** Para rótulo de gráfico: "R$ 850" ou "R$ 1,6 mil". */
    public static function compacto(int $centavos): string
    {
        $reais = $centavos / 100;
        if ($reais < 1000) {
            return 'R$ '.number_format($reais, 0, ',', '.');
        }

        return 'R$ '.rtrim(rtrim(number_format($reais / 1000, 1, ',', ''), '0'), ',').' mil';
    }

    /** Valor para campo de formulário: "129,90". */
    public static function paraCampo(int $centavos): string
    {
        return number_format($centavos / 100, 2, ',', '');
    }
}
