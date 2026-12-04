<?php

use App\Enums\CicloPlano;
use App\Enums\MatriculaStatus;
use App\Enums\PlanoStatus;
use App\Models\Academia;
use App\Models\AuditoriaEvento;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\User;
use App\Support\Dinheiro;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.uwata.url' => 'https://uwata.test', 'services.uwata.token' => 't']);
});

/** @return array{0: Academia, 1: User} academia com um dono */
function academiaComDono(string $papel = 'dono'): array
{
    $academia = Academia::factory()->create();
    $dono = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($dono->id, ['papel' => $papel]);

    return [$academia, $dono];
}

function semEscopo(callable $callback): mixed
{
    return app(Tenant::class)->executarSemEscopo($callback);
}

function criarNaAcademia(Academia $academia, string $classe, array $atributos = []): mixed
{
    if ($classe === Matricula::class) {
        $atributos += ['plano_id' => criarNaAcademia($academia, Plano::class)->id, 'filial_id' => criarNaAcademia($academia, Filial::class)->id];
    }

    return semEscopo(fn () => $classe::factory()->create(['academia_id' => $academia->id] + $atributos));
}

function alunoDoUwata(int $id = 500, array $papeis = ['student'], bool $ativo = true): void
{
    Http::fake(['uwata.test/*' => Http::response(['usuario' => ['id' => $id, 'nome' => 'Bia Aluna', 'email' => 'bia@exemplo.com', 'email_verificado' => true, 'papeis' => $papeis, 'ativo' => $ativo]])]);
}

// --- Acesso à área ---

it('sends guests to the login', function () {
    [$academia] = academiaComDono();

    $this->get(route('academia.matriculas.index', $academia))->assertRedirect(route('login'));
});

it('lets owners and managers in, and shows nothing of another academia', function (string $papel) {
    [$academia, $membro] = academiaComDono($papel);
    [$outra] = academiaComDono();
    criarNaAcademia($outra, Filial::class, ['nome' => 'Filial Secreta']);
    criarNaAcademia($academia, Filial::class, ['nome' => 'Filial Minha']);

    $this->actingAs($membro)->get(route('academia.filiais.index', $academia))->assertOk()->assertSee('Filial Minha')->assertDontSee('Filial Secreta');
})->with(['dono', 'gestor']);

it('answers 404 to a user who is not a member, without confirming the academia exists', function () {
    [$academia] = academiaComDono();
    $intruso = User::factory()->create(['password' => null]);
    [, $outroDono] = academiaComDono();

    foreach ([$intruso, $outroDono] as $quem) {
        $this->actingAs($quem)->get(route('academia.matriculas.index', $academia))->assertNotFound();
        $this->actingAs($quem)->get(route('academia.planos.create', $academia))->assertNotFound();
        $this->actingAs($quem)->post(route('academia.filiais.store', $academia), ['nome' => 'X'])->assertNotFound();
    }
    $this->actingAs($intruso)->get('/academia/nao-existe/matriculas')->assertNotFound();
    expect(semEscopo(fn () => Filial::query()->count()))->toBe(0);
});

it('blocks members of a suspended academia but lets the Uwata staff in', function () {
    [$academia, $dono] = academiaComDono();
    $academia->update(['status' => 'suspensa']);
    $equipe = User::factory()->create(['is_super_admin' => true, 'password' => null]);

    $this->actingAs($dono)->get(route('academia.matriculas.index', $academia))->assertForbidden();
    $this->actingAs($equipe)->get(route('academia.matriculas.index', $academia))->assertOk();
});

// --- Filiais ---

it('creates, edits and deactivates a filial, auditing each step', function () {
    [$academia, $dono] = academiaComDono();

    $this->actingAs($dono)->post(route('academia.filiais.store', $academia), ['nome' => 'Centro', 'endereco' => 'Rua A, 10'])->assertRedirect(route('academia.filiais.index', $academia));
    $filial = semEscopo(fn () => Filial::query()->firstOrFail());
    expect($filial->academia_id)->toBe($academia->id)->and($filial->ativa)->toBeTrue();

    $this->actingAs($dono)->put(route('academia.filiais.update', [$academia, $filial]), ['nome' => 'Centro Novo'])->assertRedirect();
    $this->actingAs($dono)->post(route('academia.filiais.alternar', [$academia, $filial]))->assertRedirect();

    expect(semEscopo(fn () => $filial->fresh()))->nome->toBe('Centro Novo')->ativa->toBeFalse()
        ->and(AuditoriaEvento::query()->pluck('acao')->all())->toBe(['filial.criada', 'filial.atualizada', 'filial.desativada']);
});

