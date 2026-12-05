<?php

use App\Enums\CicloPlano;
use App\Enums\CobrancaStatus;
use App\Enums\FormaPagamento;
use App\Enums\MatriculaStatus;
use App\Models\Academia;
use App\Models\AuditoriaEvento;
use App\Models\Cobranca;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\User;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(fn () => config(['services.uwata.url' => 'https://uwata.test', 'services.uwata.token' => 't']));
afterEach(fn () => Carbon::setTestNow());

function donoCob(): array
{
    $academia = Academia::factory()->create();
    $dono = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($dono->id, ['papel' => 'dono']);

    return [$academia, $dono];
}

function semEscopoCob(callable $callback): mixed
{
    return app(Tenant::class)->executarSemEscopo($callback);
}

/** @return array{0: Matricula, 1: Filial} matrícula ativa, ciclo mensal, a R$ 100,00 */
function matriculaCob(Academia $academia, array $atributos = []): array
{
    return semEscopoCob(function () use ($academia, $atributos) {
        $filial = Filial::factory()->create(['academia_id' => $academia->id]);
        $plano = Plano::factory()->create(['academia_id' => $academia->id, 'ciclo' => CicloPlano::Mensal, 'preco_centavos' => 10000]);
        $matricula = Matricula::factory()->create($atributos + [
            'academia_id' => $academia->id, 'filial_id' => $filial->id, 'plano_id' => $plano->id,
            'aluno_nome' => 'Bia Aluna', 'preco_centavos' => 10000, 'inicio' => now()->subDays(20)->toDateString(), 'fim' => now()->addDays(10)->toDateString(),
        ]);

        return [$matricula, $filial];
    });
}

function cobrancaCob(Matricula $matricula, array $atributos = []): Cobranca
{
    return semEscopoCob(fn () => Cobranca::query()->create($atributos + [
        'academia_id' => $matricula->academia_id, 'matricula_id' => $matricula->id, 'competencia' => $matricula->inicio->toDateString(),
        'valor_centavos' => 10000, 'vencimento' => $matricula->inicio->toDateString(), 'status' => CobrancaStatus::Pendente,
    ]));
}

it('creates the first cobranca with the matricula, at the price and due date of its start', function () {
    [$academia, $dono] = donoCob();
    Http::fake(['uwata.test/*' => Http::response(['usuario' => ['id' => 500, 'nome' => 'Bia Aluna', 'email' => 'bia@x.com', 'email_verificado' => true, 'papeis' => ['student'], 'ativo' => true]])]);
    $plano = semEscopoCob(fn () => Plano::factory()->create(['academia_id' => $academia->id, 'preco_centavos' => 12990, 'ciclo' => CicloPlano::Trimestral]));
    $filial = semEscopoCob(fn () => Filial::factory()->create(['academia_id' => $academia->id]));

    $this->actingAs($dono)->post(route('academia.matriculas.store', $academia), ['email_aluno' => 'bia@x.com', 'plano_id' => $plano->id, 'filial_id' => $filial->id, 'inicio' => '2026-02-10'])->assertRedirect();

    $c = semEscopoCob(fn () => Cobranca::query()->firstOrFail());
    expect($c->valor_centavos)->toBe(12990)->and($c->status)->toBe(CobrancaStatus::Pendente)
        ->and($c->vencimento->toDateString())->toBe('2026-02-10')->and($c->competencia->toDateString())->toBe('2026-02-10')
        ->and(AuditoriaEvento::query()->where('acao', 'cobranca.criada')->count())->toBe(1);
});

it('registers a payment with its method and audits it', function (FormaPagamento $forma) {
    [$academia, $dono] = donoCob();
    [$matricula] = matriculaCob($academia);
    $c = cobrancaCob($matricula);

    $this->actingAs($dono)->post(route('academia.cobrancas.pagar', [$academia, $c]), ['forma' => $forma->value])->assertRedirect();

    $c = semEscopoCob(fn () => $c->fresh());
    expect($c->status)->toBe(CobrancaStatus::Paga)->and($c->forma_pagamento)->toBe($forma)->and($c->pago_em)->not->toBeNull()->and($c->registrada_por)->toBe($dono->id)
        ->and(AuditoriaEvento::query()->where('acao', 'cobranca.paga')->count())->toBe(1);
})->with(FormaPagamento::cases());

