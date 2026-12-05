<?php

declare(strict_types=1);

namespace App\Integrations\Pagamento;

use App\Enums\FormaPagamento;
use App\Enums\TipoEventoPagamento;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Asaas (D9, D17). A cobrança sai da conta da Uwata e a mensalidade é repassada por split à carteira da academia;
 * o que sobra (a taxa paga pelo aluno) fica com a Uwata. Sandbox: https://api-sandbox.asaas.com.
 */
final class GatewayAsaas implements GatewayPagamento
{
    public function nome(): string
    {
        return 'asaas';
    }

    public function permiteProducao(): bool
    {
        return true;
    }

    public function criarCobranca(CobrancaParaGateway $dados): CobrancaCriada
    {
        try {
            $clienteId = $dados->clientePagadorId ?? $this->cliente()->post('customers', [
                'name' => $dados->nomePagador,
                'email' => $dados->emailPagador,
                'cpfCnpj' => $dados->documentoPagador,
                'notificationDisabled' => true,
            ])->throw()->json('id');

            $cobranca = $this->cliente()->post('payments', [
                'customer' => $clienteId,
                'billingType' => $dados->forma === FormaPagamento::Pix ? 'PIX' : 'BOLETO',
                'value' => round($dados->totalCentavos / 100, 2),
                'dueDate' => $dados->vencimento->toDateString(),
                'externalReference' => $dados->referencia,
                'split' => [['walletId' => $dados->carteiraAcademia, 'fixedValue' => round($dados->repasseCentavos / 100, 2)]],
            ])->throw()->json();
        } catch (ConnectionException|RequestException $e) {
            // O corpo da resposta pode ter dado do pagador: o log leva só o status e o código do erro.
            $codigo = $e instanceof RequestException ? $e->response->json('errors.0.code') : null;
            Log::warning('Asaas recusou ou não respondeu.', ['status' => $e instanceof RequestException ? $e->response->status() : null, 'codigo' => is_string($codigo) ? $codigo : null]);
            throw new FalhaNoGateway(self::mensagemPara(is_string($codigo) ? $codigo : null), previous: $e);
        }

        if (! is_array($cobranca) || ! is_string($cobranca['id'] ?? null) || ! is_string($clienteId)) {
            throw new FalhaNoGateway('O Asaas respondeu algo inesperado.');
        }

        $link = $cobranca['invoiceUrl'] ?? null;

        return new CobrancaCriada($cobranca['id'], $clienteId, is_string($link) ? $link : null);
    }

    public function lerWebhook(Request $request): ?EventoPagamento
    {
        $segredo = (string) config('services.pagamento.segredo');
        if ($segredo === '' || ! hash_equals($segredo, (string) $request->header('asaas-access-token'))) {
            throw new AssinaturaInvalida('Credencial do webhook ausente ou errada.');
        }

        $evento = $request->input('id');
        $pagamento = (array) $request->input('payment');
        $cobranca = $pagamento['id'] ?? null;
        if (! is_string($evento) || $evento === '' || ! is_string($cobranca) || $cobranca === '') {
            return null;
        }

        $tipo = match ((string) $request->input('event')) {
            'PAYMENT_RECEIVED', 'PAYMENT_CONFIRMED' => TipoEventoPagamento::Pago,
            'PAYMENT_DELETED' => TipoEventoPagamento::Cancelado,
            default => TipoEventoPagamento::Ignorado,
        };
        $data = $pagamento['clientPaymentDate'] ?? $pagamento['paymentDate'] ?? null;

        return new EventoPagamento(
            gateway: $this->nome(),
            eventoId: $evento,
            cobrancaGatewayId: $cobranca,
            tipo: $tipo,
            pagoEm: is_string($data) ? CarbonImmutable::parse($data)->setTimeFrom(now()) : CarbonImmutable::now(),
            forma: match ($pagamento['billingType'] ?? null) {
                'PIX' => FormaPagamento::Pix,
                'BOLETO' => FormaPagamento::Boleto,
                'CREDIT_CARD', 'DEBIT_CARD' => FormaPagamento::Cartao,
                default => null,
            },
        );
    }

    /** Mensagem segura por código de erro do Asaas; nunca repete a descrição dele, que pode trazer CPF. */
    private static function mensagemPara(?string $codigo): string
    {
        return match ($codigo) {
            'invalid_action' => 'O split ainda não está habilitado na conta do gateway. Peça à equipe do Uwata para habilitá-lo.',
            'invalid_cpfCnpj', 'invalid_customer' => 'O Asaas não aceitou o CPF ou CNPJ informado. Confira e tente de novo.',
            'invalid_wallet', 'invalid_split' => 'A carteira da academia no gateway não foi aceita. Peça à equipe do Uwata para conferi-la.',
            default => 'O Asaas não aceitou a cobrança agora. Tente de novo em instantes.',
        };
    }

    private function cliente(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.asaas.url'), '/').'/v3/')
            ->withHeaders(['access_token' => (string) config('services.asaas.key')])
            ->acceptJson()->asJson()->timeout(15);
    }
}
