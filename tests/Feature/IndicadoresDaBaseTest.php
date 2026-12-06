<?php

use App\Enums\CicloPlano;
use App\Enums\MatriculaStatus;
use App\Models\Academia;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\User;
use App\Services\GerirMatricula;
use App\Services\Indicadores;
use App\Support\Dinheiro;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

afterEach(fn () => Carbon::setTestNow());

/** @return array{0: Academia, 1: User} */
function academiaDeIndicadores(): array
{
    $academia = Academia::factory()->create();
    $dono = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($dono->id, ['papel' => 'dono']);

    return [$academia, $dono];
}

function matriculaDe(Academia $academia, CicloPlano $ciclo, int $preco, string $nome = 'Aluno'): Matricula
{
    return app(Tenant::class)->executarSemEscopo(function () use ($academia, $ciclo, $preco, $nome) {
        $filial = Filial::factory()->create(['academia_id' => $academia->id]);
        $plano = Plano::factory()->create(['academia_id' => $academia->id, 'ciclo' => $ciclo, 'preco_centavos' => $preco]);

        return Matricula::factory()->create(['academia_id' => $academia->id, 'filial_id' => $filial->id, 'plano_id' => $plano->id, 'aluno_nome' => $nome, 'preco_centavos' => $preco]);
    });
}

it('computes recurring revenue by plan cycle, the average ticket and the month cancellation rate', function () {
    Carbon::setTestNow('2026-11-20 10:00:00');
    [$academia, $dono] = academiaDeIndicadores();
    matriculaDe($academia, CicloPlano::Mensal, 10000);
    matriculaDe($academia, CicloPlano::Trimestral, 30000);
    matriculaDe($academia, CicloPlano::Anual, 120000);
    $saira = matriculaDe($academia, CicloPlano::Mensal, 10000);

    Carbon::setTestNow('2026-12-15 10:00:00');
    matriculaDe($academia, CicloPlano::Mensal, 20000);
    comTenantIndicadores($academia, fn () => app(GerirMatricula::class)->mudarPara($dono, $saira, MatriculaStatus::Cancelada));

    $i = comTenantIndicadores($academia, fn () => app(Indicadores::class)->da());

    // 10000 + 30000/3 + 120000/12 + 20000 = 50000 em 4 ativas; começou o mês com 4 e perdeu 1.
    expect($i)->toMatchArray(['ativas' => 4, 'mrr' => 50000, 'ticket_medio' => 12500, 'novas_mes' => 1, 'cancelamentos_mes' => 1, 'cancelamento_pct' => 25.0, 'receita_anual' => 600000]);
});

it('does not invent a cancellation rate when the month started without a base', function () {
    Carbon::setTestNow('2026-12-15 10:00:00');
    [$academia] = academiaDeIndicadores();
    matriculaDe($academia, CicloPlano::Mensal, 10000);

    expect(comTenantIndicadores($academia, fn () => app(Indicadores::class)->da()))->toMatchArray(['cancelamento_pct' => null, 'novas_mes' => 1, 'cancelamentos_mes' => 0]);
});

it('shows the indicators on the reports screen and never counts another academia', function () {
    Carbon::setTestNow('2026-12-15 10:00:00');
    [$a, $donoA] = academiaDeIndicadores();
    [$b] = academiaDeIndicadores();
    matriculaDe($a, CicloPlano::Mensal, 10000);
    matriculaDe($b, CicloPlano::Mensal, 99900);

    $this->actingAs($donoA)->get(route('academia.relatorios.index', $a))->assertOk()
        ->assertSee('Receita recorrente mensal')->assertSee(Dinheiro::formatar(10000))->assertDontSee(Dinheiro::formatar(99900));
});

it('exports the enrollments as CSV for the owner only, with the formula guard and no other academia', function () {
    [$a, $donoA] = academiaDeIndicadores();
    [$b] = academiaDeIndicadores();
    matriculaDe($a, CicloPlano::Mensal, 12990, '=HYPERLINK("http://x")');
    matriculaDe($b, CicloPlano::Mensal, 99900, 'Aluno de outra');
    $recepcao = User::factory()->create(['password' => null]);
    $a->usuarios()->attach($recepcao->id, ['papel' => 'recepcao']);

    $csv = $this->actingAs($donoA)->get(route('academia.matriculas.exportar', $a))->assertOk()->streamedContent();

    expect($csv)->toContain('Aluno;E-mail;WhatsApp;Plano;Filial;Situação;Início;Fim;Preço')
        ->and($csv)->toContain("'=HYPERLINK")->and($csv)->toContain('129,90')->not->toContain('Aluno de outra');

    $this->actingAs($recepcao)->get(route('academia.matriculas.exportar', $a))->assertForbidden();
});

function comTenantIndicadores(Academia $academia, callable $acao): mixed
{
    $tenant = app(Tenant::class);
    $tenant->definir($academia->id);

    try {
        return $acao();
    } finally {
        $tenant->limpar();
    }
}
