<?php

declare(strict_types=1);

namespace App\Integrations\Pagamento;

/** Escolhe o driver pelo nome da URL do webhook. Só o gateway configurado responde; o falso só fora de produção. */
final class Gateways
{
    /** @var array<string, class-string<GatewayPagamento>> */
    private const DRIVERS = ['falso' => GatewayFalso::class, 'asaas' => GatewayAsaas::class];

    /** O driver configurado em PAGAMENTO_DRIVER, ou null com o gateway desligado. */
    public static function configurado(): ?GatewayPagamento
    {
        $nome = config('services.pagamento.driver');

        return is_string($nome) && $nome !== '' ? self::resolver($nome) : null;
    }

    public static function resolver(string $nome): ?GatewayPagamento
    {
        $configurado = config('services.pagamento.driver');
        $classe = self::DRIVERS[$nome] ?? null;
        if ($classe === null || $configurado !== $nome) {
            return null;
        }
        $driver = app($classe);

        return app()->environment('production') && ! $driver->permiteProducao() ? null : $driver;
    }
}
