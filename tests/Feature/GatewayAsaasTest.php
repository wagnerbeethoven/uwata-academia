<?php

use App\Enums\CicloPlano;
use App\Enums\CobrancaStatus;
use App\Enums\FormaPagamento;
use App\Models\Academia;
use App\Models\AuditoriaEvento;
use App\Models\Cobranca;
use App\Models\EventoPagamentoRecebido;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\User;
use App\Services\TaxaDeCobranca;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(fn () => config([
    'services.pagamento.driver' => 'asaas', 'services.pagamento.segredo' => 'segredo-do-webhook-com-mais-de-32-caracteres',
    'services.asaas.url' => 'https://api-sandbox.asaas.test', 'services.asaas.key' => 'chave-de-teste',
]));

function cenarioAsaas(?string $carteira = 'wallet-academia'): array
{
    $academia = Academia::factory()->create(['gateway_carteira_id' => $carteira]);
    $dono = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($dono->id, ['papel' => 'dono']);
    $cobranca = app(Tenant::class)->executarSemEscopo(function () use ($academia) {
        $filial = Filial::factory()->create(['academia_id' => $academia->id]);
        $plano = Plano::factory()->create(['academia_id' => $academia->id, 'ciclo' => CicloPlano::Mensal, 'preco_centavos' => 12990]);
        $m = Matricula::factory()->create(['academia_id' => $academia->id, 'filial_id' => $filial->id, 'plano_id' => $plano->id, 'aluno_nome' => 'Bia Aluna', 'preco_centavos' => 12990]);

        return Cobranca::query()->create(['academia_id' => $academia->id, 'matricula_id' => $m->id, 'competencia' => now()->toDateString(), 'valor_centavos' => 12990, 'vencimento' => now()->addDays(3)->toDateString(), 'status' => CobrancaStatus::Pendente]);
    });

    return [$academia, $dono, $cobranca];
}

it('charges 4 percent with a R$ 4,00 cap', function (int $mensalidade, int $taxa) {
    expect(TaxaDeCobranca::sobre($mensalidade))->toBe($taxa);
})->with([[5000, 200], [9990, 400], [12990, 400], [10000, 400], [2500, 100], [0, 0]]);

it('issues the charge on Asaas by split and keeps only ids and link', function () {
    Http::fake([
        'api-sandbox.asaas.test/v3/customers' => Http::response(['id' => 'cus_1']),
        'api-sandbox.asaas.test/v3/payments' => Http::response(['id' => 'pay_1', 'invoiceUrl' => 'https://sandbox.asaas.com/i/pay_1']),
    ]);
    [$academia, $dono, $cobranca] = cenarioAsaas();

    $this->actingAs($dono)->post(route('academia.cobrancas.emitir', [$academia, $cobranca]), ['forma' => 'pix', 'cpf_cnpj' => '123.456.789-09'])->assertRedirect()->assertSessionHas('status');

    Http::assertSent(fn ($r) => $r->url() === 'https://api-sandbox.asaas.test/v3/payments' && $r->header('access_token')[0] === 'chave-de-teste'
        && $r['value'] === 133.9 && $r['billingType'] === 'PIX' && $r['externalReference'] === (string) $cobranca->id
        && $r['split'] === [['walletId' => 'wallet-academia', 'fixedValue' => 129.9]]);
    $c = app(Tenant::class)->executarSemEscopo(fn () => $cobranca->fresh());
    expect($c->gateway)->toBe('asaas')->and($c->gateway_id)->toBe('pay_1')->and($c->taxa_centavos)->toBe(400)->and($c->link_pagamento)->toBe('https://sandbox.asaas.com/i/pay_1')
        ->and($c->valor_centavos)->toBe(12990)->and($c->matricula->cpf_cnpj)->toBe('12345678909')->and($c->matricula->gateway_cliente_id)->toBe('cus_1')
        ->and(AuditoriaEvento::query()->where('acao', 'cobranca.emitida')->count())->toBe(1);
    expect(DB::table('matriculas')->value('cpf_cnpj'))->not->toContain('12345678909');
});

