<?php

declare(strict_types=1);

namespace App\Integrations\Pagamento;

use RuntimeException;

/** O aviso não veio do gateway (ou veio sem a credencial combinada). */
final class AssinaturaInvalida extends RuntimeException {}
