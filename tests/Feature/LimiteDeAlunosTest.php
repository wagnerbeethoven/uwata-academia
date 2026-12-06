<?php

use App\Enums\MatriculaStatus;
use App\Models\Academia;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\Professor;
use App\Models\User;
use App\Services\GerirMatricula;
use App\Services\LimiteDeAlunos;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function academiaComAlunos(int $alunos, int $professores): Academia
{
    $academia = Academia::factory()->create();
    app(Tenant::class)->definir($academia->id);
    $filial = Filial::factory()->create(['academia_id' => $academia->id]);
    $plano = Plano::factory()->create(['academia_id' => $academia->id]);
    Professor::factory()->count($professores)->create(['academia_id' => $academia->id, 'ativo' => true]);
    $linhas = [];
    for ($i = 1; $i <= $alunos; $i++) {
        $linhas[] = ['academia_id' => $academia->id, 'filial_id' => $filial->id, 'plano_id' => $plano->id, 'uwata_user_id' => $i, 'status' => 'ativa', 'inicio' => now()->toDateString(), 'preco_centavos' => 1000, 'created_at' => now(), 'updated_at' => now()];
    }
    foreach (array_chunk($linhas, 50) as $lote) {
        Matricula::query()->insert($lote);
    }

    return $academia;
}

afterEach(fn () => app(Tenant::class)->limpar());

it('allows up to 100 students per active professor and then blocks a new one', function () {
    academiaComAlunos(100, 1);
    $limite = app(LimiteDeAlunos::class);

    expect($limite->limite())->toBe(100)->and($limite->alunosAtivos())->toBe(100);
    expect(fn () => $limite->verificar(9999, 'email_aluno'))->toThrow(ValidationException::class, 'limite de 100 alunos');
    $limite->verificar(1, 'email_aluno');
});

it('raises the limit with each active professor and lets an empty academia start', function () {
    academiaComAlunos(100, 2);
    expect(app(LimiteDeAlunos::class)->limite())->toBe(200);
    app(LimiteDeAlunos::class)->verificar(9999, 'email_aluno');

    app(Tenant::class)->limpar();
    academiaComAlunos(0, 0);
    expect(app(LimiteDeAlunos::class)->limite())->toBe(100);
});

it('blocks reactivating a suspended enrollment of a student who would exceed the limit', function () {
    academiaComAlunos(100, 1);
    $filial = Filial::query()->firstOrFail();
    $suspensa = Matricula::factory()->create([
        'academia_id' => $filial->academia_id, 'filial_id' => $filial->id, 'plano_id' => Plano::query()->firstOrFail()->id,
        'uwata_user_id' => 5000, 'status' => MatriculaStatus::Suspensa, 'suspensa_em' => now(),
    ]);
    $ator = User::factory()->create();

    expect(fn () => app(GerirMatricula::class)->mudarPara($ator, $suspensa, MatriculaStatus::Ativa))->toThrow(ValidationException::class);
    expect($suspensa->fresh()->status)->toBe(MatriculaStatus::Suspensa);
});

it('shows the capacity on the panel and warns at the limit', function () {
    $academia = academiaComAlunos(100, 1);
    app(Tenant::class)->limpar();
    $dono = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($dono->id, ['papel' => 'dono']);

    $this->actingAs($dono)->get(route('academia.painel.index', $academia))->assertOk()->assertSee('100 de 100')->assertSee('chegou ao limite de 100 alunos ativos');
});
