<?php

use App\Enums\InteressadoStatus;
use App\Models\Academia;
use App\Models\Filial;
use App\Models\Interessado;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\User;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(fn () => Carbon::setTestNow('2026-12-15 10:00:00'));
afterEach(fn () => Carbon::setTestNow());

/** @return array{0: Academia, 1: User} */
function academiaComFunil(string $papel = 'recepcao'): array
{
    $academia = Academia::factory()->create();
    $pessoa = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($pessoa->id, ['papel' => $papel]);

    return [$academia, $pessoa];
}

function interessadoDe(Academia $academia, array $extra = []): Interessado
{
    return app(Tenant::class)->executarSemEscopo(fn () => Interessado::factory()->create(['academia_id' => $academia->id] + $extra));
}

it('lets reception register an interested person and keeps the contact encrypted', function () {
    [$academia, $recepcao] = academiaComFunil();

    $this->actingAs($recepcao)->post(route('academia.interessados.store', $academia), [
        'nome' => 'Carla Dias', 'telefone' => '(11) 91234-5678', 'email' => 'Carla@Exemplo.com', 'origem' => 'indicacao', 'observacao' => 'Quer musculação',
    ])->assertRedirect(route('academia.interessados.index', $academia));

    $i = app(Tenant::class)->executarSemEscopo(fn () => Interessado::query()->firstOrFail());
    expect($i->status)->toBe(InteressadoStatus::Novo)->and($i->telefone)->toBe('5511912345678')->and($i->email)->toBe('carla@exemplo.com');
    expect(DB::table('interessados')->value('telefone'))->not->toContain('5511912345678');
    $this->get(route('academia.interessados.index', $academia))->assertOk()->assertSee('Carla Dias')->assertSee('Indicação de aluno');
});

it('needs a WhatsApp or an e-mail to register', function () {
    [$academia, $recepcao] = academiaComFunil();

    $this->actingAs($recepcao)->post(route('academia.interessados.store', $academia), ['nome' => 'Sem contato', 'origem' => 'google'])->assertSessionHasErrors(['telefone', 'email']);
    expect(app(Tenant::class)->executarSemEscopo(fn () => Interessado::query()->count()))->toBe(0);
});

it('schedules the trial class with a date and offers the reminder on WhatsApp', function () {
    [$academia, $recepcao] = academiaComFunil();
    $i = interessadoDe($academia, ['nome' => 'Davi']);

    $this->actingAs($recepcao)->post(route('academia.interessados.situacao', [$academia, $i]), ['status' => 'aula_agendada'])->assertSessionHasErrors('aula_em');
    $this->post(route('academia.interessados.situacao', [$academia, $i]), ['status' => 'aula_agendada', 'aula_em' => '2026-12-14T09:00'])->assertSessionHasErrors('aula_em');
    $this->post(route('academia.interessados.situacao', [$academia, $i]), ['status' => 'aula_agendada', 'aula_em' => '2026-12-18T09:30'])->assertRedirect();

    $i = app(Tenant::class)->executarSemEscopo(fn () => $i->fresh());
    expect($i->status)->toBe(InteressadoStatus::AulaAgendada)->and($i->aula_em->format('Y-m-d H:i'))->toBe('2026-12-18 09:30');
    $this->get(route('academia.interessados.edit', [$academia, $i]))->assertOk()->assertSee('Lembrar da aula no WhatsApp')->assertSee('wa.me/5511912345678', false);
});

it('asks for the reason when someone is lost and clears it when they come back', function () {
    [$academia, $recepcao] = academiaComFunil();
    $i = interessadoDe($academia);

    $this->actingAs($recepcao)->post(route('academia.interessados.situacao', [$academia, $i]), ['status' => 'perdido'])->assertSessionHasErrors('motivo_perda');
    $this->post(route('academia.interessados.situacao', [$academia, $i]), ['status' => 'perdido', 'motivo_perda' => 'Achou caro'])->assertRedirect();
    expect(app(Tenant::class)->executarSemEscopo(fn () => $i->fresh()->motivo_perda))->toBe('Achou caro');

    $this->post(route('academia.interessados.situacao', [$academia, $i]), ['status' => 'contatado'])->assertRedirect();
    expect(app(Tenant::class)->executarSemEscopo(fn () => $i->fresh()->motivo_perda))->toBeNull();
});

it('computes the conversion from the registered people', function () {
    [$academia, $dono] = academiaComFunil('dono');
    interessadoDe($academia, ['status' => InteressadoStatus::Matriculado]);
    interessadoDe($academia);
    interessadoDe($academia, ['status' => InteressadoStatus::Perdido]);
    interessadoDe($academia, ['status' => InteressadoStatus::AulaAgendada]);

    $this->actingAs($dono)->get(route('academia.interessados.index', $academia))->assertOk()->assertSee('25,0%')->assertSee('1 virou aluno');
    $this->get(route('academia.interessados.index', [$academia, 'situacao' => 'perdido']))->assertOk();
});

