<?php

use App\Enums\CobrancaStatus;
use App\Enums\FormaPagamento;
use App\Models\Academia;
use App\Models\AuditoriaEvento;
use App\Models\Cobranca;
use App\Models\EventoPagamentoRecebido;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => config(['services.pagamento.driver' => 'falso', 'services.pagamento.segredo' => 'segredo-de-teste']));

function cobrancaDoGateway(array $atributos = []): Cobranca
{
    return app(Tenant::class)->executarSemEscopo(function () use ($atributos) {
        $academia = Academia::factory()->create();
        $filial = Filial::factory()->create(['academia_id' => $academia->id]);
        $plano = Plano::factory()->create(['academia_id' => $academia->id]);
        $matricula = Matricula::factory()->create(['academia_id' => $academia->id, 'filial_id' => $filial->id, 'plano_id' => $plano->id, 'preco_centavos' => 10000]);

        return Cobranca::query()->create($atributos + [
            'academia_id' => $academia->id, 'matricula_id' => $matricula->id, 'competencia' => now()->toDateString(), 'valor_centavos' => 10000,
            'vencimento' => now()->toDateString(), 'gateway' => 'falso', 'gateway_id' => 'pay_1', 'status' => CobrancaStatus::Pendente,
        ]);
    });
}

function avisar(array $dados, string $token = 'segredo-de-teste')
{
    return test()->postJson('/webhooks/pagamento/falso', $dados, ['X-Webhook-Token' => $token]);
}

it('marks the cobranca as paid when the gateway says so', function () {
    $c = cobrancaDoGateway();

    avisar(['evento_id' => 'e1', 'cobranca_id' => 'pay_1', 'tipo' => 'pago', 'forma' => 'pix'])->assertOk();

    $c = app(Tenant::class)->executarSemEscopo(fn () => $c->fresh());
    expect($c->status)->toBe(CobrancaStatus::Paga)->and($c->forma_pagamento)->toBe(FormaPagamento::Pix)->and($c->pago_em)->not->toBeNull()->and($c->registrada_por)->toBeNull()
        ->and(AuditoriaEvento::query()->where('acao', 'cobranca.paga')->count())->toBe(1);
});

it('ignores a repeated event id', function () {
    $c = cobrancaDoGateway();
    $dados = ['evento_id' => 'e1', 'cobranca_id' => 'pay_1', 'tipo' => 'pago'];

    avisar($dados)->assertOk();
    avisar($dados)->assertOk();

    expect(EventoPagamentoRecebido::query()->count())->toBe(1)->and(AuditoriaEvento::query()->where('acao', 'cobranca.paga')->count())->toBe(1)
        ->and(app(Tenant::class)->executarSemEscopo(fn () => $c->fresh()->forma_pagamento))->toBe(FormaPagamento::Outro);
});

it('does not pay twice with a different event id', function () {
    cobrancaDoGateway();

    avisar(['evento_id' => 'e1', 'cobranca_id' => 'pay_1', 'tipo' => 'pago'])->assertOk();
    avisar(['evento_id' => 'e2', 'cobranca_id' => 'pay_1', 'tipo' => 'pago'])->assertOk();

    expect(AuditoriaEvento::query()->where('acao', 'cobranca.paga')->count())->toBe(1)->and(EventoPagamentoRecebido::query()->where('resultado', 'sem_efeito')->count())->toBe(1);
});

it('cancels a pending cobranca on a cancel event and leaves a paid one alone', function () {
    $pendente = cobrancaDoGateway();
    $paga = cobrancaDoGateway(['gateway_id' => 'pay_2', 'status' => CobrancaStatus::Paga]);

    avisar(['evento_id' => 'e1', 'cobranca_id' => 'pay_1', 'tipo' => 'cancelado'])->assertOk();
    avisar(['evento_id' => 'e2', 'cobranca_id' => 'pay_2', 'tipo' => 'cancelado'])->assertOk();

    $semEscopo = fn (Cobranca $c) => app(Tenant::class)->executarSemEscopo(fn () => $c->fresh()->status);
    expect($semEscopo($pendente))->toBe(CobrancaStatus::Cancelada)->and($semEscopo($paga))->toBe(CobrancaStatus::Paga);
});

it('records an event for an unknown cobranca without failing', function () {
    avisar(['evento_id' => 'e1', 'cobranca_id' => 'nao_existe', 'tipo' => 'pago'])->assertOk();

    expect(EventoPagamentoRecebido::query()->value('resultado'))->toBe('cobranca_desconhecida');
});

it('ignores event types it does not know', function () {
    $c = cobrancaDoGateway();

    avisar(['evento_id' => 'e1', 'cobranca_id' => 'pay_1', 'tipo' => 'qualquer_coisa'])->assertOk();

    expect(app(Tenant::class)->executarSemEscopo(fn () => $c->fresh()->status))->toBe(CobrancaStatus::Pendente);
});

it('rejects a wrong or missing credential and changes nothing', function () {
    $c = cobrancaDoGateway();
    $dados = ['evento_id' => 'e1', 'cobranca_id' => 'pay_1', 'tipo' => 'pago'];

    avisar($dados, 'errado')->assertUnauthorized();
    $this->postJson('/webhooks/pagamento/falso', $dados)->assertUnauthorized();

    expect(EventoPagamentoRecebido::query()->count())->toBe(0)->and(app(Tenant::class)->executarSemEscopo(fn () => $c->fresh()->status))->toBe(CobrancaStatus::Pendente);
});

it('rejects everything when no secret is configured', function () {
    config(['services.pagamento.segredo' => '']);

    avisar(['evento_id' => 'e1', 'cobranca_id' => 'pay_1', 'tipo' => 'pago'], '')->assertUnauthorized();
});

it('answers 404 when the gateway is off, unknown, or the fake one in production', function () {
    config(['services.pagamento.driver' => null]);
    avisar(['evento_id' => 'e1'])->assertNotFound();

    config(['services.pagamento.driver' => 'falso']);
    $this->postJson('/webhooks/pagamento/asaas', [], ['X-Webhook-Token' => 'segredo-de-teste'])->assertNotFound();

    app()->detectEnvironment(fn () => 'production');
    avisar(['evento_id' => 'e1'])->assertNotFound();
});

it('does not need a session or a CSRF token', function () {
    cobrancaDoGateway();

    $this->post('/webhooks/pagamento/falso', ['evento_id' => 'e1', 'cobranca_id' => 'pay_1', 'tipo' => 'pago'], ['X-Webhook-Token' => 'segredo-de-teste'])->assertOk();
});
