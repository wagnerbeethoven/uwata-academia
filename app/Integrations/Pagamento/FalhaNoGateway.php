<?php

declare(strict_types=1);

namespace App\Integrations\Pagamento;

use RuntimeException;

/** O gateway recusou ou não respondeu. A mensagem é segura para mostrar ao usuário; o detalhe vai só para o log. */
final class FalhaNoGateway extends RuntimeException {}
