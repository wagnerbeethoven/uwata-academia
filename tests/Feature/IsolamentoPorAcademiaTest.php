<?php

use App\Enums\CicloPlano;
use App\Enums\MatriculaStatus;
use App\Models\Academia;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Support\Tenancy\Tenant;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/** @return array{0: Academia, 1: Academia} */
function duasAcademias(): array
{
    $a = Academia::factory()->create();
    $b = Academia::factory()->create();
    foreach ([$a, $b] as $academia) {
        app(Tenant::class)->executarSemEscopo(function () use ($academia): void {
            Filial::factory()->create(['academia_id' => $academia->id]);
            Plano::factory()->create(['academia_id' => $academia->id]);
        });
    }

    return [$a, $b];
}

it('returns nothing when no academia is set (fails closed)', function () {
    duasAcademias();

    expect(Filial::query()->count())->toBe(0)
        ->and(Plano::query()->count())->toBe(0)
        ->and(Matricula::query()->count())->toBe(0);
});

it('shows only the rows of the current academia', function () {
    [$a, $b] = duasAcademias();

    app(Tenant::class)->definir($a->id);
    expect(Filial::query()->pluck('academia_id')->unique()->all())->toBe([$a->id])
        ->and(Plano::query()->count())->toBe(1);

    app(Tenant::class)->definir($b->id);
    expect(Plano::query()->pluck('academia_id')->unique()->all())->toBe([$b->id]);
});

it('does not find a row of another academia by id (forged URL)', function () {
    [$a, $b] = duasAcademias();
    $planoDeB = app(Tenant::class)->executarSemEscopo(fn () => Plano::query()->where('academia_id', $b->id)->firstOrFail());

    app(Tenant::class)->definir($a->id);

    expect(Plano::query()->find($planoDeB->id))->toBeNull()
        ->and(fn () => Plano::query()->findOrFail($planoDeB->id))->toThrow(ModelNotFoundException::class);
});

it('fills academia_id from the tenant on create', function () {
    [$a] = duasAcademias();
    app(Tenant::class)->definir($a->id);

    $plano = Plano::query()->create(['nome' => 'Anual', 'preco_centavos' => 99900, 'ciclo' => CicloPlano::Anual, 'status' => 'ativo']);

    expect($plano->academia_id)->toBe($a->id);
});

it('keeps money as integer cents and derives the due date from the cycle', function () {
    [$a] = duasAcademias();
    app(Tenant::class)->definir($a->id);
    $plano = Plano::query()->create(['nome' => 'Trimestral', 'preco_centavos' => 34990, 'ciclo' => CicloPlano::Trimestral, 'status' => 'ativo']);

    expect($plano->fresh()->preco_centavos)->toBeInt()->toBe(34990)
        ->and($plano->ciclo->meses())->toBe(3);
});

it('allows one matricula per student and plan while it holds the slot', function () {
    [$a] = duasAcademias();
    $tenant = app(Tenant::class);
    $tenant->definir($a->id);
    $plano = Plano::query()->firstOrFail();
    $filial = Filial::query()->firstOrFail();
    $dados = ['plano_id' => $plano->id, 'filial_id' => $filial->id, 'uwata_user_id' => 77, 'inicio' => now()->toDateString(), 'preco_centavos' => $plano->preco_centavos];

    $primeira = Matricula::query()->create($dados + ['status' => MatriculaStatus::Ativa]);

    expect(fn () => Matricula::query()->create($dados + ['status' => MatriculaStatus::Pendente]))->toThrow(QueryException::class);

    $primeira->update(['status' => MatriculaStatus::Cancelada]);
    expect($primeira->fresh()->vaga_key)->toBeNull();

    Matricula::query()->create($dados + ['status' => MatriculaStatus::Ativa]);
    expect(Matricula::query()->count())->toBe(2);
});

it('refuses a matricula whose plan belongs to another academia', function () {
    [$a, $b] = duasAcademias();
    $tenant = app(Tenant::class);
    $planoDeB = $tenant->executarSemEscopo(fn () => Plano::query()->where('academia_id', $b->id)->firstOrFail());
    $tenant->definir($a->id);
    $filial = Filial::query()->firstOrFail();

    expect(fn () => Matricula::query()->create([
        'plano_id' => $planoDeB->id, 'filial_id' => $filial->id, 'uwata_user_id' => 5,
        'status' => MatriculaStatus::Ativa, 'inicio' => now()->toDateString(), 'preco_centavos' => 1000,
    ]))->toThrow(DomainException::class);
});

it('is not deleted along with an academia that still has financial history', function () {
    [$a] = duasAcademias();

    expect(fn () => DB::table('academias')->where('id', $a->id)->delete())->toThrow(QueryException::class);
});
