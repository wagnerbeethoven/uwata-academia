<?php

use App\Enums\CicloPlano;
use App\Enums\CobrancaStatus;
use App\Enums\FormaPagamento;
use App\Models\Academia;
use App\Models\Cobranca;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\User;
use App\Services\Financeiro;
use App\Support\Dinheiro;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(fn () => Carbon::setTestNow('2026-12-15 10:00:00'));
afterEach(fn () => Carbon::setTestNow());

function academiaFin(string $nome = 'Bia Aluna'): array
{
    $academia = Academia::factory()->create();
    $dono = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($dono->id, ['papel' => 'dono']);
    $matricula = app(Tenant::class)->executarSemEscopo(function () use ($academia, $nome) {
        $filial = Filial::factory()->create(['academia_id' => $academia->id]);
        $plano = Plano::factory()->create(['academia_id' => $academia->id, 'ciclo' => CicloPlano::Mensal, 'preco_centavos' => 10000]);

        return Matricula::factory()->create(['academia_id' => $academia->id, 'filial_id' => $filial->id, 'plano_id' => $plano->id, 'aluno_nome' => $nome, 'preco_centavos' => 10000]);
    });

    return [$academia, $dono, $matricula];
}

function cobFin(Matricula $m, string $vencimento, int $valor, CobrancaStatus $status = CobrancaStatus::Pendente, ?string $pagoEm = null, ?FormaPagamento $forma = null): Cobranca
{
    return app(Tenant::class)->executarSemEscopo(fn () => Cobranca::query()->create([
        'academia_id' => $m->academia_id, 'matricula_id' => $m->id, 'competencia' => $vencimento, 'valor_centavos' => $valor,
        'vencimento' => $vencimento, 'status' => $status, 'pago_em' => $pagoEm, 'forma_pagamento' => $forma,
    ]));
}

it('summarizes received, receivable, overdue and default rate', function () {
    [$academia, $dono, $m] = academiaFin();
    cobFin($m, '2026-12-05', 10000, CobrancaStatus::Paga, '2026-12-05 09:00:00', FormaPagamento::Pix);
    cobFin($m, '2026-11-05', 8000, CobrancaStatus::Paga, '2026-11-06 09:00:00', FormaPagamento::Boleto);
    cobFin($m, '2026-12-20', 5000);
    cobFin($m, '2026-12-10', 3000);
    cobFin($m, '2026-12-01', 2000, CobrancaStatus::Cancelada);

    $r = app(Tenant::class)->executarSemEscopo(function () use ($academia) {
        app(Tenant::class)->definir($academia->id);

        return app(Financeiro::class)->resumo();
    });

    expect($r['recebido_mes'])->toBe(10000)->and($r['recebido_mes_anterior'])->toBe(8000)->and($r['variacao'])->toBe(25)
        ->and($r['a_receber'])->toBe(5000)->and($r['em_atraso'])->toBe(3000)->and($r['previsto_30'])->toBe(5000)
        ->and($r['inadimplencia'])->toBe(round(3000 / 21000 * 100, 1));
});

it('ages the overdue amounts in bands', function () {
    [$academia, , $m] = academiaFin();
    cobFin($m, '2026-12-12', 1000);
    cobFin($m, '2026-12-01', 2000);
    cobFin($m, '2026-10-20', 4000);
    cobFin($m, '2026-08-01', 8000);

    $faixas = app(Tenant::class)->executarSemEscopo(function () use ($academia) {
        app(Tenant::class)->definir($academia->id);

        return collect(app(Financeiro::class)->idadeDoAtraso())->pluck('valor', 'faixa')->all();
    });

    expect($faixas)->toBe(['1 a 7 dias' => 1000, '8 a 30 dias' => 2000, '31 a 60 dias' => 4000, 'Mais de 60 dias' => 8000]);
});

it('shows the finance screens and filters the list by name and situation', function () {
    [$academia, $dono, $m] = academiaFin('Carla Souza');
    cobFin($m, '2026-12-01', 10000);
    $this->actingAs($dono)->get(route('academia.painel.index', $academia))->assertOk()->assertSee('Fluxo de caixa')->assertSee('Atraso por idade');
    $this->actingAs($dono)->get(route('academia.cobrancas.index', [$academia, 'situacao' => 'atraso', 'q' => 'Carla']))->assertOk()->assertSee('Carla Souza')->assertSee('há 14 dias');
    $this->actingAs($dono)->get(route('academia.cobrancas.index', [$academia, 'situacao' => 'atraso', 'q' => 'Zé']))->assertOk()->assertDontSee('Carla Souza');
});

