<?php

declare(strict_types=1);

namespace App\Integrations\Pagamento;

use App\Enums\FormaPagamento;
use Carbon\CarbonImmutable;

/** O que o gateway precisa para emitir uma cobrança. Valores em centavos; o total já inclui a taxa paga pelo aluno. */
final readonly class CobrancaParaGateway
{
    public function __construct(
        public string $referencia,
        public string $nomePagador,
        public ?string $emailPagador,
        public string $documentoPagador,
        public ?string $clientePagadorId,
        public int $totalCentavos,
        public int $repasseCentavos,
        public string $carteiraAcademia,
        public CarbonImmutable $vencimento,
        public FormaPagamento $forma,
    ) {}
}
