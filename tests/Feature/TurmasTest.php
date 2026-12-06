<?php

use App\Enums\MatriculaStatus;
use App\Models\Academia;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\Turma;
use App\Models\TurmaInscricao;
use App\Models\User;
use App\Services\GerirTurma;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function semEscopoTurma(callable $c): mixed
{
    return app(Tenant::class)->executarSemEscopo($c);
}

/** @return array{0: Academia, 1: User, 2: Turma} */
function cenarioDeTurma(string $papel = 'dono', int $capacidade = 2): array
{
    $academia = Academia::factory()->create();
    $pessoa = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($pessoa->id, ['papel' => $papel]);
    $filial = semEscopoTurma(fn () => Filial::factory()->create(['academia_id' => $academia->id]));
    $turma = semEscopoTurma(fn () => Turma::factory()->create(['academia_id' => $academia->id, 'filial_id' => $filial->id, 'capacidade' => $capacidade]));

    return [$academia, $pessoa, $turma];
}

function alunoDe(Academia $academia, string $nome, MatriculaStatus $status = MatriculaStatus::Ativa): Matricula
{
    return semEscopoTurma(fn () => Matricula::factory()->create([
        'academia_id' => $academia->id, 'aluno_nome' => $nome, 'status' => $status, 'telefone' => '11912345678',
        'plano_id' => Plano::factory()->create(['academia_id' => $academia->id]), 'filial_id' => Filial::factory()->create(['academia_id' => $academia->id]),
    ]));
}

it('lets the owner create a class and validates the hours and the branch', function () {
    [$academia, $dono, $turma] = cenarioDeTurma();
    [$outra] = cenarioDeTurma();
    $filialAlheia = semEscopoTurma(fn () => Filial::factory()->create(['academia_id' => $outra->id]));

    $dados = ['nome' => 'Yoga', 'filial_id' => $turma->filial_id, 'dia_semana' => 3, 'inicio' => '18:00', 'fim' => '19:00', 'capacidade' => 15];
    $this->actingAs($dono)->post(route('academia.turmas.store', $academia), $dados)->assertRedirect();
    expect(semEscopoTurma(fn () => Turma::query()->where('nome', 'Yoga')->exists()))->toBeTrue();

    $this->post(route('academia.turmas.store', $academia), ['fim' => '17:00'] + $dados)->assertSessionHasErrors('fim');
    $this->post(route('academia.turmas.store', $academia), ['capacidade' => 0] + $dados)->assertSessionHasErrors('capacidade');
    $this->post(route('academia.turmas.store', $academia), ['filial_id' => $filialAlheia->id] + $dados)->assertSessionHasErrors('filial_id');
});

it('fills the seats and then sends people to the waiting list in order', function () {
    [$academia, $dono, $turma] = cenarioDeTurma();
    foreach (['Ana', 'Beto', 'Caio', 'Duda'] as $nome) {
        $this->actingAs($dono)->post(route('academia.turmas.inscrever', [$academia, $turma]), ['matricula_id' => alunoDe($academia, $nome)->id])->assertRedirect();
    }

    $situacoes = semEscopoTurma(fn () => TurmaInscricao::query()->orderBy('id')->pluck('situacao')->all());
    expect($situacoes)->toBe(['confirmada', 'confirmada', 'espera', 'espera']);
    $this->get(route('academia.turmas.show', [$academia, $turma]))->assertOk()->assertSee('Confirmados (2)')->assertSee('Lista de espera (2)')->assertSee('1º · Caio');
});

it('confirms the first in line when someone leaves, and offers the WhatsApp notice', function () {
    [$academia, $dono, $turma] = cenarioDeTurma(capacidade: 1);
    $ana = alunoDe($academia, 'Ana');
    $beto = alunoDe($academia, 'Beto');
    $caio = alunoDe($academia, 'Caio');
    $gerir = app(GerirTurma::class);
    $inscricoes = semEscopoTurma(fn () => collect([$ana, $beto, $caio])->map(fn ($m) => $gerir->inscrever($dono, $turma, $m)));

    $this->actingAs($dono)->delete(route('academia.turmas.sair', [$academia, $turma, $inscricoes[0]]))->assertRedirect()->assertSessionHas('promovida_zap');

    expect(semEscopoTurma(fn () => TurmaInscricao::query()->where('matricula_id', $beto->id)->value('situacao')))->toBe('confirmada')
        ->and(semEscopoTurma(fn () => TurmaInscricao::query()->where('matricula_id', $caio->id)->value('situacao')))->toBe('espera');
    $this->get(route('academia.turmas.show', [$academia, $turma]))->assertSee('Avisar no WhatsApp quem foi confirmado');
});

