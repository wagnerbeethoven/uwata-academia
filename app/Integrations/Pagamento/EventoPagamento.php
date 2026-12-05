<?php

declare(strict_types=1);

namespace App\Integrations\Pagamento;

use App\Enums\FormaPagamento;
use App\Enums\TipoEventoPagamento;
use Carbon\CarbonImmutable;

/** Aviso do gateway já validado e traduzido: só ids e estado, nunca o corpo da requisição. */
final readonly class EventoPagamento
{
    public function __construct(
        public string $gateway,
        public string $eventoId,
        public string $cobrancaGatewayId,
        public TipoEventoPagamento $tipo,
        public ?CarbonImmutable $pagoEm = null,
        public ?FormaPagamento $forma = null,
    ) {}
}