it('refuses to pay twice, to pay a canceled one, or to use an unknown method', function () {
    [$academia, $dono] = donoCob();
    [$matricula] = matriculaCob($academia);
    $c = cobrancaCob($matricula);
    $url = route('academia.cobrancas.pagar', [$academia, $c]);

    $this->actingAs($dono)->post($url, ['forma' => 'cheque'])->assertSessionHasErrors('forma');
    $this->actingAs($dono)->post($url, [])->assertSessionHasErrors('forma');
    $this->actingAs($dono)->post($url, ['forma' => 'pix'])->assertRedirect();
    $this->actingAs($dono)->post($url, ['forma' => 'pix'])->assertSessionHasErrors('cobranca');

    $outra = cobrancaCob($matricula, ['competencia' => now()->addMonth()->toDateString(), 'status' => CobrancaStatus::Cancelada]);
    $this->actingAs($dono)->post(route('academia.cobrancas.pagar', [$academia, $outra]), ['forma' => 'pix'])->assertSessionHasErrors('cobranca');
});

it('cancels only a pending cobranca', function () {
    [$academia, $dono] = donoCob();
    [$matricula] = matriculaCob($academia);
    $c = cobrancaCob($matricula);

    $this->actingAs($dono)->post(route('academia.cobrancas.cancelar', [$academia, $c]))->assertRedirect();
    $this->actingAs($dono)->post(route('academia.cobrancas.cancelar', [$academia, $c]))->assertSessionHasErrors('cobranca');

    expect(semEscopoCob(fn () => $c->fresh()->status))->toBe(CobrancaStatus::Cancelada);
});

it('counts a cobranca as late only after its due date', function () {
    [$academia] = donoCob();
    [$matricula] = matriculaCob($academia);
    Carbon::setTestNow('2026-03-10 12:00:00');
    $hoje = cobrancaCob($matricula, ['vencimento' => '2026-03-10', 'competencia' => '2026-03-10']);
    $ontem = cobrancaCob($matricula, ['vencimento' => '2026-03-09', 'competencia' => '2026-03-09']);
    $paga = cobrancaCob($matricula, ['vencimento' => '2026-03-01', 'competencia' => '2026-03-01', 'status' => CobrancaStatus::Paga]);

    expect($hoje->emAtraso())->toBeFalse()->and($ontem->emAtraso())->toBeTrue()->and($paga->emAtraso())->toBeFalse();
    expect(semEscopoCob(fn () => Cobranca::query()->emAtraso()->pluck('id')->all()))->toBe([$ontem->id]);
    expect(semEscopoCob(fn () => $matricula->emAtraso()))->toBeTrue();
});

it('filters the list and shows the late warning', function () {
    [$academia, $dono] = donoCob();
    [$matricula] = matriculaCob($academia, ['aluno_nome' => 'Aluna Atrasada']);
    cobrancaCob($matricula, ['vencimento' => now()->subDays(5)->toDateString(), 'competencia' => now()->subDays(5)->toDateString()]);
    [$outra] = matriculaCob($academia, ['aluno_nome' => 'Aluna Em Dia']);
    cobrancaCob($outra, ['vencimento' => now()->addDays(5)->toDateString(), 'competencia' => now()->addDays(5)->toDateString()]);

    $this->actingAs($dono)->get(route('academia.cobrancas.index', $academia))->assertOk()->assertSee('Em atraso')->assertSee('1 cobrança')->assertSee('Aluna Atrasada')->assertSee('Aluna Em Dia');
    $this->actingAs($dono)->get(route('academia.cobrancas.index', [$academia, 'situacao' => 'atraso']))->assertSee('Aluna Atrasada')->assertDontSee('Aluna Em Dia');
    $this->actingAs($dono)->get(route('academia.cobrancas.index', [$academia, 'situacao' => 'pagas']))->assertSee('Nenhuma cobrança nesta lista');
    $this->actingAs($dono)->get(route('academia.cobrancas.index', [$academia, 'situacao' => 'lixo']))->assertOk();
});

it('shows the late badge on the matriculas list', function () {
    [$academia, $dono] = donoCob();
    [$matricula] = matriculaCob($academia);
    cobrancaCob($matricula, ['vencimento' => now()->subDay()->toDateString()]);

    $this->actingAs($dono)->get(route('academia.matriculas.index', $academia))->assertSee('Em atraso');
});

