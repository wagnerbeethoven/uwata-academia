<?php

use App\Enums\MatriculaStatus;
use App\Models\Academia;
use App\Models\AuditoriaEvento;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\Presenca;
use App\Models\User;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

function donoFreq(): array
{
    $academia = Academia::factory()->create();
    $dono = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($dono->id, ['papel' => 'dono']);

    return [$academia, $dono];
}

function semEscopoFreq(callable $callback): mixed
{
    return app(Tenant::class)->executarSemEscopo($callback);
}

/** @return array{0: Matricula, 1: Filial} matrícula ativa e a filial dela */
function matriculaDaAcademia(Academia $academia, array $atributos = []): array
{
    return semEscopoFreq(function () use ($academia, $atributos) {
        $filial = Filial::factory()->create(['academia_id' => $academia->id]);
        $plano = Plano::factory()->create(['academia_id' => $academia->id]);
        $matricula = Matricula::factory()->create($atributos + ['academia_id' => $academia->id, 'filial_id' => $filial->id, 'plano_id' => $plano->id, 'aluno_nome' => 'Bia Aluna']);

        return [$matricula, $filial];
    });
}

it('registers an entry for an active matricula and audits who did it', function () {
    [$academia, $dono] = donoFreq();
    [$matricula, $filial] = matriculaDaAcademia($academia);

    $this->actingAs($dono)->post(route('academia.presencas.store', $academia), ['matricula_id' => $matricula->id, 'filial_id' => $filial->id])
        ->assertRedirect(route('academia.presencas.index', $academia));

    $p = semEscopoFreq(fn () => Presenca::query()->firstOrFail());
    expect($p->academia_id)->toBe($academia->id)->and($p->matricula_id)->toBe($matricula->id)->and($p->uwata_user_id)->toBe($matricula->uwata_user_id)
        ->and($p->registrada_por)->toBe($dono->id);
    expect(AuditoriaEvento::query()->where('acao', 'presenca.registrada')->count())->toBe(1);
});

it('refuses a matricula that is not active', function (MatriculaStatus $status) {
    [$academia, $dono] = donoFreq();
    [$matricula, $filial] = matriculaDaAcademia($academia, ['status' => $status]);

    $this->actingAs($dono)->post(route('academia.presencas.store', $academia), ['matricula_id' => $matricula->id, 'filial_id' => $filial->id])->assertSessionHasErrors('matricula_id');
    expect(semEscopoFreq(fn () => Presenca::query()->count()))->toBe(0);
})->with([MatriculaStatus::Pendente, MatriculaStatus::Suspensa, MatriculaStatus::Cancelada, MatriculaStatus::Encerrada]);

it('refuses a matricula that has not started and a deactivated filial', function () {
    [$academia, $dono] = donoFreq();
    [$futura, $filial] = matriculaDaAcademia($academia, ['inicio' => now()->addDays(3)->toDateString()]);
    $this->actingAs($dono)->post(route('academia.presencas.store', $academia), ['matricula_id' => $futura->id, 'filial_id' => $filial->id])->assertSessionHasErrors('matricula_id');

    [$matricula, $desativada] = matriculaDaAcademia($academia);
    semEscopoFreq(fn () => $desativada->update(['ativa' => false]));
    $this->actingAs($dono)->post(route('academia.presencas.store', $academia), ['matricula_id' => $matricula->id, 'filial_id' => $desativada->id])->assertSessionHasErrors('filial_id');
    expect(semEscopoFreq(fn () => Presenca::query()->count()))->toBe(0);
});

it('treats a second entry within five minutes as a double tap, and accepts it after that', function () {
    [$academia, $dono] = donoFreq();
    [$matricula, $filial] = matriculaDaAcademia($academia);
    $dados = ['matricula_id' => $matricula->id, 'filial_id' => $filial->id];
    $url = route('academia.presencas.store', $academia);
    Carbon::setTestNow(now());

    $this->actingAs($dono)->post($url, $dados)->assertRedirect();
    Carbon::setTestNow(now()->addMinutes(4));
    $this->actingAs($dono)->post($url, $dados)->assertSessionHasErrors('matricula_id');
    Carbon::setTestNow(now()->addMinutes(2));
    $this->actingAs($dono)->post($url, $dados)->assertRedirect();

    expect(semEscopoFreq(fn () => Presenca::query()->count()))->toBe(2);
});

