<?php

use App\Models\Academia;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\Professor;
use App\Models\User;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.uwata.url' => 'https://uwata.test', 'services.uwata.token' => 't']);
});

function donoDeAcademia(): array
{
    $academia = Academia::factory()->create();
    $dono = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($dono->id, ['papel' => 'dono']);

    return [$academia, $dono];
}

function semEscopoProf(callable $callback): mixed
{
    return app(Tenant::class)->executarSemEscopo($callback);
}

function usuarioUwata(int $id, array $papeis, bool $ativo = true): array
{
    return ['usuario' => ['id' => $id, 'nome' => 'Prof Paulo', 'email' => 'paulo@exemplo.com', 'email_verificado' => true, 'papeis' => $papeis, 'ativo' => $ativo]];
}

it('adds an active Uwata trainer to the academia and audits it', function () {
    [$academia, $dono] = donoDeAcademia();
    Http::fake(['uwata.test/*' => Http::response(usuarioUwata(700, ['trainer']))]);

    $this->actingAs($dono)->post(route('academia.professores.store', $academia), ['email_professor' => 'paulo@exemplo.com'])->assertRedirect(route('academia.professores.index', $academia));

    $p = semEscopoProf(fn () => Professor::query()->firstOrFail());
    expect($p->uwata_user_id)->toBe(700)->and($p->nome)->toBe('Prof Paulo')->and($p->academia_id)->toBe($academia->id)->and($p->ativo)->toBeTrue();
    $this->assertDatabaseHas('auditoria_eventos', ['acao' => 'professor.adicionado']);
});

it('refuses an e-mail that is not an active trainer', function (array $papeis, bool $ativo) {
    [$academia, $dono] = donoDeAcademia();
    Http::fake(['uwata.test/*' => Http::response(usuarioUwata(700, $papeis, $ativo))]);

    $this->actingAs($dono)->post(route('academia.professores.store', $academia), ['email_professor' => 'paulo@exemplo.com'])->assertSessionHasErrors('email_professor');
    expect(semEscopoProf(fn () => Professor::query()->count()))->toBe(0);
})->with(['só aluno' => [['student'], true], 'inativo' => [['trainer'], false]]);

it('refuses an unknown e-mail and a down Uwata', function () {
    [$academia, $dono] = donoDeAcademia();

    Http::fake(['uwata.test/*' => Http::response([], 404)]);
    $this->actingAs($dono)->post(route('academia.professores.store', $academia), ['email_professor' => 'x@exemplo.com'])->assertSessionHasErrors('email_professor');

    Http::fake(['uwata.test/*' => Http::response('boom', 500)]);
    $this->actingAs($dono)->post(route('academia.professores.store', $academia), ['email_professor' => 'x@exemplo.com'])->assertSessionHasErrors('email_professor');
    expect(semEscopoProf(fn () => Professor::query()->count()))->toBe(0);
});

it('does not add the same trainer twice, but lets a deactivated one come back', function () {
    [$academia, $dono] = donoDeAcademia();
    Http::fake(['uwata.test/*' => Http::response(usuarioUwata(700, ['trainer']))]);
    $url = route('academia.professores.store', $academia);

    $this->actingAs($dono)->post($url, ['email_professor' => 'paulo@exemplo.com'])->assertRedirect();
    $this->actingAs($dono)->post($url, ['email_professor' => 'paulo@exemplo.com'])->assertSessionHasErrors('email_professor');

    $p = semEscopoProf(fn () => Professor::query()->firstOrFail());
    $this->actingAs($dono)->post(route('academia.professores.alternar', [$academia, $p]))->assertRedirect();
    expect(semEscopoProf(fn () => $p->fresh()->ativo))->toBeFalse();

    $this->actingAs($dono)->post($url, ['email_professor' => 'paulo@exemplo.com'])->assertRedirect();
    expect(semEscopoProf(fn () => Professor::query()->count()))->toBe(1)->and(semEscopoProf(fn () => $p->fresh()->ativo))->toBeTrue();
});