it('validates the filial name', function () {
    [$academia, $dono] = academiaComDono();

    $this->actingAs($dono)->post(route('academia.filiais.store', $academia), ['nome' => ''])->assertSessionHasErrors('nome');
});

it('does not reach a filial of another academia by forged URL', function () {
    [$academia, $dono] = academiaComDono();
    [$outra] = academiaComDono();
    $alheia = criarNaAcademia($outra, Filial::class, ['nome' => 'Alheia']);

    $this->actingAs($dono)->get(route('academia.filiais.edit', [$academia, $alheia]))->assertNotFound();
    $this->actingAs($dono)->put(route('academia.filiais.update', [$academia, $alheia]), ['nome' => 'Invadida'])->assertNotFound();
    $this->actingAs($dono)->post(route('academia.filiais.alternar', [$academia, $alheia]))->assertNotFound();
    expect(semEscopo(fn () => $alheia->fresh()))->nome->toBe('Alheia')->ativa->toBeTrue();
});

// --- Planos ---

it('turns "129,90" into integer cents and creates the plano', function () {
    [$academia, $dono] = academiaComDono();

    $this->actingAs($dono)->post(route('academia.planos.store', $academia), ['nome' => 'Mensal', 'preco' => '129,90', 'ciclo' => 'mensal'])->assertRedirect();

    $plano = semEscopo(fn () => Plano::query()->firstOrFail());
    expect($plano->preco_centavos)->toBe(12990)->and($plano->ciclo)->toBe(CicloPlano::Mensal)->and($plano->status)->toBe(PlanoStatus::Ativo);
});

it('parses money without floats', function (?string $texto, ?int $centavos) {
    expect(Dinheiro::paraCentavos($texto))->toBe($centavos);
})->with([['129,90', 12990], ['129.9', 12990], ['0,05', 5], ['100', 10000], ['1.299,90', null], ['abc', null], ['-5', null], ['', null], [null, null]]);

it('rejects a missing, zero or invalid price and an unknown cycle', function (array $dados, string $campo) {
    [$academia, $dono] = academiaComDono();

    $this->actingAs($dono)->post(route('academia.planos.store', $academia), $dados + ['nome' => 'P', 'ciclo' => 'mensal'])->assertSessionHasErrors($campo);
    expect(semEscopo(fn () => Plano::query()->count()))->toBe(0);
})->with([
    'sem preço' => [[], 'preco_centavos'],
    'preço zero' => [['preco' => '0'], 'preco_centavos'],
    'preço inválido' => [['preco' => 'caro'], 'preco_centavos'],
    'ciclo desconhecido' => [['preco' => '10', 'ciclo' => 'quinzenal'], 'ciclo'],
]);

it('archives and reactivates a plano', function () {
    [$academia, $dono] = academiaComDono();
    $plano = criarNaAcademia($academia, Plano::class);

    $this->actingAs($dono)->post(route('academia.planos.alternar', [$academia, $plano]))->assertRedirect();
    expect(semEscopo(fn () => $plano->fresh()->status))->toBe(PlanoStatus::Arquivado);

    $this->actingAs($dono)->post(route('academia.planos.alternar', [$academia, $plano]))->assertRedirect();
    expect(semEscopo(fn () => $plano->fresh()->status))->toBe(PlanoStatus::Ativo);
});

it('does not reach a plano of another academia by forged URL', function () {
    [$academia, $dono] = academiaComDono();
    [$outra] = academiaComDono();
    $alheio = criarNaAcademia($outra, Plano::class, ['preco_centavos' => 5000]);

    $this->actingAs($dono)->get(route('academia.planos.edit', [$academia, $alheio]))->assertNotFound();
    $this->actingAs($dono)->put(route('academia.planos.update', [$academia, $alheio]), ['nome' => 'X', 'preco' => '1', 'ciclo' => 'anual'])->assertNotFound();
    $this->actingAs($dono)->post(route('academia.planos.alternar', [$academia, $alheio]))->assertNotFound();
    expect(semEscopo(fn () => $alheio->fresh()->preco_centavos))->toBe(5000);
});

// --- Matrículas ---

function dadosMatricula(Academia $academia, array $extra = []): array
{
    return $extra + [
        'email_aluno' => 'bia@exemplo.com',
        'plano_id' => criarNaAcademia($academia, Plano::class, ['preco_centavos' => 12990, 'ciclo' => CicloPlano::Trimestral])->id,
        'filial_id' => criarNaAcademia($academia, Filial::class)->id,
        'inicio' => '2026-01-31',
    ];
}

