<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Integrations\Pagamento\AssinaturaInvalida;
use App\Integrations\Pagamento\Gateways;
use App\Services\ProcessarEventoPagamento;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Recebe o aviso do gateway: autentica pela credencial do driver, aplica e responde rápido. Sem sessão e sem CSRF. */
class PagamentoWebhookController extends Controller
{
    public function __invoke(Request $request, string $gateway, ProcessarEventoPagamento $processar): JsonResponse
    {
        $driver = Gateways::resolver($gateway);
        abort_if($driver === null, 404);

        try {
            $evento = $driver->lerWebhook($request);
        } catch (AssinaturaInvalida) {
            return response()->json(['erro' => 'não autorizado'], 401);
        }

        if ($evento !== null) {
            $processar->executar($evento);
        }

        return response()->json(['ok' => true]);
    }
}