it('lets two academias have the same trainer', function () {
    [$a, $donoA] = donoDeAcademia();
    [$b, $donoB] = donoDeAcademia();
    Http::fake(['uwata.test/*' => Http::response(usuarioUwata(700, ['trainer']))]);

    $this->actingAs($donoA)->post(route('academia.professores.store', $a), ['email_professor' => 'paulo@exemplo.com'])->assertRedirect();
    $this->actingAs($donoB)->post(route('academia.professores.store', $b), ['email_professor' => 'paulo@exemplo.com'])->assertRedirect();

    expect(semEscopoProf(fn () => Professor::query()->count()))->toBe(2);
});

it('lists only the professors of the academia', function () {
    [$academia, $dono] = donoDeAcademia();
    [$outra] = donoDeAcademia();
    semEscopoProf(fn () => Professor::factory()->create(['academia_id' => $academia->id, 'nome' => 'Prof Daqui']));
    semEscopoProf(fn () => Professor::factory()->create(['academia_id' => $outra->id, 'nome' => 'Prof De Fora']));

    $this->actingAs($dono)->get(route('academia.professores.index', $academia))->assertOk()->assertSee('Prof Daqui')->assertDontSee('Prof De Fora');
});

it('shows the trainer students and marks who is enrolled in this academia', function () {
    [$academia, $dono] = donoDeAcademia();
    $p = semEscopoProf(fn () => Professor::factory()->create(['academia_id' => $academia->id, 'uwata_user_id' => 700]));
    $plano = semEscopoProf(fn () => Plano::factory()->create(['academia_id' => $academia->id]));
    $filial = semEscopoProf(fn () => Filial::factory()->create(['academia_id' => $academia->id]));
    semEscopoProf(fn () => Matricula::factory()->create(['academia_id' => $academia->id, 'plano_id' => $plano->id, 'filial_id' => $filial->id, 'uwata_user_id' => 501]));
    $aluno = fn (int $id, string $nome) => ['usuario' => ['id' => $id, 'nome' => $nome, 'email' => "a{$id}@x.com", 'email_verificado' => true, 'papeis' => ['student'], 'ativo' => true], 'vinculo_desde' => '2026-01-01', 'gerenciado' => false];
    Http::fake(['uwata.test/*' => Http::response(['alunos' => [$aluno(501, 'Aluna Matriculada'), $aluno(502, 'Aluno Solto')], 'pagina' => 1, 'ultima_pagina' => 1, 'total' => 2])]);

    $html = $this->actingAs($dono)->get(route('academia.professores.show', [$academia, $p]))->assertOk()->assertSee('Aluna Matriculada')->assertSee('Aluno Solto')->getContent();

    expect(substr_count($html, 'Sem matrícula'))->toBe(1);
});

it('shows the screen with a warning when the Uwata is down', function () {
    [$academia, $dono] = donoDeAcademia();
    $p = semEscopoProf(fn () => Professor::factory()->create(['academia_id' => $academia->id]));
    Http::fake(['uwata.test/*' => Http::response('boom', 500)]);

    $this->actingAs($dono)->get(route('academia.professores.show', [$academia, $p]))->assertOk()->assertSee('Não foi possível consultar os alunos');
});

it('blocks non-members and forged professor ids', function () {
    [$academia, $dono] = donoDeAcademia();
    [$outra] = donoDeAcademia();
    $intruso = User::factory()->create(['password' => null]);
    $alheio = semEscopoProf(fn () => Professor::factory()->create(['academia_id' => $outra->id]));

    $this->actingAs($intruso)->get(route('academia.professores.index', $academia))->assertNotFound();
    $this->actingAs($intruso)->post(route('academia.professores.store', $academia), ['email_professor' => 'a@b.com'])->assertNotFound();
    $this->actingAs($dono)->get(route('academia.professores.show', [$academia, $alheio]))->assertNotFound();
    $this->actingAs($dono)->post(route('academia.professores.alternar', [$academia, $alheio]))->assertNotFound();
    expect(semEscopoProf(fn () => $alheio->fresh()->ativo))->toBeTrue();
});