it('never shows or changes people of another academia', function () {
    [$academia, $dono] = academiaComFunil('dono');
    [$outra] = academiaComFunil('dono');
    $alheio = interessadoDe($outra, ['nome' => 'Pessoa de outra academia']);

    $this->actingAs($dono)->get(route('academia.interessados.index', $academia))->assertDontSee('Pessoa de outra academia');
    $this->get(route('academia.interessados.edit', [$academia, $alheio]))->assertNotFound();
    $this->post(route('academia.interessados.situacao', [$academia, $alheio]), ['status' => 'contatado'])->assertNotFound();
    $this->put(route('academia.interessados.update', [$academia, $alheio]), ['nome' => 'x', 'telefone' => '11912345678', 'origem' => 'outro'])->assertNotFound();
});

it('rejects a branch of another academia', function () {
    [$academia, $dono] = academiaComFunil('dono');
    [$outra] = academiaComFunil('dono');
    $filialAlheia = app(Tenant::class)->executarSemEscopo(fn () => Filial::factory()->create(['academia_id' => $outra->id]));

    $this->actingAs($dono)->post(route('academia.interessados.store', $academia), ['nome' => 'A', 'telefone' => '11912345678', 'origem' => 'outro', 'filial_id' => $filialAlheia->id])->assertSessionHasErrors('filial_id');
});

it('keeps guests out and puts the funnel in the reception menu', function () {
    [$academia, $recepcao] = academiaComFunil();

    $this->get(route('academia.interessados.index', $academia))->assertRedirect(route('login'));
    $this->actingAs($recepcao)->get(route('academia.presencas.index', $academia))->assertOk()->assertSee('Interessados');
});

it('prefills the enrollment form from the funnel', function () {
    [$academia, $recepcao] = academiaComFunil('dono');
    app(Tenant::class)->executarSemEscopo(function () use ($academia) {
        Filial::factory()->create(['academia_id' => $academia->id]);
        Plano::factory()->create(['academia_id' => $academia->id]);
    });

    $this->actingAs($recepcao)->get(route('academia.matriculas.create', [$academia, 'email_aluno' => 'carla@exemplo.com']))->assertOk()->assertSee('value="carla@exemplo.com"', false);
});

function alunoIndicador(Academia $academia, int $uwataId = 555): Matricula
{
    return app(Tenant::class)->executarSemEscopo(fn () => Matricula::factory()->create([
        'academia_id' => $academia->id, 'aluno_nome' => 'Rita Indicadora', 'uwata_user_id' => $uwataId,
        'plano_id' => Plano::factory()->create(['academia_id' => $academia->id]), 'filial_id' => Filial::factory()->create(['academia_id' => $academia->id]),
    ]));
}

it('records who referred the person, forces the origin to referral and lists it on the student page', function () {
    [$academia, $dono] = academiaComFunil('dono');
    $rita = alunoIndicador($academia);

    $this->actingAs($dono)->post(route('academia.interessados.store', $academia), [
        'nome' => 'Amigo da Rita', 'telefone' => '11912345678', 'origem' => 'google', 'indicado_por_matricula_id' => $rita->id,
    ])->assertRedirect();

    $i = app(Tenant::class)->executarSemEscopo(fn () => Interessado::query()->firstOrFail());
    expect($i->origem->value)->toBe('indicacao')->and($i->indicado_por_matricula_id)->toBe($rita->id);
    $this->get(route('academia.alunos.show', [$academia, 555]))->assertOk()->assertSee('Indicações')->assertSee('1 pessoa indicada, 0 viraram alunos')->assertSee('Amigo da Rita');
});

it('lets the academia mark the referral benefit only after the person became a student', function () {
    [$academia, $dono] = academiaComFunil('dono');
    $rita = alunoIndicador($academia);
    $i = interessadoDe($academia, ['indicado_por_matricula_id' => $rita->id]);

    $this->actingAs($dono)->post(route('academia.interessados.beneficio', [$academia, $i]))->assertStatus(422);

    app(Tenant::class)->executarSemEscopo(fn () => $i->update(['status' => InteressadoStatus::Matriculado]));
    $this->post(route('academia.interessados.beneficio', [$academia, $i]))->assertRedirect(route('academia.alunos.show', [$academia, 555]));
    expect(app(Tenant::class)->executarSemEscopo(fn () => $i->fresh()->beneficio_em))->not->toBeNull();
    $this->get(route('academia.alunos.show', [$academia, 555]))->assertSee('Benefício dado em')->assertSee('1 pessoa indicada, 1 virou aluno');

    $this->post(route('academia.interessados.beneficio', [$academia, $i]))->assertRedirect();
    expect(app(Tenant::class)->executarSemEscopo(fn () => $i->fresh()->beneficio_em))->toBeNull();
});

it('refuses a referrer from another academia', function () {
    [$academia, $dono] = academiaComFunil('dono');
    [$outra] = academiaComFunil('dono');
    $alheia = alunoIndicador($outra, 777);

    $this->actingAs($dono)->post(route('academia.interessados.store', $academia), ['nome' => 'X', 'telefone' => '11912345678', 'origem' => 'outro', 'indicado_por_matricula_id' => $alheia->id])
        ->assertSessionHasErrors('indicado_por_matricula_id');
});