it('renews inside the window, extends the end by one cycle and charges the matricula price', function () {
    [$academia, $dono] = donoCob();
    [$matricula] = matriculaCob($academia);
    $fimAntes = $matricula->fim->toDateString();

    $this->actingAs($dono)->post(route('academia.matriculas.renovar', [$academia, $matricula]))->assertRedirect();

    $m = semEscopoCob(fn () => $matricula->fresh());
    $c = semEscopoCob(fn () => Cobranca::query()->firstOrFail());
    expect($c->competencia->toDateString())->toBe($fimAntes)->and($c->vencimento->toDateString())->toBe($fimAntes)->and($c->valor_centavos)->toBe(10000)
        ->and($m->fim->toDateString())->toBe(Carbon::parse($fimAntes)->addMonthNoOverflow()->toDateString())
        ->and(AuditoriaEvento::query()->where('acao', 'matricula.renovada')->count())->toBe(1);
});

it('refuses to renew too early, a matricula that is not active, or twice in a row', function () {
    [$academia, $dono] = donoCob();
    [$cedo] = matriculaCob($academia, ['fim' => now()->addDays(90)->toDateString()]);
    [$suspensa] = matriculaCob($academia, ['status' => MatriculaStatus::Suspensa]);
    [$normal] = matriculaCob($academia);

    $this->actingAs($dono)->post(route('academia.matriculas.renovar', [$academia, $cedo]))->assertSessionHasErrors('matricula');
    $this->actingAs($dono)->post(route('academia.matriculas.renovar', [$academia, $suspensa]))->assertSessionHasErrors('matricula');
    $this->actingAs($dono)->post(route('academia.matriculas.renovar', [$academia, $normal]))->assertRedirect();
    $this->actingAs($dono)->post(route('academia.matriculas.renovar', [$academia, $normal]))->assertSessionHasErrors('matricula');

    expect(semEscopoCob(fn () => Cobranca::query()->count()))->toBe(1);
});

it('cancels the pending cobrancas when the matricula is canceled and keeps the paid ones', function () {
    [$academia, $dono] = donoCob();
    [$matricula] = matriculaCob($academia);
    $paga = cobrancaCob($matricula, ['competencia' => now()->subMonths(2)->toDateString(), 'status' => CobrancaStatus::Paga]);
    $pendente = cobrancaCob($matricula);

    $this->actingAs($dono)->post(route('academia.matriculas.cancelar', [$academia, $matricula]))->assertRedirect();

    expect(semEscopoCob(fn () => $pendente->fresh()->status))->toBe(CobrancaStatus::Cancelada)->and(semEscopoCob(fn () => $paga->fresh()->status))->toBe(CobrancaStatus::Paga);
});

it('does not block the entry of a student in arrears, but warns the reception', function () {
    [$academia, $dono] = donoCob();
    [$matricula, $filial] = matriculaCob($academia);
    cobrancaCob($matricula, ['vencimento' => now()->subDays(3)->toDateString()]);

    $this->actingAs($dono)->post(route('academia.presencas.store', $academia), ['matricula_id' => $matricula->id, 'filial_id' => $filial->id])
        ->assertRedirect()->assertSessionHas('status', 'Entrada registrada. Atenção: mensalidade em atraso.');
});

it('blocks guests, non-members and forged cobranca ids', function () {
    [$academia, $dono] = donoCob();
    [$outra] = donoCob();
    [$minhaMat] = matriculaCob($academia);
    [$alheiaMat] = matriculaCob($outra);
    $alheia = cobrancaCob($alheiaMat);
    $intruso = User::factory()->create(['password' => null]);

    $this->get(route('academia.cobrancas.index', $academia))->assertRedirect(route('login'));
    $this->actingAs($intruso)->get(route('academia.cobrancas.index', $academia))->assertNotFound();
    $this->actingAs($intruso)->post(route('academia.matriculas.renovar', [$academia, $minhaMat]))->assertNotFound();
    $this->actingAs($dono)->post(route('academia.cobrancas.pagar', [$academia, $alheia]), ['forma' => 'pix'])->assertNotFound();
    $this->actingAs($dono)->post(route('academia.cobrancas.cancelar', [$academia, $alheia]))->assertNotFound();
    $this->actingAs($dono)->post(route('academia.matriculas.renovar', [$academia, $alheiaMat]))->assertNotFound();
    expect(semEscopoCob(fn () => $alheia->fresh()->status))->toBe(CobrancaStatus::Pendente);
});
