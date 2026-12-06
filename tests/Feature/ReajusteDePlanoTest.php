<?php

use App\Enums\CobrancaStatus;
use App\Enums\MatriculaStatus;
use App\Models\Academia;
use App\Models\AuditoriaEvento;
use App\Models\Cobranca;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\User;
use App\Services\ReajustarPlano;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function reajusteDe(string $papel = 'dono'): array
{
    $semEscopo = fn (callable $c) => app(Tenant::class)->executarSemEscopo($c);
    $academia = Academia::factory()->create();
    $pessoa = User::factory()->create();
    $academia->usuarios()->attach($pessoa->id, ['papel' => $papel]);
    $plano = $semEscopo(fn () => Plano::factory()->create(['academia_id' => $academia->id, 'preco_centavos' => 10000]));
    $filial = $semEscopo(fn () => Filial::factory()->create(['academia_id' => $academia->id]));
    $matricula = fn (int $preco, MatriculaStatus $status = MatriculaStatus::Ativa, ?Plano $p = null) => $semEscopo(fn () => Matricula::factory()->create([
        'academia_id' => $academia->id, 'plano_id' => ($p ?? $plano)->id, 'filial_id' => $filial->id, 'preco_centavos' => $preco, 'status' => $status,
    ]));

    return [$academia, $pessoa, $plano, $matricula, $semEscopo];
}

it('parses percentages in hundredths and refuses nonsense', function (?string $texto, ?int $esperado) {
    expect(ReajustarPlano::percentualParaCentesimos($texto))->toBe($esperado);
})->with([
    ['5', 500], ['5,5', 550], ['-3.25', -325], ['4%', 400], ['100', 10000], ['101', null],
    ['-51', null], ['-50', -5000], ['0', null], ['abc', null], ['', null], [null, null],
]);

it('rounds to the cent and never reaches zero', function () {
    expect(ReajustarPlano::reajustar(10000, 500))->toBe(10500)
        ->and(ReajustarPlano::reajustar(9999, 550))->toBe(10549)
        ->and(ReajustarPlano::reajustar(1, -5000))->toBe(1);
});

it('previews the impact without touching anything', function () {
    [$academia, $pessoa, $plano, $nova] = reajusteDe();
    $nova(10000);
    $nova(8000, MatriculaStatus::Suspensa);
    $nova(9000, MatriculaStatus::Cancelada);

    $this->actingAs($pessoa)->get(route('academia.planos.reajuste.edit', ['academia' => $academia, 'plano' => $plano, 'percentual' => '10']))
        ->assertOk()->assertSee('2 matrículas')->assertSee('R$ 180,00')->assertSee('R$ 198,00')->assertSee('mais R$ 18,00');
    expect(Matricula::query()->sum('preco_centavos'))->toBe(27000);
});

it('applies to running enrollments only and leaves issued charges alone', function () {
    [$academia, $pessoa, $plano, $nova, $semEscopo] = reajusteDe();
    $ativa = $nova(10000);
    $cancelada = $nova(10000, MatriculaStatus::Cancelada);
    $outroPlano = $semEscopo(fn () => Plano::factory()->create(['academia_id' => $academia->id]));
    $deOutro = $nova(10000, MatriculaStatus::Ativa, $outroPlano);
    $cobranca = $semEscopo(fn () => Cobranca::factory()->create(['academia_id' => $academia->id, 'matricula_id' => $ativa->id, 'status' => CobrancaStatus::Pendente, 'valor_centavos' => 10000]));

    $this->actingAs($pessoa)->put(route('academia.planos.reajuste.update', [$academia, $plano]), ['percentual' => '5', 'atualizar_plano' => '1'])
        ->assertRedirect(route('academia.planos.index', $academia))->assertSessionHas('status');

    expect($ativa->fresh()->preco_centavos)->toBe(10500)
        ->and($cancelada->fresh()->preco_centavos)->toBe(10000)
        ->and($deOutro->fresh()->preco_centavos)->toBe(10000)
        ->and($cobranca->fresh()->valor_centavos)->toBe(10000)
        ->and($plano->fresh()->preco_centavos)->toBe(10500);
    expect(AuditoriaEvento::query()->where('acao', 'plano.reajustado')->count())->toBe(1);
});

it('can leave the plan price alone and refuses an invalid percentage', function () {
    [$academia, $pessoa, $plano, $nova] = reajusteDe();
    $ativa = $nova(10000);

    $this->actingAs($pessoa)->put(route('academia.planos.reajuste.update', [$academia, $plano]), ['percentual' => '5'])->assertRedirect();
    expect($ativa->fresh()->preco_centavos)->toBe(10500)->and($plano->fresh()->preco_centavos)->toBe(10000);

    $this->put(route('academia.planos.reajuste.update', [$academia, $plano]), ['percentual' => '500'])->assertSessionHasErrors('percentual');
    expect($ativa->fresh()->preco_centavos)->toBe(10500);
});

it('keeps the readjustment away from reception and from other academies', function () {
    [$academia, $recepcao, $plano] = reajusteDe('recepcao');
    [, $intruso] = reajusteDe();

    $this->actingAs($recepcao)->get(route('academia.planos.reajuste.edit', [$academia, $plano]))->assertForbidden();
    $this->put(route('academia.planos.reajuste.update', [$academia, $plano]), ['percentual' => '5'])->assertForbidden();
    $this->actingAs($intruso)->get(route('academia.planos.reajuste.edit', [$academia, $plano]))->assertNotFound();
});