it('exports the filtered list as CSV and defuses spreadsheet formulas', function () {
    [$academia, $dono, $m] = academiaFin('=HYPERLINK("x")');
    cobFin($m, '2026-12-01', 12990);

    $resposta = $this->actingAs($dono)->get(route('academia.cobrancas.exportar', [$academia, 'situacao' => 'pendentes']));
    $resposta->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    $csv = $resposta->streamedContent();

    expect($csv)->toContain('Aluno;Competência;Vencimento;Valor;Situação;"Pago em";Forma')
        ->and($csv)->toContain("'=HYPERLINK")->and($csv)->toContain('129,90')->and($csv)->toContain('Em atraso');
});

it('never exports or totals another academy’s charges', function () {
    [$a, $donoA, $mA] = academiaFin('Aluna A');
    [$b, , $mB] = academiaFin('Aluno B');
    cobFin($mA, '2026-12-01', 1000);
    cobFin($mB, '2026-12-01', 99900);

    $csv = $this->actingAs($donoA)->get(route('academia.cobrancas.exportar', $a))->streamedContent();
    $tela = $this->actingAs($donoA)->get(route('academia.cobrancas.index', $a))->assertOk();

    expect($csv)->toContain('Aluna A')->not->toContain('Aluno B')->not->toContain('999,00');
    $tela->assertDontSee('Aluno B')->assertDontSee(Dinheiro::formatar(99900));
});

it('formats compact money for chart labels', function () {
    expect(Dinheiro::compacto(85000))->toBe('R$ 850')->and(Dinheiro::compacto(160000))->toBe('R$ 1,6 mil')->and(Dinheiro::compacto(200000))->toBe('R$ 2 mil');
});

it('closes the day: totals by method, who registered, and navigation limited to today', function () {
    [$academia, $dono, $m] = academiaFin('Carla Souza');
    $c1 = cobFin($m, '2026-12-01', 10000, CobrancaStatus::Paga, '2026-12-14 09:30:00', FormaPagamento::Pix);
    $c1->forceFill(['registrada_por' => $dono->id])->save();
    cobFin($m, '2026-11-01', 5000, CobrancaStatus::Paga, '2026-12-14 17:00:00', FormaPagamento::Dinheiro);
    cobFin($m, '2026-10-01', 7000, CobrancaStatus::Paga, '2026-12-13 10:00:00', FormaPagamento::Pix);

    $tela = $this->actingAs($dono)->get(route('academia.caixa.index', [$academia, 'data' => '2026-12-14']))->assertOk();
    $tela->assertSee('R$ 150,00')->assertSee('Pix')->assertSee('Dinheiro')->assertSee('Carla Souza')->assertSee('09:30')->assertSee($dono->name)->assertSee('R$ 220,00');
    $tela->assertDontSee('R$ 70,00');

    $this->actingAs($dono)->get(route('academia.caixa.index', [$academia, 'data' => '2099-01-01']))->assertOk()->assertSee('Nenhum pagamento neste dia');
    $this->actingAs($dono)->get(route('academia.caixa.index', [$academia, 'data' => 'lixo']))->assertOk();
    $this->actingAs($dono)->get(route('academia.caixa.index', [$academia, 'data' => '2026-02-31']))->assertOk();
});

it('keeps the cash screen inside the academy', function () {
    [$a, $donoA] = academiaFin();
    [$b, , $mB] = academiaFin('Aluno B');
    cobFin($mB, '2026-12-01', 99900, CobrancaStatus::Paga, '2026-12-15 08:00:00', FormaPagamento::Pix);

    $this->actingAs($donoA)->get(route('academia.caixa.index', $a))->assertOk()->assertDontSee('Aluno B')->assertDontSee('R$ 999,00');
    $this->actingAs($donoA)->get(route('academia.caixa.index', $b))->assertNotFound();
});

it('shows a month calendar on the cash page with the days that had payments', function () {
    [$academia, $dono] = [Academia::factory()->create(), User::factory()->create()];
    $academia->usuarios()->attach($dono->id, ['papel' => 'dono']);

    $tela = $this->actingAs($dono)->get(route('academia.caixa.index', [$academia, 'data' => '2026-11-10']))->assertOk();
    $tela->assertSee('Novembro de 2026')->assertSee('Ir para a data')->assertSee('data=2026-10-01', false)->assertSee('data=2026-12-01', false);
    $this->get(route('academia.caixa.index', $academia))->assertOk()->assertSee([1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'][now()->month].' de '.now()->year);
});
