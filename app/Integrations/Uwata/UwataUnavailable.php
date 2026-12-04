<?php

declare(strict_types=1);

namespace App\Integrations\Uwata;

use RuntimeException;

/** O Uwata não respondeu como esperado (rede, 5xx, token recusado). Nunca carrega corpo de resposta nem token. */
final class UwataUnavailable extends RuntimeException {}