it('creates a matricula from an Uwata student, with price snapshot and due date from the cycle', function () {
    [$academia, $dono] = academiaComDono();
    alunoDoUwata(500);

    $this->actingAs($dono)->post(route('academia.matriculas.store', $academia), dadosMatricula($academia))->assertRedirect(route('academia.matriculas.index', $academia));

    $m = semEscopo(fn () => Matricula::query()->firstOrFail());
    expect($m->uwata_user_id)->toBe(500)->and($m->aluno_nome)->toBe('Bia Aluna')->and($m->status)->toBe(MatriculaStatus::Ativa)
        ->and($m->preco_centavos)->toBe(12990)
        ->and($m->inicio->toDateString())->toBe('2026-01-31')->and($m->fim->toDateString())->toBe('2026-04-30');
    expect(AuditoriaEvento::query()->where('acao', 'matricula.criada')->count())->toBe(1);
});

it('keeps the old price when the plano is repriced', function () {
    [$academia, $dono] = academiaComDono();
    alunoDoUwata();
    $dados = dadosMatricula($academia);
    $this->actingAs($dono)->post(route('academia.matriculas.store', $academia), $dados);
    $plano = semEscopo(fn () => Plano::query()->findOrFail($dados['plano_id']));

    $this->actingAs($dono)->put(route('academia.planos.update', [$academia, $plano]), ['nome' => $plano->nome, 'preco' => '199,90', 'ciclo' => 'trimestral'])->assertRedirect();

    expect(semEscopo(fn () => Plano::query()->find($plano->id)->preco_centavos))->toBe(19990)
        ->and(semEscopo(fn () => Matricula::query()->firstOrFail()->preco_centavos))->toBe(12990);
});

it('refuses an e-mail that is not an active Uwata student', function (array $papeis, bool $ativo) {
    [$academia, $dono] = academiaComDono();
    alunoDoUwata(papeis: $papeis, ativo: $ativo);

    $this->actingAs($dono)->post(route('academia.matriculas.store', $academia), dadosMatricula($academia))->assertSessionHasErrors('email_aluno');
    expect(semEscopo(fn () => Matricula::query()->count()))->toBe(0);
})->with(['só professor' => [['trainer'], true], 'inativo' => [['student'], false]]);

it('refuses an unknown e-mail and shows a friendly error when the Uwata is down', function () {
    [$academia, $dono] = academiaComDono();
    $dados = dadosMatricula($academia);

    Http::fake(['uwata.test/*' => Http::response([], 404)]);
    $this->actingAs($dono)->post(route('academia.matriculas.store', $academia), $dados)->assertSessionHasErrors('email_aluno');

    Http::fake(['uwata.test/*' => Http::response('boom', 500)]);
    $this->actingAs($dono)->post(route('academia.matriculas.store', $academia), $dados)->assertSessionHasErrors('email_aluno');
    expect(semEscopo(fn () => Matricula::query()->count()))->toBe(0);
});

it('does not enroll the same student twice in the same plan', function () {
    [$academia, $dono] = academiaComDono();
    alunoDoUwata();
    $dados = dadosMatricula($academia);

    $this->actingAs($dono)->post(route('academia.matriculas.store', $academia), $dados)->assertRedirect();
    $this->actingAs($dono)->post(route('academia.matriculas.store', $academia), $dados)->assertSessionHasErrors('email_aluno');

    expect(semEscopo(fn () => Matricula::query()->count()))->toBe(1);
});

it('refuses an archived plano and a deactivated filial', function () {
    [$academia, $dono] = academiaComDono();
    alunoDoUwata();
    $dados = dadosMatricula($academia);
    semEscopo(fn () => Plano::query()->whereKey($dados['plano_id'])->update(['status' => 'arquivado']));
    $this->actingAs($dono)->post(route('academia.matriculas.store', $academia), $dados)->assertSessionHasErrors('plano_id');

    $dados2 = dadosMatricula($academia);
    semEscopo(fn () => Filial::query()->whereKey($dados2['filial_id'])->update(['ativa' => false]));
    $this->actingAs($dono)->post(route('academia.matriculas.store', $academia), $dados2)->assertSessionHasErrors('filial_id');
    expect(semEscopo(fn () => Matricula::query()->count()))->toBe(0);
});

it('refuses a plano or filial id that belongs to another academia', function () {
    [$academia, $dono] = academiaComDono();
    [$outra] = academiaComDono();
    alunoDoUwata();
    $planoAlheio = criarNaAcademia($outra, Plano::class);
    $filialAlheia = criarNaAcademia($outra, Filial::class);

    $this->actingAs($dono)->post(route('academia.matriculas.store', $academia), dadosMatricula($academia, ['plano_id' => $planoAlheio->id]))->assertSessionHasErrors('plano_id');
    $this->actingAs($dono)->post(route('academia.matriculas.store', $academia), dadosMatricula($academia, ['filial_id' => $filialAlheia->id]))->assertSessionHasErrors('filial_id');
    expect(semEscopo(fn () => Matricula::query()->count()))->toBe(0);
});

