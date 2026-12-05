<?php

declare(strict_types=1);

namespace App\Integrations\Pagamento;

/** Resposta do gateway à emissão: ids e link, nunca o corpo bruto. */
final readonly class CobrancaCriada
{
    public function __construct(
        public string $gatewayId,
        public string $clienteId,
        public ?string $link,
    ) {}
}
