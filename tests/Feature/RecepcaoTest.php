<?php

use App\Enums\PapelNaAcademia;
use App\Models\Academia;
use App\Models\Cobranca;
use App\Models\Filial;
use App\Models\Matricula;
use App\Models\Plano;
use App\Models\User;
use App\Support\Tenancy\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function recepcionista(string $papel = 'recepcao'): array
{
    $academia = Academia::factory()->create();
    $pessoa = User::factory()->create(['password' => null]);
    $academia->usuarios()->attach($pessoa->id, ['papel' => $papel]);

    return [$academia, $pessoa];
}

it('labels the three roles and says who administers', function () {
    expect(PapelNaAcademia::Recepcao->rotulo())->toBe('Recepção')
        ->and(PapelNaAcademia::Recepcao->administra())->toBeFalse()
        ->and(PapelNaAcademia::Dono->administra())->toBeTrue()
        ->and(PapelNaAcademia::Gestor->administra())->toBeTrue();
});

it('lets reception into the day-to-day screens', function (string $rota) {
    [$academia, $pessoa] = recepcionista();

    $this->actingAs($pessoa)->get(route($rota, $academia))->assertOk();
})->with(['academia.presencas.index', 'academia.matriculas.index', 'academia.matriculas.create', 'academia.alunos.index', 'academia.cobrancas.index']);

it('keeps reception out of money, plans and team screens', function (string $rota) {
    [$academia, $pessoa] = recepcionista();

    $this->actingAs($pessoa)->get(route($rota, $academia))->assertForbidden();
})->with([
    'academia.relatorios.index', 'academia.retencao.index', 'academia.caixa.index', 'academia.cobrancas.exportar',
    'academia.planos.index', 'academia.servicos.index', 'academia.professores.index', 'academia.filiais.index', 'academia.configuracoes.edit',
]);

it('sends reception from the panel to attendance', function () {
    [$academia, $pessoa] = recepcionista();

    $this->actingAs($pessoa)->get(route('academia.painel.index', $academia))->assertRedirect(route('academia.presencas.index', $academia));
});

it('still opens the panel for owner and manager', function (string $papel) {
    [$academia, $pessoa] = recepcionista($papel);

    $this->actingAs($pessoa)->get(route('academia.painel.index', $academia))->assertOk();
})->with(['dono', 'gestor']);

it('shows reception only its own menu', function () {
    [$academia, $pessoa] = recepcionista();

    $this->actingAs($pessoa)->get(route('academia.presencas.index', $academia))
        ->assertOk()
        ->assertSee('Frequência')->assertSee('Matrículas')
        ->assertDontSee('Relatórios')->assertDontSee('Planos')->assertDontSee('Equipe')->assertDontSee('Configurações');
});

it('does not let reception change a charge or an enrollment', function () {
    [$academia, $pessoa] = recepcionista();
    $semEscopo = fn (callable $c) => app(Tenant::class)->executarSemEscopo($c);
    $plano = $semEscopo(fn () => Plano::factory()->create(['academia_id' => $academia->id]));
    $filial = $semEscopo(fn () => Filial::factory()->create(['academia_id' => $academia->id]));
    $matricula = $semEscopo(fn () => Matricula::factory()->create(['academia_id' => $academia->id, 'plano_id' => $plano->id, 'filial_id' => $filial->id]));
    $cobranca = $semEscopo(fn () => Cobranca::factory()->create(['academia_id' => $academia->id, 'matricula_id' => $matricula->id]));

    $this->actingAs($pessoa);
    $this->get(route('academia.matriculas.show', [$academia, $matricula]))->assertOk();
    $this->post(route('academia.cobrancas.cancelar', [$academia, $cobranca]))->assertForbidden();
    $this->post(route('academia.matriculas.cancelar', [$academia, $matricula]))->assertForbidden();
    $this->post(route('academia.matriculas.suspender', [$academia, $matricula]))->assertForbidden();
});

it('never lets reception see another academia', function () {
    [$academia, $pessoa] = recepcionista();
    $outra = Academia::factory()->create();

    $this->actingAs($pessoa)->get(route('academia.presencas.index', $outra))->assertNotFound();
});

it('guides a brand-new academia with the first steps and hides them once done', function () {
    [$academia, $dono] = recepcionista('dono');

    $this->actingAs($dono)->get(route('academia.painel.index', $academia))->assertOk()
        ->assertSee('Primeiros passos')->assertSee('Cadastre a primeira filial');

    $semEscopo = fn (callable $c) => app(Tenant::class)->executarSemEscopo($c);
    $plano = $semEscopo(fn () => Plano::factory()->create(['academia_id' => $academia->id]));
    $filial = $semEscopo(fn () => Filial::factory()->create(['academia_id' => $academia->id]));
    $semEscopo(fn () => Matricula::factory()->create(['academia_id' => $academia->id, 'plano_id' => $plano->id, 'filial_id' => $filial->id]));

    $this->actingAs($dono)->get(route('academia.painel.index', $academia))->assertOk()->assertDontSee('Primeiros passos');
});
