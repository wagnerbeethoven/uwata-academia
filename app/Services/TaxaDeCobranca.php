<?php

declare(strict_types=1);

namespace App\Services;

/** Taxa que o aluno paga por cima da mensalidade (D17): 4% com teto de R$ 4,00 por cobrança. */
final class TaxaDeCobranca
{
    public const PERCENTUAL = 4;

    public const TETO_CENTAVOS = 400;

    public static function sobre(int $mensalidadeCentavos): int
    {
        return min(self::TETO_CENTAVOS, intdiv($mensalidadeCentavos * self::PERCENTUAL + 50, 100));
    }
}