it('suspends, reactivates and cancels, and blocks impossible transitions', function () {
    [$academia, $dono] = academiaComDono();
    $m = criarNaAcademia($academia, Matricula::class);

    $this->actingAs($dono)->post(route('academia.matriculas.suspender', [$academia, $m]))->assertRedirect();
    expect(semEscopo(fn () => $m->fresh()))->status->toBe(MatriculaStatus::Suspensa)->suspensa_em->not->toBeNull();

    $this->actingAs($dono)->post(route('academia.matriculas.reativar', [$academia, $m]))->assertRedirect();
    expect(semEscopo(fn () => $m->fresh()))->status->toBe(MatriculaStatus::Ativa)->suspensa_em->toBeNull();

    $this->actingAs($dono)->post(route('academia.matriculas.cancelar', [$academia, $m]))->assertRedirect();
    $this->actingAs($dono)->post(route('academia.matriculas.reativar', [$academia, $m]))->assertSessionHasErrors('status');
    $this->actingAs($dono)->post(route('academia.matriculas.suspender', [$academia, $m]))->assertSessionHasErrors('status');

    expect(semEscopo(fn () => $m->fresh()->status))->toBe(MatriculaStatus::Cancelada)
        ->and(AuditoriaEvento::query()->pluck('acao')->all())->toBe(['matricula.suspensa', 'matricula.ativa', 'matricula.cancelada']);
});

it('frees the slot of a canceled matricula so the student can enroll again', function () {
    [$academia, $dono] = academiaComDono();
    alunoDoUwata();
    $dados = dadosMatricula($academia);
    $this->actingAs($dono)->post(route('academia.matriculas.store', $academia), $dados);
    $primeira = semEscopo(fn () => Matricula::query()->firstOrFail());

    $this->actingAs($dono)->post(route('academia.matriculas.cancelar', [$academia, $primeira]));
    $this->actingAs($dono)->post(route('academia.matriculas.store', $academia), $dados)->assertRedirect();

    expect(semEscopo(fn () => Matricula::query()->count()))->toBe(2);
});

it('does not reach a matricula of another academia by forged URL', function () {
    [$academia, $dono] = academiaComDono();
    [$outra] = academiaComDono();
    $alheia = criarNaAcademia($outra, Matricula::class);

    foreach (['suspender', 'reativar', 'cancelar'] as $acao) {
        $this->actingAs($dono)->post(route("academia.matriculas.{$acao}", [$academia, $alheia]))->assertNotFound();
    }
    expect(semEscopo(fn () => $alheia->fresh()->status))->toBe(MatriculaStatus::Ativa);
});

it('lists only the matriculas of the academia', function () {
    [$academia, $dono] = academiaComDono();
    [$outra] = academiaComDono();
    criarNaAcademia($academia, Matricula::class, ['aluno_nome' => 'Aluna Daqui']);
    criarNaAcademia($outra, Matricula::class, ['aluno_nome' => 'Aluna De Fora']);

    $this->actingAs($dono)->get(route('academia.matriculas.index', $academia))->assertOk()->assertSee('Aluna Daqui')->assertDontSee('Aluna De Fora');
});

it('renders the form screens', function () {
    [$academia, $dono] = academiaComDono();
    $plano = criarNaAcademia($academia, Plano::class);
    $filial = criarNaAcademia($academia, Filial::class);

    $this->actingAs($dono)->get(route('academia.filiais.create', $academia))->assertOk()->assertSee('Nova filial');
    $this->actingAs($dono)->get(route('academia.filiais.edit', [$academia, $filial]))->assertOk()->assertSee('Editar filial');
    $this->actingAs($dono)->get(route('academia.planos.create', $academia))->assertOk()->assertSee('Novo plano');
    $this->actingAs($dono)->get(route('academia.planos.edit', [$academia, $plano]))->assertOk()->assertSee('Editar plano');
    $this->actingAs($dono)->get(route('academia.matriculas.create', $academia))->assertOk()->assertSee('Nova matrícula');
});

it('does not leak the tenant between requests', function () {
    [$a, $donoA] = academiaComDono();
    [$b, $donoB] = academiaComDono();
    criarNaAcademia($a, Filial::class, ['nome' => 'Da A']);
    criarNaAcademia($b, Filial::class, ['nome' => 'Da B']);

    $this->actingAs($donoA)->get(route('academia.filiais.index', $a))->assertSee('Da A')->assertDontSee('Da B');
    $this->actingAs($donoB)->get(route('academia.filiais.index', $b))->assertSee('Da B')->assertDontSee('Da A');
});
