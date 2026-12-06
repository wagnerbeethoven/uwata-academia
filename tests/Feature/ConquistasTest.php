<?php

use App\Models\Academia;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\Presenca;
use App\Models\User;
use App\Services\Conquistas;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

/** @param list<string> $datas */
function entradasEm(array $datas)
{
    return collect($datas)->map(fn (string $d) => Carbon::parse($d));
}

// 2026-12-09 é uma quarta-feira; a semana atual começa em 2026-12-07.
it('counts consecutive weeks that met the goal, ending at last week while this week is open', function () {
    $hoje = Carbon::parse('2026-12-09');
    $entradas = entradasEm(['2026-11-24', '2026-11-26', '2026-12-01', '2026-12-03', '2026-12-08']);

    $c = app(Conquistas::class)->de($entradas, $hoje);

    expect($c['sequencia'])->toBe(2)->and($c['semana_atual'])->toBe(1)->and($c['melhor_sequencia'])->toBe(2)->and($c['total'])->toBe(5);
});

it('adds the current week to the streak once it hits the goal', function () {
    $hoje = Carbon::parse('2026-12-09');
    $entradas = entradasEm(['2026-12-01', '2026-12-03', '2026-12-07', '2026-12-08']);

    expect(app(Conquistas::class)->de($entradas, $hoje)['sequencia'])->toBe(2);
});

it('breaks the streak on a missed week but keeps the best one', function () {
    $hoje = Carbon::parse('2026-12-09');
    // Quatro semanas seguidas em novembro, uma semana vazia, e só uma entrada na semana passada.
    $entradas = entradasEm(['2026-10-26', '2026-10-27', '2026-11-02', '2026-11-03', '2026-11-09', '2026-11-10', '2026-11-16', '2026-11-17', '2026-12-01']);

    $c = app(Conquistas::class)->de($entradas, $hoje);

    expect($c['sequencia'])->toBe(0)->and($c['melhor_sequencia'])->toBe(4)->and($c['marcos_semanas'])->toBe([4]);
});

it('reaches entry milestones and points to the next one', function () {
    $entradas = collect(range(1, 27))->map(fn (int $i) => Carbon::parse('2026-01-01')->addDays($i));

    $c = app(Conquistas::class)->de($entradas, Carbon::parse('2026-12-09'));

    expect($c['marcos_entradas'])->toBe([10, 25])->and($c['proximo_marco_entradas'])->toBe(50);
});

it('has nothing to show for someone who never came', function () {
    $c = app(Conquistas::class)->de(collect(), Carbon::parse('2026-12-09'));

    expect($c)->toMatchArray(['total' => 0, 'sequencia' => 0, 'melhor_sequencia' => 0, 'marcos_entradas' => [], 'proximo_marco_entradas' => 10]);
});

it('shows the goals and achievements on the student page, only from this academia', function () {
    Carbon::setTestNow('2026-12-09 10:00:00');
    $academia = Academia::factory()->create();
    $dono = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($dono->id, ['papel' => 'dono']);
    $matricula = app(Tenant::class)->executarSemEscopo(fn () => Matricula::factory()->create(['academia_id' => $academia->id, 'aluno_nome' => 'Bia', 'uwata_user_id' => 321, 'plano_id' => Plano::factory()->create(['academia_id' => $academia->id]), 'filial_id' => Filial::factory()->create(['academia_id' => $academia->id])]));
    app(Tenant::class)->executarSemEscopo(function () use ($matricula, $academia) {
        foreach (['2026-12-07 07:00', '2026-12-08 07:00'] as $quando) {
            Presenca::query()->create(['academia_id' => $academia->id, 'filial_id' => $matricula->filial_id, 'matricula_id' => $matricula->id, 'uwata_user_id' => 321, 'entrada_em' => $quando]);
        }
    });

    $this->actingAs($dono)->get(route('academia.alunos.show', [$academia, 321]))->assertOk()
        ->assertSee('Metas e conquistas')->assertSee('2 de 2')->assertSee('Meta da semana cumprida')->assertSee('1 semana seguida cumprindo a meta')->assertSee('faltam 8');
});