it('lets the same student enter on another filial right away', function () {
    [$academia, $dono] = donoFreq();
    [$matricula, $filial] = matriculaDaAcademia($academia);
    $outra = semEscopoFreq(fn () => Filial::factory()->create(['academia_id' => $academia->id]));
    $url = route('academia.presencas.store', $academia);

    $this->actingAs($dono)->post($url, ['matricula_id' => $matricula->id, 'filial_id' => $filial->id])->assertRedirect();
    $this->actingAs($dono)->post($url, ['matricula_id' => $matricula->id, 'filial_id' => $outra->id])->assertRedirect();

    expect(semEscopoFreq(fn () => Presenca::query()->count()))->toBe(2);
});

it('refuses a matricula or filial id from another academia', function () {
    [$academia, $dono] = donoFreq();
    [$outra] = donoFreq();
    [$minha, $minhaFilial] = matriculaDaAcademia($academia);
    [$alheia, $filialAlheia] = matriculaDaAcademia($outra);
    $url = route('academia.presencas.store', $academia);

    $this->actingAs($dono)->post($url, ['matricula_id' => $alheia->id, 'filial_id' => $minhaFilial->id])->assertSessionHasErrors('matricula_id');
    $this->actingAs($dono)->post($url, ['matricula_id' => $minha->id, 'filial_id' => $filialAlheia->id])->assertSessionHasErrors('filial_id');
    expect(semEscopoFreq(fn () => Presenca::query()->count()))->toBe(0);
});

it('blocks guests and users who are not members', function () {
    [$academia] = donoFreq();
    [$matricula, $filial] = matriculaDaAcademia($academia);
    $intruso = User::factory()->create(['password' => null]);

    $this->get(route('academia.presencas.index', $academia))->assertRedirect(route('login'));
    $this->actingAs($intruso)->get(route('academia.presencas.index', $academia))->assertNotFound();
    $this->actingAs($intruso)->post(route('academia.presencas.store', $academia), ['matricula_id' => $matricula->id, 'filial_id' => $filial->id])->assertNotFound();
    expect(semEscopoFreq(fn () => Presenca::query()->count()))->toBe(0);
});

// O nome também aparece nas opções do formulário; só a lista usa <strong>.
it('lists the entries of one day and filial, only of this academia', function () {
    [$academia, $dono] = donoFreq();
    [$outra] = donoFreq();
    [$m1, $f1] = matriculaDaAcademia($academia, ['aluno_nome' => 'Aluna Hoje']);
    [$m2, $f2] = matriculaDaAcademia($academia, ['aluno_nome' => 'Aluno Ontem']);
    [$m3, $f3] = matriculaDaAcademia($outra, ['aluno_nome' => 'Aluna De Fora']);
    $nova = fn (Matricula $m, Filial $f, $quando) => semEscopoFreq(fn () => Presenca::query()->create(['academia_id' => $m->academia_id, 'filial_id' => $f->id, 'matricula_id' => $m->id, 'uwata_user_id' => $m->uwata_user_id, 'entrada_em' => $quando]));
    $nova($m1, $f1, now());
    $nova($m2, $f2, now()->subDay());
    $nova($m3, $f3, now());

    $this->actingAs($dono)->get(route('academia.presencas.index', $academia))->assertOk()->assertSee('<strong>Aluna Hoje</strong>', false)->assertDontSee('<strong>Aluno Ontem</strong>', false)->assertDontSee('<strong>Aluna De Fora</strong>', false);
    $this->actingAs($dono)->get(route('academia.presencas.index', [$academia, 'dia' => now()->subDay()->toDateString()]))->assertSee('<strong>Aluno Ontem</strong>', false)->assertDontSee('<strong>Aluna Hoje</strong>', false);
    $this->actingAs($dono)->get(route('academia.presencas.index', [$academia, 'filial' => $f2->id]))->assertDontSee('<strong>Aluna Hoje</strong>', false);
    $this->actingAs($dono)->get(route('academia.presencas.index', [$academia, 'dia' => 'lixo']))->assertOk()->assertSee('<strong>Aluna Hoje</strong>', false);
});

it('shows the empty state', function () {
    [$academia, $dono] = donoFreq();

    $this->actingAs($dono)->get(route('academia.presencas.index', $academia))->assertOk()->assertSee('Nenhuma entrada nesse dia');
});