it('leaving the waiting list does not move anyone', function () {
    [$academia, $dono, $turma] = cenarioDeTurma(capacidade: 1);
    $gerir = app(GerirTurma::class);
    semEscopoTurma(fn () => $gerir->inscrever($dono, $turma, alunoDe($academia, 'Ana')));
    $espera = semEscopoTurma(fn () => $gerir->inscrever($dono, $turma, alunoDe($academia, 'Beto')));

    $this->actingAs($dono)->delete(route('academia.turmas.sair', [$academia, $turma, $espera]))->assertRedirect()->assertSessionMissing('promovida_zap');

    expect(semEscopoTurma(fn () => TurmaInscricao::query()->count()))->toBe(1);
});

it('raising the capacity confirms the waiting people at once', function () {
    [$academia, $dono, $turma] = cenarioDeTurma(capacidade: 1);
    $gerir = app(GerirTurma::class);
    foreach (['Ana', 'Beto', 'Caio'] as $nome) {
        semEscopoTurma(fn () => $gerir->inscrever($dono, $turma, alunoDe($academia, $nome)));
    }

    $this->actingAs($dono)->put(route('academia.turmas.update', [$academia, $turma]), ['nome' => $turma->nome, 'filial_id' => $turma->filial_id, 'dia_semana' => 1, 'inicio' => '07:00', 'fim' => '08:00', 'capacidade' => 3])
        ->assertRedirect()->assertSessionHas('status');

    expect(semEscopoTurma(fn () => TurmaInscricao::query()->where('situacao', 'confirmada')->count()))->toBe(3);
});

it('refuses duplicates, inactive enrollments and inactive classes', function () {
    [$academia, $dono, $turma] = cenarioDeTurma();
    $ana = alunoDe($academia, 'Ana');
    $cancelada = alunoDe($academia, 'Cancelada', MatriculaStatus::Cancelada);

    $this->actingAs($dono)->post(route('academia.turmas.inscrever', [$academia, $turma]), ['matricula_id' => $ana->id])->assertRedirect();
    $this->post(route('academia.turmas.inscrever', [$academia, $turma]), ['matricula_id' => $ana->id])->assertSessionHasErrors('matricula_id');
    $this->post(route('academia.turmas.inscrever', [$academia, $turma]), ['matricula_id' => $cancelada->id])->assertSessionHasErrors('matricula_id');

    $this->post(route('academia.turmas.alternar', [$academia, $turma]))->assertRedirect();
    $this->post(route('academia.turmas.inscrever', [$academia, $turma]), ['matricula_id' => alunoDe($academia, 'Outro')->id])->assertSessionHasErrors('matricula_id');
    expect(semEscopoTurma(fn () => TurmaInscricao::query()->count()))->toBe(1);
});

it('lets reception enroll but not create or edit classes', function () {
    [$academia, $recepcao, $turma] = cenarioDeTurma('recepcao');

    $this->actingAs($recepcao)->get(route('academia.turmas.index', $academia))->assertOk()->assertDontSee('Nova turma');
    $this->get(route('academia.turmas.create', $academia))->assertForbidden();
    $this->put(route('academia.turmas.update', [$academia, $turma]), ['nome' => 'x'])->assertForbidden();
    $this->post(route('academia.turmas.inscrever', [$academia, $turma]), ['matricula_id' => alunoDe($academia, 'Ana')->id])->assertRedirect();
});

it('never mixes classes or enrollments of another academia', function () {
    [$academia, $dono, $turma] = cenarioDeTurma();
    [$outra, , $turmaAlheia] = cenarioDeTurma();
    $alheia = alunoDe($outra, 'Aluna de outra');

    $this->actingAs($dono)->get(route('academia.turmas.show', [$academia, $turmaAlheia]))->assertNotFound();
    $this->post(route('academia.turmas.inscrever', [$academia, $turma]), ['matricula_id' => $alheia->id])->assertNotFound();
    $this->get(route('academia.turmas.index', $academia))->assertDontSee($turmaAlheia->nome.'x');
    $inscricaoAlheia = semEscopoTurma(fn () => TurmaInscricao::query()->create(['academia_id' => $outra->id, 'turma_id' => $turmaAlheia->id, 'matricula_id' => $alheia->id, 'situacao' => 'confirmada']));
    $this->delete(route('academia.turmas.sair', [$academia, $turma, $inscricaoAlheia]))->assertNotFound();
});

it('does not pass the capacity even with sequential inscriptions at the limit', function () {
    [$academia, $dono, $turma] = cenarioDeTurma(capacidade: 3);
    $gerir = app(GerirTurma::class);
    foreach (range(1, 6) as $n) {
        semEscopoTurma(fn () => $gerir->inscrever($dono, $turma, alunoDe($academia, "Aluno $n")));
    }

    expect(semEscopoTurma(fn () => TurmaInscricao::query()->where('situacao', 'confirmada')->count()))->toBe(3)
        ->and(semEscopoTurma(fn () => TurmaInscricao::query()->where('situacao', 'espera')->count()))->toBe(3);
});