it('refuses without a wallet, without a valid document, twice, or with the gateway off', function () {
    Http::fake(['*' => Http::response(['id' => 'x'])]);
    [$academia, $dono, $semCarteira] = cenarioAsaas(null);

    $this->actingAs($dono)->post(route('academia.cobrancas.emitir', [$academia, $semCarteira]), ['forma' => 'pix', 'cpf_cnpj' => '12345678909'])->assertSessionHasErrors('cobranca');

    [$a2, $d2, $c2] = cenarioAsaas();
    $this->actingAs($d2)->post(route('academia.cobrancas.emitir', [$a2, $c2]), ['forma' => 'pix', 'cpf_cnpj' => '123'])->assertSessionHasErrors('cpf_cnpj');
    $this->actingAs($d2)->post(route('academia.cobrancas.emitir', [$a2, $c2]), ['forma' => 'cartao', 'cpf_cnpj' => '12345678909'])->assertSessionHasErrors('forma');

    Http::fake(['*/customers' => Http::response(['id' => 'cus_1']), '*/payments' => Http::response(['id' => 'pay_9', 'invoiceUrl' => null])]);
    $this->actingAs($d2)->post(route('academia.cobrancas.emitir', [$a2, $c2]), ['forma' => 'boleto', 'cpf_cnpj' => '12345678909'])->assertSessionHasNoErrors();
    $this->actingAs($d2)->post(route('academia.cobrancas.emitir', [$a2, $c2]), ['forma' => 'boleto', 'cpf_cnpj' => '12345678909'])->assertSessionHasErrors('cobranca');

    config(['services.pagamento.driver' => null]);
    [$a3, $d3, $c3] = cenarioAsaas();
    $this->actingAs($d3)->post(route('academia.cobrancas.emitir', [$a3, $c3]), ['forma' => 'pix', 'cpf_cnpj' => '12345678909'])->assertSessionHasErrors('cobranca');
});

it('shows a friendly error when Asaas refuses and keeps the charge untouched', function () {
    Http::fake(['*/customers' => Http::response(['errors' => [['description' => 'CPF inválido 123.456.789-09']]], 400)]);
    [$academia, $dono, $cobranca] = cenarioAsaas();

    $r = $this->actingAs($dono)->post(route('academia.cobrancas.emitir', [$academia, $cobranca]), ['forma' => 'pix', 'cpf_cnpj' => '12345678909']);

    $r->assertSessionHasErrors('cobranca');
    expect(session('errors')->first('cobranca'))->not->toContain('123.456')->and(app(Tenant::class)->executarSemEscopo(fn () => $cobranca->fresh()->gateway_id))->toBeNull();
});

it('does not let another academy’s user issue a charge', function () {
    Http::fake();
    [$a, , $cobranca] = cenarioAsaas();
    [, $outroDono] = cenarioAsaas();

    $this->actingAs($outroDono)->post(route('academia.cobrancas.emitir', [$a, $cobranca]), ['forma' => 'pix', 'cpf_cnpj' => '12345678909'])->assertNotFound();
    Http::assertNothingSent();
});

it('settles the charge from the Asaas webhook once, and rejects a wrong token', function () {
    [$academia, , $cobranca] = cenarioAsaas();
    app(Tenant::class)->executarSemEscopo(fn () => $cobranca->update(['gateway' => 'asaas', 'gateway_id' => 'pay_1']));
    $corpo = ['id' => 'evt_1', 'event' => 'PAYMENT_RECEIVED', 'payment' => ['id' => 'pay_1', 'billingType' => 'PIX', 'paymentDate' => now()->toDateString()]];
    $token = ['asaas-access-token' => 'segredo-do-webhook-com-mais-de-32-caracteres'];

    $this->postJson(route('webhooks.pagamento', 'asaas'), $corpo, ['asaas-access-token' => 'errado'])->assertStatus(401);
    $this->postJson(route('webhooks.pagamento', 'asaas'), $corpo, $token)->assertOk();
    $this->postJson(route('webhooks.pagamento', 'asaas'), $corpo, $token)->assertOk();

    $c = app(Tenant::class)->executarSemEscopo(fn () => $cobranca->fresh());
    expect($c->status)->toBe(CobrancaStatus::Paga)->and($c->forma_pagamento)->toBe(FormaPagamento::Pix)
        ->and(EventoPagamentoRecebido::query()->where('evento_id', 'evt_1')->count())->toBe(1);
});

it('ignores Asaas events it does not use', function () {
    [$academia, , $cobranca] = cenarioAsaas();
    app(Tenant::class)->executarSemEscopo(fn () => $cobranca->update(['gateway' => 'asaas', 'gateway_id' => 'pay_2']));

    $this->postJson(route('webhooks.pagamento', 'asaas'), ['id' => 'evt_2', 'event' => 'PAYMENT_CREATED', 'payment' => ['id' => 'pay_2']], ['asaas-access-token' => 'segredo-do-webhook-com-mais-de-32-caracteres'])->assertOk();

    expect(app(Tenant::class)->executarSemEscopo(fn () => $cobranca->fresh()->status))->toBe(CobrancaStatus::Pendente);
});

it('explains a disabled split without repeating what Asaas says', function () {
    Http::fake([
        '*/customers' => Http::response(['id' => 'cus_1']),
        '*/payments' => Http::response(['errors' => [['code' => 'invalid_action', 'description' => 'Split desabilitado para 123.456.789-09']]], 400),
    ]);
    [$academia, $dono, $cobranca] = cenarioAsaas();

    $this->actingAs($dono)->post(route('academia.cobrancas.emitir', [$academia, $cobranca]), ['forma' => 'pix', 'cpf_cnpj' => '12345678909'])->assertSessionHasErrors('cobranca');

    expect(session('errors')->first('cobranca'))->toContain('split')->not->toContain('123.456');
});
